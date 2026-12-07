<?php

namespace App\Services;

use App\Models\Fleet;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\ShipmentItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentService
{
    /**
     * Generate nomor resi unik format DTS-01MMYYYY### (delegasi/konsistensi model Shipment).
     */
    public function generateNoResi(): string
    {
        return Shipment::generateNoResi();
    }

    /**
     * Normalisasi daftar nomor kontainer (pisahkan koma/baris baru/titik koma, uppercase, gabung ", ").
     */
    public function normalizeContainerNos(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $parts = preg_split('/[\r\n,;]+/', $raw);
        $cleaned = [];
        foreach ($parts as $part) {
            $trimmed = strtoupper(trim($part));
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return !empty($cleaned) ? implode(', ', $cleaned) : null;
    }

    /**
     * Hitung total unit, total PKG, total berat (Kg), dan total volume (CBM) dari item kargo.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{total_unit: int, total_pkg: int, total_berat: float, total_volume: float, items: array<int, array<string, mixed>>}
     */
    public function calculateCargoMetrics(array $items): array
    {
        $totalUnit = 0;
        $totalPkg = 0;
        $totalBerat = 0.0;
        $totalVolume = 0.0;
        $normalizedItems = [];

        foreach ($items as $it) {
            $qtyUnit = (int) ($it['qty_unit'] ?? ($it['qty'] ?? 1));
            $qtyPkg = (int) ($it['qty_pkg'] ?? ($it['qty'] ?? 1));
            $panjang = (float) ($it['panjang'] ?? 0);
            $lebar = (float) ($it['lebar'] ?? 0);
            $tinggi = (float) ($it['tinggi'] ?? 0);
            $berat = (float) ($it['berat'] ?? 0);
            $cbm = ($panjang * $lebar * $tinggi / 1000000) * $qtyPkg;

            $totalUnit += $qtyUnit;
            $totalPkg += $qtyPkg;
            $totalBerat += $berat;
            $totalVolume += $cbm;

            $jenisBarang = $it['jenis_barang'] ?? 'Non Dangerous Goods';
            $dgClass = ($jenisBarang === 'Dangerous Goods') ? ($it['dg_class'] ?? null) : null;

            $normalizedItems[] = [
                'deskripsi'      => $it['deskripsi'],
                'jenis_barang'   => $jenisBarang,
                'dg_class'       => $dgClass,
                'hs_code'        => $it['hs_code'] ?? null,
                'qty_unit'       => $qtyUnit,
                'qty_pkg'        => $qtyPkg,
                'qty'            => $qtyPkg,
                'jenis_kemasan'  => $it['jenis_kemasan'] ?? 'PKG',
                'panjang'        => $panjang,
                'lebar'          => $lebar,
                'tinggi'         => $tinggi,
                'berat'          => $berat,
                'volume_cbm'     => $cbm,
                'shipping_marks' => $it['shipping_marks'] ?? null,
            ];
        }

        return [
            'total_unit'   => $totalUnit,
            'total_pkg'    => $totalPkg,
            'total_berat'  => $totalBerat,
            'total_volume' => $totalVolume,
            'items'        => $normalizedItems,
        ];
    }

    /**
     * Hitung rincian DPP, PPN, Fasilitas FTZ kode 070 (bebas PPN), dan pajak pabean.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function calculatePricing(array $data): array
    {
        $fasilitasFtz = filter_var($data['fasilitas_ftz'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $isBatamLocal = filter_var($data['is_batam_local'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $modaLayanan = (string) ($data['moda_layanan'] ?? '');
        $zonaBatam = $data['zona_batam'] ?? null;

        $tarifFreight = (float) ($data['tarif_freight'] ?? 0);
        $jasaDokumen = (float) ($data['jasa_dokumen'] ?? 0);

        if ($isBatamLocal && $modaLayanan === 'Laut FCL (Full Container)' && $zonaBatam) {
            $zoneRate = Shipment::getBatamFclRate($zonaBatam, $data['ukuran_kontainer'] ?? null);
            if ($zoneRate !== null) {
                $containerQty = max(1, (int) ($data['jumlah_kontainer'] ?? 1));
                $tarifFreight = (float) ($zoneRate * $containerQty);
            }
        }

        $dpp = ($isBatamLocal && $modaLayanan === 'Laut FCL (Full Container)' && $zonaBatam)
            ? ($tarifFreight + $jasaDokumen)
            : (float) ($data['dpp'] ?? ($tarifFreight + $jasaDokumen));
        $ppn = $fasilitasFtz ? 0.00 : (float) ($data['ppn'] ?? ($dpp * 0.11));
        $totalTarif = ($isBatamLocal && $modaLayanan === 'Laut FCL (Full Container)' && $zonaBatam)
            ? ($dpp + $ppn)
            : (float) ($data['total_tarif'] ?? ($dpp + $ppn));

        return [
            'fasilitas_ftz' => $fasilitasFtz,
            'dpp'           => $dpp,
            'ppn'           => $ppn,
            'total_tarif'   => $totalTarif,
            'tarif_freight' => $tarifFreight,
            'jasa_dokumen'  => $jasaDokumen,
            'harga_bm'      => (float) ($data['harga_bm'] ?? 0),
            'persen_bm'     => (float) ($data['persen_bm'] ?? 0),
            'total_bm'      => (float) ($data['total_bm'] ?? 0),
            'harga_pph'     => (float) ($data['harga_pph'] ?? 0),
            'persen_pph'    => (float) ($data['persen_pph'] ?? 0),
            'total_pph'     => (float) ($data['total_pph'] ?? 0),
            'harga_ppn'     => (float) ($data['harga_ppn'] ?? 0),
            'persen_ppn'    => (float) ($data['persen_ppn'] ?? 0),
            'total_ppn'     => (float) ($data['total_ppn'] ?? 0),
        ];
    }

    /**
     * Buat booking pengiriman baru beserta item barang, tagihan awal, dan log riwayat dalam DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createBooking(array $data, ?int $userId = null, ?string $actorName = null): Shipment
    {
        return DB::transaction(function () use ($data, $userId, $actorName) {
            $metrics = $this->calculateCargoMetrics($data['items'] ?? []);
            $pricing = $this->calculatePricing($data);
            $noResi = $this->generateNoResi();
            $creatorId = $this->resolveStaffUserId($userId, 'cs');

            $isBatamLocal = filter_var($data['is_batam_local'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $isBatamFcl = $isBatamLocal && $data['moda_layanan'] === 'Laut FCL (Full Container)';
            $zonaBatam = $isBatamFcl ? ($data['zona_batam'] ?? null) : null;

            $originLat = (isset($data['origin_lat']) && $data['origin_lat'] !== '' && is_numeric($data['origin_lat']))
                ? (float) $data['origin_lat']
                : null;
            $originLng = (isset($data['origin_lng']) && $data['origin_lng'] !== '' && is_numeric($data['origin_lng']))
                ? (float) $data['origin_lng']
                : null;
            $destLat = (isset($data['dest_lat']) && $data['dest_lat'] !== '' && is_numeric($data['dest_lat']))
                ? (float) $data['dest_lat']
                : null;
            $destLng = (isset($data['dest_lng']) && $data['dest_lng'] !== '' && is_numeric($data['dest_lng']))
                ? (float) $data['dest_lng']
                : null;

            if ($isBatamLocal && ($originLat === null || $originLng === null)) {
                $originLat = 1.1611;
                $originLng = 104.0044;
            }

            $kotaAsal = $isBatamLocal ? 'BATAM' : $data['kota_asal'];
            $kotaTujuan = $isBatamLocal ? 'BATAM' : $data['kota_tujuan'];
            $portLoading = $isBatamLocal ? 'Pelabuhan Batu Ampar' : ($data['port_of_loading'] ?? $kotaAsal);
            $portDischarge = ($isBatamFcl && $zonaBatam)
                ? (Shipment::getBatamZonePortOfDischarge($zonaBatam) ?? ($data['port_of_discharge'] ?? $kotaTujuan))
                : ($data['port_of_discharge'] ?? $kotaTujuan);

            $withContainer = filter_var($data['with_container'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $hasContainerInput = $withContainer || $isBatamFcl || !empty($data['no_kontainer']);

            $shipment = Shipment::create([
                'no_resi'              => $noResi,
                'pengirim_nama'        => $data['pengirim_nama'],
                'pengirim_telepon'     => $data['pengirim_telepon'],
                'pengirim_npwp'        => $data['pengirim_npwp'] ?? null,
                'pengirim_pic'         => $data['pengirim_pic'] ?? null,
                'pengirim_alamat'      => $data['pengirim_alamat'],
                'pengirim_provinsi'    => $isBatamLocal ? 'KEPULAUAN RIAU' : ($data['pengirim_provinsi'] ?? null),
                'pengirim_kota'        => $isBatamLocal ? 'KOTA BATAM' : ($data['pengirim_kota'] ?? null),
                'pengirim_kecamatan'   => $isBatamLocal ? 'Batu Ampar' : ($data['pengirim_kecamatan'] ?? null),
                'pengirim_kelurahan'   => $data['pengirim_kelurahan'] ?? null,
                'pengirim_kodepos'     => $data['pengirim_kodepos'] ?? null,
                'origin_lat'           => $originLat,
                'origin_lng'           => $originLng,

                'penerima_nama'        => $data['penerima_nama'],
                'penerima_telepon'     => $data['penerima_telepon'],
                'penerima_npwp'        => $data['penerima_npwp'] ?? null,
                'penerima_pic'         => $data['penerima_pic'] ?? null,
                'penerima_alamat'      => $data['penerima_alamat'],
                'penerima_provinsi'    => $data['penerima_provinsi'] ?? null,
                'penerima_kota'        => $data['penerima_kota'] ?? null,
                'penerima_kecamatan'   => $data['penerima_kecamatan'] ?? null,
                'penerima_kelurahan'   => $data['penerima_kelurahan'] ?? null,
                'penerima_kodepos'     => $data['penerima_kodepos'] ?? null,
                'dest_lat'             => $destLat,
                'dest_lng'             => $destLng,

                'invoice_bill_to'      => $data['invoice_bill_to'] ?? (!empty($data['is_vendor']) ? 'vendor' : 'pengirim'),
                'invoice_status'       => 'pending_admin',

                'is_vendor'            => filter_var($data['is_vendor'] ?? false, FILTER_VALIDATE_BOOLEAN) || (($data['invoice_bill_to'] ?? '') === 'vendor'),
                'is_batam_local'       => $isBatamLocal,
                'zona_batam'           => $zonaBatam,
                'vendor_nama'          => $data['vendor_nama'] ?? null,
                'vendor_npwp'          => $data['vendor_npwp'] ?? null,
                'vendor_pic'           => $data['vendor_pic'] ?? null,
                'vendor_telepon'       => $data['vendor_telepon'] ?? null,
                'vendor_alamat'        => $data['vendor_alamat'] ?? null,
                'vendor_provinsi'      => $data['vendor_provinsi'] ?? null,
                'vendor_kota'          => $data['vendor_kota'] ?? null,
                'vendor_kecamatan'     => $data['vendor_kecamatan'] ?? null,
                'vendor_kelurahan'     => $data['vendor_kelurahan'] ?? null,
                'vendor_kodepos'       => $data['vendor_kodepos'] ?? null,
                'vendor_lat'           => (isset($data['vendor_lat']) && $data['vendor_lat'] !== '' && is_numeric($data['vendor_lat'])) ? (float) $data['vendor_lat'] : null,
                'vendor_lng'           => (isset($data['vendor_lng']) && $data['vendor_lng'] !== '' && is_numeric($data['vendor_lng'])) ? (float) $data['vendor_lng'] : null,

                'no_po_pelanggan'      => $data['no_po_pelanggan'] ?? null,
                'nomor_penawaran'      => $data['nomor_penawaran'] ?? null,
                'file_penawaran'       => $data['file_penawaran'] ?? null,
                'file_po_pelanggan'    => $data['file_po_pelanggan'] ?? null,
                'no_invoice_pelanggan' => $data['no_invoice_pelanggan'] ?? null,
                'no_sipdec'            => $data['no_sipdec'] ?? null,
                'jenis_dokumen'        => $data['jenis_dokumen'] ?? null,
                'no_surat_dishub'      => $data['no_surat_dishub'] ?? null,
                'no_sppb'              => $data['no_sppb'] ?? null,

                'moda_layanan'         => $data['moda_layanan'],
                'kota_asal'            => $kotaAsal,
                'kota_tujuan'          => $kotaTujuan,
                'port_of_loading'      => $portLoading,
                'port_of_discharge'    => $portDischarge,
                'nama_kapal'           => $data['nama_kapal'] ?? null,
                'no_voyage'            => $data['no_voyage'] ?? null,
                'no_bl'                => $data['no_bl'] ?? null,
                'freight_terms'        => $data['freight_terms'] ?? 'Freight Prepaid',
                'etd'                  => $data['etd'] ?? null,
                'eta'                  => $data['eta'] ?? null,
                'no_kontainer'         => $this->normalizeContainerNos($data['no_kontainer'] ?? null),
                'ukuran_kontainer'     => $hasContainerInput ? ($data['ukuran_kontainer'] ?? null) : null,
                'jumlah_kontainer'     => $hasContainerInput ? (int) ($data['jumlah_kontainer'] ?? 1) : 0,

                'koli'                 => $metrics['total_pkg'],
                'total_pcs'            => $metrics['total_pkg'],
                'total_berat'          => $metrics['total_berat'],
                'total_volume'         => $metrics['total_volume'],

                'fasilitas_ftz'        => $pricing['fasilitas_ftz'],
                'no_faktur_pajak'      => $data['no_faktur_pajak'] ?? null,
                'dpp'                  => $pricing['dpp'],
                'ppn'                  => $pricing['ppn'],
                'total_tarif'          => $pricing['total_tarif'],
                'tarif_freight'        => $pricing['tarif_freight'],
                'jasa_dokumen'         => $pricing['jasa_dokumen'],
                'biaya_bl'             => (float) ($data['biaya_bl'] ?? 0),
                'sistem_pembayaran'    => $data['sistem_pembayaran'] ?? 'Cash / Tunai',
                'dp_target'            => ($data['sistem_pembayaran'] ?? '') === 'Down Payment'
                    ? ($data['dp_target'] ?? ($data['invoice_bill_to'] ?? 'pengirim'))
                    : null,
                'harga_bm'             => $pricing['harga_bm'],
                'persen_bm'            => $pricing['persen_bm'],
                'total_bm'             => $pricing['total_bm'],
                'harga_pph'            => $pricing['harga_pph'],
                'persen_pph'           => $pricing['persen_pph'],
                'total_pph'            => $pricing['total_pph'],
                'harga_ppn'            => $pricing['harga_ppn'],
                'persen_ppn'           => $pricing['persen_ppn'],
                'total_ppn'            => $pricing['total_ppn'],
                'tanggal_jatuh_tempo'  => $data['tanggal_jatuh_tempo'] ?? null,

                'tanggal_rencana'      => $data['tanggal_rencana'] ?? now()->format('Y-m-d'),
                'status'               => 'Booking',
                'status_bea_cukai'     => $pricing['fasilitas_ftz'] ? 'PPFTZ-03 (Fasilitas FTZ)' : 'Pending',
                'created_by'           => $creatorId,
            ]);

            foreach ($metrics['items'] as $itemPayload) {
                ShipmentItem::create(array_merge($itemPayload, [
                    'shipment_id' => $shipment->id,
                ]));
            }

            $isDp = ($data['sistem_pembayaran'] ?? '') === 'Down Payment';
            $dpPercentage = in_array((int) ($data['dp_percentage'] ?? 0), [30, 50], true) ? (int) $data['dp_percentage'] : 0;
            $dpAmountRaw = $isDp
                ? ($dpPercentage > 0 ? round((float) $pricing['total_tarif'] * ($dpPercentage / 100)) : max(0, (float) ($data['dp_amount'] ?? 0)))
                : 0;
            $dpTarget = $shipment->dp_target ?: ($shipment->invoice_bill_to ?? 'pengirim');

            $clientDpAmount = ($isDp && $dpTarget !== 'vendor') ? $dpAmountRaw : 0;
            $clientDpPct = ($isDp && $dpTarget !== 'vendor' && $dpPercentage > 0) ? $dpPercentage : null;
            $clientStatus = ($clientDpAmount > 0)
                ? ($clientDpAmount >= (float) $pricing['total_tarif'] ? 'Paid' : 'DP')
                : 'Unpaid';

            if ($shipment->invoice_bill_to !== 'vendor') {
                Payment::create([
                    'shipment_id'        => $shipment->id,
                    'invoice_type'       => 'client',
                    'no_invoice'         => 'INV-' . str_replace('DTS-', '', $shipment->no_resi),
                    'jumlah'             => $pricing['total_tarif'],
                    'dp_amount'          => $clientDpAmount,
                    'dp_percentage'      => $clientDpPct,
                    'metode_pembayaran'  => $data['sistem_pembayaran'] ?? 'Cash / Tunai',
                    'status_pembayaran'  => $clientStatus,
                    'tanggal_pembayaran' => $clientDpAmount > 0 ? now() : null,
                ]);
            }

            if ($shipment->is_vendor || $shipment->invoice_bill_to === 'vendor') {
                $vendorDpAmount = ($isDp && $dpTarget === 'vendor') ? $dpAmountRaw : 0;
                $vendorDpPct = ($isDp && $dpTarget === 'vendor' && $dpPercentage > 0) ? $dpPercentage : null;
                $vendorStatus = ($vendorDpAmount > 0)
                    ? ($vendorDpAmount >= (float) $pricing['total_tarif'] ? 'Paid' : 'DP')
                    : 'Unpaid';

                Payment::create([
                    'shipment_id'        => $shipment->id,
                    'invoice_type'       => 'vendor',
                    'no_invoice'         => 'VND-' . str_replace('DTS-', '', $shipment->no_resi),
                    'jumlah'             => $pricing['total_tarif'],
                    'dp_amount'          => $vendorDpAmount,
                    'dp_percentage'      => $vendorDpPct,
                    'metode_pembayaran'  => $data['sistem_pembayaran'] ?? 'Cash / Tunai',
                    'status_pembayaran'  => $vendorStatus,
                    'tanggal_pembayaran' => $vendorDpAmount > 0 ? now() : null,
                ]);
            }

            ShipmentHistory::create([
                'shipment_id' => $shipment->id,
                'status'      => 'Booking Kargo Diterima',
                'lokasi'      => $shipment->port_of_loading ?? $data['kota_asal'],
                'keterangan'  => 'Order pendaftaran kargo B2B resmi berhasil dibuat oleh Customer Service.',
                'updated_by'  => $actorName ?: session('auth_user.name', 'Sarah Amanda'),
            ]);

            // Buat Segmen Perjalanan Multimodal (shipment_legs)
            $rawTransit = $data['transit_points'] ?? [];
            if (is_string($rawTransit)) {
                $rawTransit = json_decode($rawTransit, true) ?: [];
            }
            $transitPoints = is_array($rawTransit)
                ? array_values(array_filter($rawTransit, fn ($p) => !empty($p['location_name'])))
                : [];

            $firstLeg = null;
            if (!empty($transitPoints)) {
                $currentOriginName = ($data['pengirim_alamat'] ?? null) ?: ($portLoading ?: $kotaAsal);
                $currentOriginLat = $originLat;
                $currentOriginLng = $originLng;

                foreach ($transitPoints as $tIdx => $tp) {
                    $legOrder = $tIdx + 1;
                    $legModa = $this->normalizeModa($tp['moda'] ?? 'darat');
                    $leg = \App\Models\ShipmentLeg::create([
                        'shipment_id'      => $shipment->id,
                        'leg_order'        => $legOrder,
                        'moda'             => $legModa,
                        'origin_name'      => $currentOriginName,
                        'origin_lat'       => $currentOriginLat,
                        'origin_lng'       => $currentOriginLng,
                        'destination_name' => $tp['location_name'],
                        'destination_lat'  => !empty($tp['lat']) ? (float) $tp['lat'] : null,
                        'destination_lng'  => !empty($tp['lng']) ? (float) $tp['lng'] : null,
                        'armada_name'      => $tp['armada_name'] ?? null,
                        'status'           => $legOrder === 1 ? 'in_transit' : 'pending',
                        'started_at'       => $legOrder === 1 ? now() : null,
                    ]);

                    if ($legOrder === 1) {
                        $firstLeg = $leg;
                    }

                    $currentOriginName = $tp['location_name'];
                    $currentOriginLat = !empty($tp['lat']) ? (float) $tp['lat'] : null;
                    $currentOriginLng = !empty($tp['lng']) ? (float) $tp['lng'] : null;
                }

                // Leg terakhir dari titik transit terakhir menuju tujuan akhir kargo
                $finalLegOrder = count($transitPoints) + 1;
                $finalModa = $this->normalizeModa($data['final_leg_moda'] ?? 'darat');
                \App\Models\ShipmentLeg::create([
                    'shipment_id'      => $shipment->id,
                    'leg_order'        => $finalLegOrder,
                    'moda'             => $finalModa,
                    'origin_name'      => $currentOriginName,
                    'origin_lat'       => $currentOriginLat,
                    'origin_lng'       => $currentOriginLng,
                    'destination_name' => ($data['penerima_alamat'] ?? null) ?: ($portDischarge ?: $kotaTujuan),
                    'destination_lat'  => $destLat,
                    'destination_lng'  => $destLng,
                    'armada_name'      => $data['final_leg_armada'] ?? null,
                    'status'           => 'pending',
                ]);
            } else {
                // Rute langsung 1 segmen (fallback default)
                $directModa = $this->normalizeModa($data['moda_layanan'] ?? 'darat');
                $firstLeg = \App\Models\ShipmentLeg::create([
                    'shipment_id'      => $shipment->id,
                    'leg_order'        => 1,
                    'moda'             => $directModa,
                    'origin_name'      => ($data['pengirim_alamat'] ?? null) ?: ($portLoading ?: $kotaAsal),
                    'origin_lat'       => $originLat,
                    'origin_lng'       => $originLng,
                    'destination_name' => ($data['penerima_alamat'] ?? null) ?: ($portDischarge ?: $kotaTujuan),
                    'destination_lat'  => $destLat,
                    'destination_lng'  => $destLng,
                    'armada_name'      => $data['nama_kapal'] ?? null,
                    'status'           => 'pending',
                ]);
            }

            // Catat Checkpoint awal ke tabel shipment_checkpoints
            \App\Models\ShipmentCheckpoint::create([
                'shipment_id'     => $shipment->id,
                'shipment_leg_id' => $firstLeg?->id,
                'macro_status'    => 'Booking Diterima',
                'title'           => 'Booking Kargo Diterima & Terdaftar',
                'location_name'   => $portLoading ?: $kotaAsal,
                'description'     => 'Surat muatan nomor ' . $shipment->no_resi . ' berhasil diterbitkan oleh Customer Service.',
                'happened_at'     => now(),
                'created_by'      => $actorName ?: session('auth_user.name', 'Customer Service DTS'),
            ]);

            // Jika dibuat dari pengajuan order pelanggan, kaitkan shipment_id & perbarui status
            if (!empty($data['customer_order_id'])) {
                $orderUpdates = [
                    'shipment_id' => $shipment->id,
                    'status'      => 'booking_dibuat',
                ];
                if (!empty($shipment->file_penawaran)) {
                    $orderUpdates['file_penawaran'] = $shipment->file_penawaran;
                }
                if (!empty($shipment->file_po_pelanggan)) {
                    $orderUpdates['file_po'] = $shipment->file_po_pelanggan;
                }
                \App\Models\CustomerOrder::where('id', $data['customer_order_id'])->update($orderUpdates);
            }

            return $shipment;
        });
    }

    /**
     * Pembaruan status operasional, bea cukai, foto bukti serah terima (POD), dan checkpoint riwayat.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateOperationalStatus(int $shipmentId, array $data, ?UploadedFile $podFile = null, ?string $actorName = null): Shipment
    {
        $shipment = Shipment::findOrFail($shipmentId);
        $shipment->status = $data['status'];
        if (!empty($data['current_step'])) {
            $shipment->current_step = (int) $data['current_step'];
        }
        if (!empty($data['current_step_label'])) {
            $shipment->current_step_label = $data['current_step_label'];
        }

        if (!empty($data['status_bea_cukai'])) {
            $shipment->status_bea_cukai = $data['status_bea_cukai'];
        }
        if (array_key_exists('no_sipdec', $data)) {
            $shipment->no_sipdec = $data['no_sipdec'];
        }
        if (array_key_exists('no_ijin_dishub', $data)) {
            $shipment->no_ijin_dishub = $data['no_ijin_dishub'];
        }
        if (array_key_exists('no_sppb', $data)) {
            $shipment->no_sppb = $data['no_sppb'];
        }

        if (in_array($data['status'], ['Delivered', 'Selesai Diterima'], true)) {
            if (!empty($data['pod_penerima'])) {
                $shipment->pod_penerima = $data['pod_penerima'];
            }

            if ($podFile) {
                $filename = 'POD_' . $shipment->no_resi . '_' . time() . '.' . $podFile->getClientOriginalExtension();
                $shipment->pod_foto = $podFile->storeAs('pod', $filename, 'public');
            }
        }

        $shipment->save();

        if (!empty($data['status_pembayaran']) && $shipment->payment) {
            $shipment->payment->status_pembayaran = $data['status_pembayaran'];
            $shipment->payment->save();
        }

        $keteranganHistory = $data['keterangan'] ?? '';
        if ($keteranganHistory === '') {
            $keteranganHistory = "Status diperbarui menjadi '{$data['status']}'"
                . (!empty($data['status_bea_cukai']) ? " [Bea Cukai: {$data['status_bea_cukai']}]" : '');
        }

        ShipmentHistory::create([
            'shipment_id' => $shipment->id,
            'status'      => $data['status'],
            'lokasi'      => $data['lokasi'],
            'keterangan'  => $keteranganHistory,
            'updated_by'  => $actorName ?: (Auth::check() ? Auth::user()->name : 'Admin Operasional DTS'),
            'created_at'  => Carbon::now(),
        ]);

        // Sinkronkan status segmen rute (shipment_legs) agar tampilan peta ikut ter-update
        $activeLegId = !empty($data['active_leg_id']) ? (int) $data['active_leg_id'] : null;
        if ($activeLegId && !empty($data['active_leg_status'])) {
            $activeLeg = $shipment->legs()->where('id', $activeLegId)->first();
            if ($activeLeg) {
                $now = Carbon::now();
                $shipment->legs()->where('leg_order', '<', $activeLeg->leg_order)->update([
                    'status' => 'completed',
                    'completed_at' => $now,
                ]);
                $activeLeg->update([
                    'status' => $data['active_leg_status'],
                    'started_at' => $activeLeg->started_at ?? $now,
                    'completed_at' => $data['active_leg_status'] === 'completed' ? $now : null,
                ]);
                $shipment->legs()->where('leg_order', '>', $activeLeg->leg_order)->update([
                    'status' => 'pending',
                    'completed_at' => null,
                ]);
            }
        } elseif (in_array($data['status'], ['Booking', 'Pick Up'], true)) {
            $shipment->legs()->update([
                'status' => 'pending',
                'completed_at' => null,
            ]);
        }

        // Catat juga ke ShipmentCheckpoint agar Riwayat Pergerakan Kargo di Lacak Resi CS & Publik ter-update
        $checkpointTitle = !empty($data['current_step_label'])
            ? preg_replace('/^\d+\.\s*/', '', (string) $data['current_step_label'])
            : $data['status'];
        $checkpointDesc = !empty($data['keterangan']) ? trim((string) $data['keterangan']) : '';

        \App\Models\ShipmentCheckpoint::create([
            'shipment_id'     => $shipment->id,
            'shipment_leg_id' => $activeLegId,
            'macro_status'    => $data['status'],
            'title'           => $checkpointTitle,
            'location_name'   => $data['lokasi'],
            'description'     => $checkpointDesc,
            'happened_at'     => Carbon::now(),
            'created_by'      => $actorName ?: (Auth::check() ? Auth::user()->name : 'Admin Operasional DTS'),
        ]);

        return $shipment;
    }

    /**
     * Rollback status pengiriman ke checkpoint riwayat sebelumnya.
     *
     * @return array{shipment: Shipment, rolled_back: bool, previous: ?ShipmentHistory}
     */
    public function rollbackOperationalStatus(int $shipmentId): array
    {
        $shipment = Shipment::with('trackingHistory')->findOrFail($shipmentId);
        $histories = $shipment->trackingHistory()->orderBy('id', 'desc')->get();

        if ($histories->count() <= 1) {
            return ['shipment' => $shipment, 'rolled_back' => false, 'previous' => null];
        }

        $histories->first()->delete();
        $previous = $histories->skip(1)->first();
        $shipment->status = $previous->status;
        $shipment->save();

        if (!empty($data['status_pembayaran']) && $shipment->payment) {
            $shipment->payment->status_pembayaran = $data['status_pembayaran'];
            $shipment->payment->save();
        }

        return ['shipment' => $shipment, 'rolled_back' => true, 'previous' => $previous];
    }

    /**
     * Pencarian cerdas pelacakan resi & penyusunan data pipeline 8 tahap untuk Publik maupun CS.
     *
     * @return array{shipment: ?array, sampleResiList: array<int, string>, trackingNumber: string}
     */
    public function smartTrackingLookup(?string $rawSearch, bool $forPublic = false): array
    {
        $search = trim((string) $rawSearch);
        $cleaned = preg_replace('/[^a-zA-Z0-9]/', '', $search);
        $dbShipment = null;
        $withRelations = ['items', 'payment', 'trackingHistory', 'legs', 'checkpoints.leg'];

        if ($search !== '') {
            $dbShipment = Shipment::with($withRelations)
                ->where('no_resi', $search)
                ->orWhere('no_resi', 'DTS-' . $search)
                ->orWhere('no_resi', 'like', "%{$search}%")
                ->orWhere('no_bl', 'like', "%{$search}%")
                ->orWhere('no_kontainer', 'like', "%{$search}%")
                ->orWhere('no_po_pelanggan', 'like', "%{$search}%")
                ->first();

            if (!$dbShipment && !empty($cleaned)) {
                $dbShipment = Shipment::with($withRelations)
                    ->whereRaw("REPLACE(REPLACE(no_resi, '-', ''), ' ', '') LIKE ?", ['%' . $cleaned . '%'])
                    ->first();
            }
        } elseif ($search === '') {
            $dbShipment = Shipment::with($withRelations)
                ->latest()
                ->first();
        }

        $sampleResiList = Shipment::latest()->take(4)->pluck('no_resi')->toArray();
        if (empty($sampleResiList)) {
            $sampleResiList = ['DTS-01112026001', 'DTS-01112026002', 'DTS-01112026003'];
        }

        if (!$dbShipment) {
            return [
                'shipment'       => null,
                'sampleResiList' => $sampleResiList,
                'trackingNumber' => $search,
            ];
        }

        $shipmentPayload = $this->formatTrackingPayload($dbShipment, $forPublic);

        return [
            'shipment'       => $shipmentPayload,
            'sampleResiList' => $sampleResiList,
            'trackingNumber' => $forPublic ? $dbShipment->no_resi : $search,
        ];
    }

    /**
     * KPI ringkasan operasional untuk Dashboard Admin.
     *
     * @return array<string, mixed>
     */
    public function getAdminDashboardStats(): array
    {
        $shipmentAgg = Shipment::selectRaw("
            SUM(CASE WHEN status IN ('Booking', 'Pick Up', 'Penjemputan', 'Booking Diterima') THEN 1 ELSE 0 END) as need_pickup,
            SUM(CASE WHEN status IN ('Customs Clearance', 'Pemeriksaan Bea Cukai') OR status_bea_cukai IN ('Pending', 'In Inspection', 'Pemeriksaan Fisik', 'Draft Pengajuan PPFTZ-03', 'Verifikasi Dokumen PPFTZ-03', 'Jalur Merah (Pemeriksaan Fisik)') THEN 1 ELSE 0 END) as customs_process,
            SUM(CASE WHEN status IN ('On Process', 'In Transit', 'Berthing', 'Delivery', 'Dalam Perjalanan', 'Sandar Pelabuhan', 'Pengantaran') THEN 1 ELSE 0 END) as in_transit
        ")->first();

        $paymentAgg = Payment::where('status_pembayaran', 'Unpaid')
            ->selectRaw("COUNT(*) as unpaid_count, COALESCE(SUM(jumlah), 0) as unpaid_sum")
            ->first();

        return [
            'need_pickup'     => (int) ($shipmentAgg->need_pickup ?? 0),
            'customs_process' => (int) ($shipmentAgg->customs_process ?? 0),
            'in_transit'      => (int) ($shipmentAgg->in_transit ?? 0),
            'unpaid_count'    => (int) ($paymentAgg->unpaid_count ?? 0),
            'unpaid_sum'      => (float) ($paymentAgg->unpaid_sum ?? 0),
        ];
    }

    /**
     * Ringkasan analitik eksekutif untuk Dashboard Manager.
     *
     * @return array<string, mixed>
     */
    public function getExecutiveOverview(?int $selectedYear = null): array
    {
        $now = Carbon::now();
        $selectedYear = $selectedYear ?: $now->year;
        $lastMonthDate = $now->copy()->subMonth();

        $shipmentAgg = Shipment::selectRaw("
            COUNT(*) as total_shipments,
            COALESCE(SUM(total_tarif), 0) as total_transaction_value,
            SUM(CASE WHEN MONTH(created_at) = ? AND YEAR(created_at) = ? THEN 1 ELSE 0 END) as this_month,
            SUM(CASE WHEN MONTH(created_at) = ? AND YEAR(created_at) = ? THEN 1 ELSE 0 END) as last_month,
            SUM(CASE WHEN status IN ('Delivered', 'Selesai Diterima', 'Tiba di Tujuan') THEN 1 ELSE 0 END) as delivered_count,
            SUM(CASE WHEN status IN ('Booking', 'Booking Diterima', 'Pick Up', 'Penjemputan') THEN 1 ELSE 0 END) as dist_booking,
            SUM(CASE WHEN status IN ('On Process', 'Konsolidasi', 'Customs Clearance', 'Pemeriksaan Bea Cukai') THEN 1 ELSE 0 END) as dist_process,
            SUM(CASE WHEN status IN ('In Transit', 'Dalam Perjalanan', 'Berthing', 'Sandar Pelabuhan') THEN 1 ELSE 0 END) as dist_transit,
            SUM(CASE WHEN status IN ('Delivery', 'Pengantaran') THEN 1 ELSE 0 END) as dist_delivery
        ", [$now->month, $now->year, $lastMonthDate->month, $lastMonthDate->year])->first();

        $totalShipments = (int) ($shipmentAgg->total_shipments ?? 0);
        $thisMonth = (int) ($shipmentAgg->this_month ?? 0);
        $lastMonth = (int) ($shipmentAgg->last_month ?? 0);
        $deliveredCount = (int) ($shipmentAgg->delivered_count ?? 0);

        $growthRate = $lastMonth > 0
            ? round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1)
            : ($thisMonth > 0 ? 100 : 0);

        $paymentAgg = Payment::selectRaw("
            COALESCE(SUM(jumlah), 0) as total_invoice_billed,
            COALESCE(SUM(CASE WHEN status_pembayaran = 'Paid' THEN jumlah ELSE 0 END), 0) as total_revenue_paid,
            COALESCE(SUM(CASE WHEN status_pembayaran = 'Unpaid' THEN jumlah ELSE 0 END), 0) as total_revenue_unpaid
        ")->first();

        $fleetAgg = Fleet::selectRaw("
            COUNT(*) as total_fleets,
            SUM(CASE WHEN status_armada = 'Tersedia' THEN 1 ELSE 0 END) as available_fleets
        ")->first();

        $stats = [
            'total_shipments'         => $totalShipments,
            'this_month_shipments'    => $thisMonth,
            'growth_rate'             => $growthRate,
            'success_rate'            => $totalShipments > 0 ? round(($deliveredCount / $totalShipments) * 100, 1) : 100,
            'total_revenue_paid'      => (float) ($paymentAgg->total_revenue_paid ?? 0),
            'total_revenue_unpaid'    => (float) ($paymentAgg->total_revenue_unpaid ?? 0),
            'total_transaction_value' => (float) ($shipmentAgg->total_transaction_value ?? 0),
            'total_invoice_billed'    => (float) ($paymentAgg->total_invoice_billed ?? 0),
            'available_fleets'        => (int) ($fleetAgg->available_fleets ?? 0),
            'total_fleets'            => (int) ($fleetAgg->total_fleets ?? 0),
        ];

        $sixMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
        $monthlyShipmentMap = Shipment::where('created_at', '>=', $sixMonthsStart)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as cnt")
            ->groupBy('ym')
            ->pluck('cnt', 'ym');
        $monthlyRevenueMap = Payment::where('status_pembayaran', 'Paid')
            ->where('created_at', '>=', $sixMonthsStart)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COALESCE(SUM(jumlah), 0) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $monthlyLabels = [];
        $monthlyCounts = [];
        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $now->copy()->subMonths($i);
            $ym = $monthDate->format('Y-m');
            $monthlyLabels[] = $monthDate->translatedFormat('M Y');
            $monthlyCounts[] = (int) ($monthlyShipmentMap[$ym] ?? 0);
            $monthlyRevenue[] = (float) ($monthlyRevenueMap[$ym] ?? 0);
        }

        $fiveYearsStart = $now->copy()->subYears(4)->startOfYear();
        $yearlyShipmentMap = Shipment::where('created_at', '>=', $fiveYearsStart)
            ->selectRaw("YEAR(created_at) as yr, COUNT(*) as cnt")
            ->groupBy('yr')
            ->pluck('cnt', 'yr');
        $yearlyRevenueMap = Payment::where('status_pembayaran', 'Paid')
            ->where('created_at', '>=', $fiveYearsStart)
            ->selectRaw("YEAR(created_at) as yr, COALESCE(SUM(jumlah), 0) as total")
            ->groupBy('yr')
            ->pluck('total', 'yr');

        $yearlyRevenueUnpaidMap = Payment::where('status_pembayaran', 'Unpaid')
            ->where('created_at', '>=', $fiveYearsStart)
            ->selectRaw("YEAR(created_at) as yr, COALESCE(SUM(jumlah), 0) as total")
            ->groupBy('yr')
            ->pluck('total', 'yr');

        $yearlyLabels = [];
        $yearlyCounts = [];
        $yearlyRevenue = [];
        $yearlyRevenuePaid = [];
        $yearlyRevenueUnpaid = [];
        for ($y = $now->year - 4; $y <= $now->year; $y++) {
            $yearlyLabels[] = (string) $y;
            $yearlyCounts[] = (int) ($yearlyShipmentMap[$y] ?? 0);
            $yearlyRevenue[] = (float) ($yearlyRevenueMap[$y] ?? 0);
            $yearlyRevenuePaid[] = (float) ($yearlyRevenueMap[$y] ?? 0);
            $yearlyRevenueUnpaid[] = (float) ($yearlyRevenueUnpaidMap[$y] ?? 0);
        }

        $statusDistribution = [
            'Booking / Pick Up'   => (int) ($shipmentAgg->dist_booking ?? 0),
            'Proses & Bea Cukai'  => (int) ($shipmentAgg->dist_process ?? 0),
            'Transit & Pelayaran' => (int) ($shipmentAgg->dist_transit ?? 0),
            'Last-Mile Delivery'  => (int) ($shipmentAgg->dist_delivery ?? 0),
            'Selesai (Delivered)' => $deliveredCount,
        ];

        $minPaymentYear = (int) (Payment::min(\Illuminate\Support\Facades\DB::raw('YEAR(created_at)')) ?? $now->year);
        $minShipmentYear = (int) (Shipment::min(\Illuminate\Support\Facades\DB::raw('YEAR(created_at)')) ?? $now->year);
        $startYear = min($minPaymentYear ?: $now->year, $minShipmentYear ?: $now->year, $now->year);
        $endYear = max($now->year, $selectedYear);
        $availableYears = range($startYear, $endYear);

        $yearPaidMap = Payment::where('status_pembayaran', 'Paid')
            ->whereYear('created_at', $selectedYear)
            ->selectRaw('MONTH(created_at) as m, COALESCE(SUM(jumlah), 0) as total')
            ->groupBy('m')
            ->pluck('total', 'm');
        $yearUnpaidMap = Payment::where('status_pembayaran', 'Unpaid')
            ->whereYear('created_at', $selectedYear)
            ->selectRaw('MONTH(created_at) as m, COALESCE(SUM(jumlah), 0) as total')
            ->groupBy('m')
            ->pluck('total', 'm');

        $revenue12Labels = [];
        $revenue12Paid = [];
        $revenue12Unpaid = [];
        for ($m = 1; $m <= 12; $m++) {
            $revenue12Labels[] = Carbon::createFromDate($selectedYear, $m, 1)->translatedFormat('M');
            $revenue12Paid[] = (float) ($yearPaidMap[$m] ?? 0);
            $revenue12Unpaid[] = (float) ($yearUnpaidMap[$m] ?? 0);
        }

        $yearTotalShipmentsMap = Shipment::whereYear('created_at', $selectedYear)
            ->selectRaw('MONTH(created_at) as m, COUNT(*) as cnt')
            ->groupBy('m')
            ->pluck('cnt', 'm');

        $shipment12Total = [];
        for ($m = 1; $m <= 12; $m++) {
            $shipment12Total[] = (int) ($yearTotalShipmentsMap[$m] ?? 0);
        }

        $modasList = ['Laut FCL', 'Laut LCL', 'Darat', 'Udara', 'Kombinasi'];
        $shipment12ByModa = [];
        $shipmentYearlyByModa = [];
        foreach ($modasList as $moda) {
            $baseQ = Shipment::query();
            if ($moda === 'Kombinasi') {
                $baseQ->where(function ($sub) {
                    $sub->where('moda_layanan', 'like', '%Kombinasi%')
                        ->orWhere('moda_layanan', 'like', '%+%');
                });
            } else {
                $baseQ->where('moda_layanan', 'like', $moda . '%')
                    ->where('moda_layanan', 'not like', '%Kombinasi%')
                    ->where('moda_layanan', 'not like', '%+%');
            }

            $mMap = (clone $baseQ)->whereYear('created_at', $selectedYear)
                ->selectRaw('MONTH(created_at) as m, COUNT(*) as cnt')
                ->groupBy('m')
                ->pluck('cnt', 'm');
            $mArr = [];
            for ($m = 1; $m <= 12; $m++) {
                $mArr[] = (int) ($mMap[$m] ?? 0);
            }
            $shipment12ByModa[$moda] = $mArr;

            $yMap = (clone $baseQ)->where('created_at', '>=', $fiveYearsStart)
                ->selectRaw('YEAR(created_at) as yr, COUNT(*) as cnt')
                ->groupBy('yr')
                ->pluck('cnt', 'yr');
            $yArr = [];
            for ($y = $now->year - 4; $y <= $now->year; $y++) {
                $yArr[] = (int) ($yMap[$y] ?? 0);
            }
            $shipmentYearlyByModa[$moda] = $yArr;
        }

        $recentShipments = Shipment::with(['payment', 'items'])->orderBy('id', 'desc')->take(10)->get();

        return array_merge(compact(
            'stats',
            'monthlyLabels',
            'monthlyCounts',
            'monthlyRevenue',
            'yearlyLabels',
            'yearlyCounts',
            'yearlyRevenue',
            'yearlyRevenuePaid',
            'yearlyRevenueUnpaid',
            'statusDistribution',
            'recentShipments',
            'availableYears',
            'selectedYear',
            'revenue12Labels',
            'revenue12Paid',
            'revenue12Unpaid',
            'shipment12Total',
            'shipment12ByModa',
            'shipmentYearlyByModa'
        ), $this->buildModaMonthlySeries($now));
    }

    /**
     * Analitik performa moda layanan, rute terpopuler, dan ketepatan bea cukai untuk Manager.
     *
     * @return array<string, mixed>
     */
    public function getServicePerformance(): array
    {
        $modas = ['Laut FCL', 'Laut LCL', 'Darat', 'Udara', 'Kombinasi'];
        $modaLabels = [];
        $modaVolume = [];
        $modaRevenue = [];

        foreach ($modas as $moda) {
            $modaLabels[] = $moda;
            $q = Shipment::query();
            if ($moda === 'Kombinasi') {
                $q->where(function ($sub) {
                    $sub->where('moda_layanan', 'like', '%Kombinasi%')
                        ->orWhere('moda_layanan', 'like', '%+%');
                });
            } else {
                $q->where('moda_layanan', 'like', $moda . '%')
                    ->where('moda_layanan', 'not like', '%Kombinasi%')
                    ->where('moda_layanan', 'not like', '%+%');
            }
            $modaVolume[] = (clone $q)->count();
            $modaRevenue[] = (float) (clone $q)->sum('total_tarif');
        }

        $topRoutes = Shipment::select('kota_asal', 'kota_tujuan', DB::raw('count(*) as total_volume'), DB::raw('sum(total_tarif) as total_omzet'))
            ->groupBy('kota_asal', 'kota_tujuan')
            ->orderBy('total_volume', 'desc')
            ->take(8)
            ->get();

        $totalBC = Shipment::count();
        $bcCleared = Shipment::where(function ($q) {
            $q->where('status_bea_cukai', 'like', '%Cleared%')
                ->orWhere('status_bea_cukai', 'like', '%Approved%')
                ->orWhere('status_bea_cukai', 'like', '%Hijau%')
                ->orWhere('status_bea_cukai', 'like', '%Selesai%');
        })->count();

        $bcRejected = Shipment::where(function ($q) {
            $q->where('status_bea_cukai', 'like', '%Rejected%')
                ->orWhere('status_bea_cukai', 'like', '%Tolak%')
                ->orWhere('status_bea_cukai', 'like', '%Merah%');
        })->count();

        $bcPending = max(0, $totalBC - ($bcCleared + $bcRejected));

        $modaMonthly = $this->buildModaMonthlySeries(Carbon::now());

        return array_merge(
            compact('modaLabels', 'modaVolume', 'modaRevenue', 'topRoutes', 'totalBC', 'bcCleared', 'bcRejected', 'bcPending'),
            $modaMonthly
        );
    }

    /**
     * Susun data line chart bulanan (6 bulan terakhir) per moda layanan.
     *
     * @return array<string, mixed>
     */
    private function buildModaMonthlySeries(Carbon $now): array
    {
        $sixMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
        $labels = [];
        $ymKeys = [];
        for ($i = 5; $i >= 0; $i--) {
            $d = $now->copy()->subMonths($i);
            $ymKeys[] = $d->format('Y-m');
            $labels[] = $d->translatedFormat('M Y');
        }

        $modas = ['Laut FCL', 'Laut LCL', 'Darat', 'Udara', 'Kombinasi'];
        $series = [];

        foreach ($modas as $moda) {
            $q = Shipment::where('created_at', '>=', $sixMonthsStart);
            if ($moda === 'Kombinasi') {
                $q->where(function ($sub) {
                    $sub->where('moda_layanan', 'like', '%Kombinasi%')
                        ->orWhere('moda_layanan', 'like', '%+%');
                });
            } else {
                $q->where('moda_layanan', 'like', $moda . '%')
                    ->where('moda_layanan', 'not like', '%Kombinasi%')
                    ->where('moda_layanan', 'not like', '%+%');
            }

            $map = $q->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as cnt")
                ->groupBy('ym')
                ->pluck('cnt', 'ym');

            $data = [];
            foreach ($ymKeys as $ym) {
                $data[] = (int) ($map[$ym] ?? 0);
            }
            $series[$moda] = $data;
        }

        return [
            'modaMonthlyLabels' => $labels,
            'modaMonthlySeries' => $series,
        ];
    }

    /**
     * Builder query laporan pengiriman Manager (dipakai oleh halaman laporan & ekspor CSV).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildReportQuery(array $filters): Builder
    {
        $query = Shipment::with([
            'payment',
            'items',
            'creator',
            'history',
            'changeRequests.requester',
            'changeRequests.reviewer',
            'changeRequests.approver',
        ])->orderBy('id', 'desc');

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                    ->orWhere('pengirim_nama', 'like', "%{$search}%")
                    ->orWhere('penerima_nama', 'like', "%{$search}%")
                    ->orWhere('kota_asal', 'like', "%{$search}%")
                    ->orWhere('kota_tujuan', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['moda']) && $filters['moda'] !== 'Semua') {
            $query->where('moda_layanan', $filters['moda']);
        }

        if (!empty($filters['status']) && $filters['status'] !== 'Semua') {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('tanggal_rencana', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('tanggal_rencana', '<=', $filters['end_date']);
        }

        return $query;
    }

    /**
     * Daftar pengiriman berpaginasi untuk modul CS.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateForCs(array $filters, int $perPage = 10)
    {
        $query = Shipment::with([
            'items',
            'payment:id,shipment_id,status_pembayaran,jumlah',
            'creator:id,name',
            'history:id,shipment_id,status,lokasi,keterangan,updated_by,created_at',
            'changeRequests:id,shipment_id,requested_by_cs,reviewed_by_admin,approved_by_manager,status,cs_message,created_at',
            'changeRequests.requester:id,name',
            'changeRequests.reviewer:id,name',
            'changeRequests.approver:id,name',
        ])->latest();

        if (!empty($filters['q'])) {
            $search = (string) $filters['q'];
            $query->where(function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                    ->orWhere('pengirim_nama', 'like', "%{$search}%")
                    ->orWhere('penerima_nama', 'like', "%{$search}%")
                    ->orWhere('kota_tujuan', 'like', "%{$search}%")
                    ->orWhere('no_kontainer', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status']) && $filters['status'] !== 'All') {
            $query->where('status', $filters['status']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Daftar pengiriman berpaginasi lengkap untuk modul Admin Operasional.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateForAdmin(array $filters, int $perPage = 15)
    {
        $query = Shipment::with([
            'payment', 'history', 'trackingHistory', 'items', 'legs', 'documents', 'creator',
            'changeRequests.requester', 'changeRequests.reviewer', 'changeRequests.approver',
        ]);

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                    ->orWhere('no_kontainer', 'like', "%{$search}%")
                    ->orWhere('nama_kapal', 'like', "%{$search}%")
                    ->orWhere('pengirim_nama', 'like', "%{$search}%")
                    ->orWhere('penerima_nama', 'like', "%{$search}%")
                    ->orWhere('kota_asal', 'like', "%{$search}%")
                    ->orWhere('kota_tujuan', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['status_bea_cukai'])) {
            $query->where('status_bea_cukai', $filters['status_bea_cukai']);
        }
        if (!empty($filters['moda'])) {
            $query->where('moda_layanan', $filters['moda']);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString();
    }

    /**
     * Data keuangan & tagihan berpaginasi untuk modul Admin.
     *
     * @param  array<string, mixed>  $filters
     * @return array{payments: mixed, financeStats: array<string, mixed>}
     */
    public function getFinanceData(array $filters, int $perPage = 15): array
    {
        $financeStats = [
            'paid_sum'     => Payment::where('status_pembayaran', 'Paid')->sum('jumlah'),
            'paid_count'   => Payment::where('status_pembayaran', 'Paid')->count(),
            'unpaid_sum'   => Payment::where('status_pembayaran', 'Unpaid')->sum('jumlah'),
            'unpaid_count' => Payment::where('status_pembayaran', 'Unpaid')->count(),
            'total_sum'    => Payment::sum('jumlah'),
            'total_count'  => Payment::count(),
        ];

        $query = Payment::with('shipment');
        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('no_invoice', 'like', "%{$search}%")
                    ->orWhereHas('shipment', function ($sq) use ($search) {
                        $sq->where('no_resi', 'like', "%{$search}%")
                            ->orWhere('pengirim_nama', 'like', "%{$search}%")
                            ->orWhere('penerima_nama', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['status_pembayaran'])) {
            $query->where('status_pembayaran', $filters['status_pembayaran']);
        }

        return [
            'payments'     => $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString(),
            'financeStats' => $financeStats,
        ];
    }

    /**
     * Ekspor laporan pengiriman terfilter ke stream CSV (UTF-8 BOM untuk Excel).
     *
     * @param  array<string, mixed>  $filters
     */
    public function streamReportsCsv(array $filters): StreamedResponse
    {
        $shipments = $this->buildReportQuery($filters)->get();
        $filename = 'laporan_pengiriman_dts_' . date('Y-m-d_His') . '.csv';

        $response = new StreamedResponse(function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No. Resi', 'Tanggal Rencana', 'Pengirim', 'Telepon Pengirim', 'Kota Asal',
                'Penerima', 'Telepon Penerima', 'Kota Tujuan', 'Moda Layanan',
                'Nama Kapal / Armada', 'No. Kontainer', 'Total Koli (Pcs)',
                'Total Berat (Kg)', 'Total Volume (CBM)', 'Tarif Pengiriman (Rp)',
                'Status Operasional', 'Status Bea Cukai FTZ', 'Status Pembayaran', 'Dibuat Pada',
            ]);

            foreach ($shipments as $s) {
                fputcsv($handle, [
                    $s->no_resi,
                    optional($s->tanggal_rencana)->format('Y-m-d') ?? $s->created_at->format('Y-m-d'),
                    $s->pengirim_nama,
                    $s->pengirim_telepon,
                    $s->kota_asal,
                    $s->penerima_nama,
                    $s->penerima_telepon,
                    $s->kota_tujuan,
                    $s->moda_layanan,
                    $s->nama_kapal ?? '-',
                    $s->no_kontainer ?? '-',
                    $s->total_pcs,
                    $s->total_berat,
                    $s->total_volume,
                    $s->total_tarif,
                    $s->status,
                    $s->status_bea_cukai ?? '-',
                    optional($s->payment)->status_pembayaran ?? 'Unpaid',
                    $s->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    /**
     * Selesaikan ID user pegawai yang melakukan operasi (mendukung fallback akun demo per peran).
     */
    public function resolveStaffUserId(?int $preferredId = null, string $role = 'cs'): int
    {
        $resolved = $preferredId ?? Auth::id() ?? session('auth_user.id');
        if ($resolved) {
            return (int) $resolved;
        }

        $defaults = [
            'cs'      => ['username' => 'cs_sarah', 'name' => 'Sarah Amanda', 'email' => 'cs@dtslogistics.co.id'],
            'admin'   => ['username' => 'admin_dimas', 'name' => 'Dimas Pratama', 'email' => 'admin@dtslogistics.co.id'],
            'manager' => ['username' => 'manager_hendra', 'name' => 'Hendra Gunawan', 'email' => 'manager@dtslogistics.co.id'],
        ];
        $preset = $defaults[$role] ?? $defaults['cs'];

        $user = User::where('role', $role)->first() ?: User::firstOrCreate(
            ['username' => $preset['username']],
            [
                'name'      => $preset['name'],
                'email'     => $preset['email'],
                'password'  => Hash::make('password123'),
                'role'      => $role,
                'is_active' => true,
            ]
        );

        return (int) $user->id;
    }

    /**
     * Normalisasi string moda layanan ke enum 'darat', 'laut', atau 'udara'.
     */
    public function normalizeModa(?string $rawModa): string
    {
        $lower = strtolower((string) $rawModa);
        if (str_contains($lower, 'laut') || str_contains($lower, 'sea') || str_contains($lower, 'fcl') || str_contains($lower, 'lcl') || str_contains($lower, 'kapal')) {
            return 'laut';
        }
        if (str_contains($lower, 'udara') || str_contains($lower, 'air') || str_contains($lower, 'pesawat')) {
            return 'udara';
        }
        return 'darat';
    }

    /**
     * Tambah aktivitas checkpoint riwayat kargo (TikTok Shop style) & sinkronkan status segmen/foto.
     *
     * @param  array<string, mixed>  $data
     */
    public function addCheckpoint(int $shipmentId, array $data, ?string $actorName = null): \App\Models\ShipmentCheckpoint
    {
        return DB::transaction(function () use ($shipmentId, $data, $actorName) {
            $shipment = Shipment::with('legs')->findOrFail($shipmentId);
            $actor = $actorName ?: session('auth_user.name', 'Operasional Logistik DTS');

            $macroStatus = $data['macro_status'] ?? 'Dalam Perjalanan & Transit';
            $title = $data['title'] ?? 'Laporan Posisi Kargo';
            $locationName = $data['location_name'] ?? ($shipment->port_of_loading ?: $shipment->kota_asal);
            $description = $data['description'] ?? null;
            $happenedAt = !empty($data['happened_at']) ? Carbon::parse($data['happened_at']) : now();
            $activeLegId = !empty($data['active_leg_id']) ? (int) $data['active_leg_id'] : null;

            // Foto Bukti Awal (Pick Up)
            if (isset($data['pickup_photo']) && $data['pickup_photo'] instanceof \Illuminate\Http\UploadedFile) {
                $pickupPath = $data['pickup_photo']->store('tracking_photos/pickup', 'public');
                $shipment->pickup_photo = $pickupPath;
                $shipment->pickup_at = $happenedAt;
            }

            // Foto Bukti Akhir (POD)
            if (isset($data['pod_photo']) && $data['pod_photo'] instanceof \Illuminate\Http\UploadedFile) {
                $podPath = $data['pod_photo']->store('tracking_photos/pod', 'public');
                $shipment->pod_photo = $podPath;
                $shipment->pod_foto = $podPath;
                $shipment->pod_at = $happenedAt;
                $shipment->pod_tanggal = $happenedAt;
            }
            if (!empty($data['pod_penerima'])) {
                $shipment->pod_penerima = $data['pod_penerima'];
            }

            // Sinkronkan status utama shipment
            $statusMap = [
                'Booking Diterima'           => 'Booking Diterima',
                'Pick Up / Penjemputan'      => 'Penjemputan',
                'Dalam Perjalanan & Transit' => 'In Transit',
                'Proses Pengantaran Akhir'   => 'Pengantaran',
                'Selesai (POD)'              => 'Terkirim',
            ];
            $shipment->status = $statusMap[$macroStatus] ?? $macroStatus;
            $shipment->save();

        if (!empty($data['status_pembayaran']) && $shipment->payment) {
            $shipment->payment->status_pembayaran = $data['status_pembayaran'];
            $shipment->payment->save();
        }

            // Pembaruan status legs
            if ($macroStatus === 'Selesai (POD)') {
                \App\Models\ShipmentLeg::where('shipment_id', $shipment->id)->update([
                    'status'       => 'completed',
                    'completed_at' => $happenedAt,
                ]);
            } elseif ($activeLegId) {
                $targetLeg = \App\Models\ShipmentLeg::where('shipment_id', $shipment->id)->where('id', $activeLegId)->first();
                if ($targetLeg) {
                    \App\Models\ShipmentLeg::where('shipment_id', $shipment->id)
                        ->where('leg_order', '<', $targetLeg->leg_order)
                        ->update(['status' => 'completed', 'completed_at' => $happenedAt]);

                    $targetLeg->update([
                        'status'     => 'in_transit',
                        'started_at' => $targetLeg->started_at ?: $happenedAt,
                    ]);

                    \App\Models\ShipmentLeg::where('shipment_id', $shipment->id)
                        ->where('leg_order', '>', $targetLeg->leg_order)
                        ->update(['status' => 'pending']);
                }
            }

            // Simpan Checkpoint ke shipment_checkpoints
            $checkpoint = \App\Models\ShipmentCheckpoint::create([
                'shipment_id'     => $shipment->id,
                'shipment_leg_id' => $activeLegId,
                'macro_status'    => $macroStatus,
                'title'           => $title,
                'location_name'   => $locationName,
                'description'     => $description,
                'happened_at'     => $happenedAt,
                'created_by'      => $actor,
            ]);

            // Simpan juga ke shipment_history untuk riwayat terintegrasi
            ShipmentHistory::create([
                'shipment_id' => $shipment->id,
                'status'      => $title . ' (' . $macroStatus . ')',
                'lokasi'      => $locationName,
                'keterangan'  => $description ?: 'Pergerakan kargo tercatat resmi dalam sistem.',
                'updated_by'  => $actor,
                'created_at'  => $happenedAt,
            ]);

            return $checkpoint;
        });
    }

    /**
     * Format objek Shipment menjadi array tampilan pelacakan lengkap.
     *
     * @return array<string, mixed>
     */
    private function formatTrackingPayload(Shipment $dbShipment, bool $forPublic): array
    {
        $macroMap = [
            'Booking'                   => 1, 'Booking Diterima'          => 1,
            'Pick Up'                   => 2, 'Penjemputan'               => 2, 'Pick Up / Penjemputan' => 2,
            'On Process'                => 3, 'Konsolidasi'               => 3, 'In Transit'            => 3,
            'Dalam Perjalanan'          => 3, 'Dalam Perjalanan & Transit'=> 3, 'Berthing'              => 3,
            'Sandar Pelabuhan'          => 3, 'Customs Clearance'         => 3, 'Pemeriksaan Bea Cukai' => 3,
            'Delivery'                  => 4, 'Pengantaran'               => 4, 'Proses Pengantaran Akhir' => 4,
            'Delivered'                 => 5, 'Selesai Diterima'          => 5, 'Tiba di Tujuan'        => 5,
            'Terkirim'                  => 5, 'Selesai (POD)'             => 5,
        ];
        $currentMacro = $macroMap[$dbShipment->status] ?? 3;

        // 4-5 Macro Status Universal
        $macroStages = [
            ['step' => 1, 'name' => 'Booking Diterima', 'desc' => 'Order terkonfirmasi', 'done' => $currentMacro >= 1, 'current' => $currentMacro === 1],
            ['step' => 2, 'name' => 'Pick Up / Penjemputan', 'desc' => 'Diambil dari shipper', 'done' => $currentMacro >= 2, 'current' => $currentMacro === 2],
            ['step' => 3, 'name' => 'Dalam Perjalanan & Transit', 'desc' => 'Pergerakan antarmoda', 'done' => $currentMacro >= 3, 'current' => $currentMacro === 3],
            ['step' => 4, 'name' => 'Proses Pengantaran Akhir', 'desc' => 'Kurir menuju penerima', 'done' => $currentMacro >= 4, 'current' => $currentMacro === 4],
            ['step' => 5, 'name' => 'Selesai (POD)', 'desc' => 'Diterima konsinyee sah', 'done' => $currentMacro >= 5, 'current' => $currentMacro === 5],
        ];

        // Format Segmen Multimodal (shipment_legs)
        $dbLegs = $dbShipment->legs;
        if ($dbLegs->isEmpty()) {
            $directModa = $this->normalizeModa($dbShipment->moda_layanan ?? 'darat');
            $legsPayload = [
                [
                    'id'               => 0,
                    'leg_order'        => 1,
                    'moda'             => $directModa,
                    'moda_label'       => match ($directModa) { 'laut' => 'Laut (Kapal)', 'udara' => 'Udara (Pesawat)', default => 'Darat (Truk)' },
                    'moda_icon'        => match ($directModa) { 'laut' => 'ship', 'udara' => 'plane', default => 'truck' },
                    'origin_name'      => $dbShipment->pengirim_alamat ?: ($dbShipment->port_of_loading ?: ($dbShipment->kota_asal ?: 'Hub Asal')),
                    'origin'           => [$dbShipment->origin_lat !== null ? (float) $dbShipment->origin_lat : 1.1611, $dbShipment->origin_lng !== null ? (float) $dbShipment->origin_lng : 104.0044],
                    'destination_name' => $dbShipment->penerima_alamat ?: ($dbShipment->port_of_discharge ?: ($dbShipment->kota_tujuan ?: 'Hub Tujuan')),
                    'destination'      => [$dbShipment->dest_lat !== null ? (float) $dbShipment->dest_lat : -6.1025, $dbShipment->dest_lng !== null ? (float) $dbShipment->dest_lng : 106.8833],
                    'armada_name'      => $dbShipment->nama_kapal ?: 'Armada Logistik DTS',
                    'status'           => $currentMacro === 5 ? 'completed' : 'in_transit',
                ],
            ];
        } else {
            $totalLegs = count($dbLegs);
            $legsPayload = $dbLegs->map(function ($leg, $index) use ($dbShipment, $totalLegs) {
                $origLat = $leg->origin_lat !== null ? (float) $leg->origin_lat : null;
                $origLng = $leg->origin_lng !== null ? (float) $leg->origin_lng : null;
                $destLat = $leg->destination_lat !== null ? (float) $leg->destination_lat : null;
                $destLng = $leg->destination_lng !== null ? (float) $leg->destination_lng : null;

                // Pastikan leg awal memprioritaskan pinpoint koordinat pengirim jika ada
                if ($index === 0 && $dbShipment->origin_lat !== null && $dbShipment->origin_lng !== null) {
                    $origLat = (float) $dbShipment->origin_lat;
                    $origLng = (float) $dbShipment->origin_lng;
                }
                // Pastikan leg akhir memprioritaskan pinpoint koordinat penerima jika ada
                if ($index === ($totalLegs - 1) && $dbShipment->dest_lat !== null && $dbShipment->dest_lng !== null) {
                    $destLat = (float) $dbShipment->dest_lat;
                    $destLng = (float) $dbShipment->dest_lng;
                }

                return [
                    'id'               => $leg->id,
                    'leg_order'        => $leg->leg_order,
                    'moda'             => strtolower($leg->moda),
                    'moda_label'       => $leg->moda_label,
                    'moda_icon'        => $leg->moda_icon,
                    'origin_name'      => $leg->origin_name,
                    'origin'           => [$origLat, $origLng],
                    'destination_name' => $leg->destination_name,
                    'destination'      => [$destLat, $destLng],
                    'armada_name'      => $leg->armada_name,
                    'status'           => $leg->status,
                ];
            })->values()->all();
        }

        // Susun Riwayat Checkpoints Dinamis (TikTok Shop Style)
        $rawCheckpoints = $dbShipment->checkpoints;
        $checkpoints = [];

        if ($rawCheckpoints && $rawCheckpoints->isNotEmpty()) {
            foreach ($rawCheckpoints as $idx => $cp) {
                $checkpoints[] = [
                    'id'               => $cp->id,
                    'time'             => $cp->happened_at->format('d M Y, H:i') . ' WIB',
                    'date_short'       => $cp->happened_at->format('d M Y'),
                    'time_short'       => $cp->happened_at->format('H:i') . ' WIB',
                    'macro_status'     => $cp->macro_status ?: 'Dalam Perjalanan & Transit',
                    'title'            => $cp->title,
                    'location'         => $this->formatShortLocation($cp->location_name),
                    'desc'             => $cp->description ?: 'Laporan pergerakan fisik kargo tercatat resmi.',
                    'pic'              => $cp->created_by ?: 'Operasional Logistik DTS',
                    'is_current'       => $idx === 0,
                    'leg'              => $cp->leg ? [
                        'leg_order'    => $cp->leg->leg_order,
                        'moda'         => $cp->leg->moda,
                        'label'        => $cp->leg->moda_label,
                        'icon'         => $cp->leg->moda_icon,
                        'armada'       => $cp->leg->armada_name,
                    ] : null,
                    'has_pickup_photo' => ($cp->macro_status === 'Pick Up / Penjemputan' || str_contains(strtolower($cp->title), 'pick up') || str_contains(strtolower($cp->title), 'jemput')) && !empty($dbShipment->pickup_photo),
                    'has_pod_photo'    => ($cp->macro_status === 'Selesai (POD)' || str_contains(strtolower($cp->title), 'selesai') || str_contains(strtolower($cp->title), 'terima')) && (!empty($dbShipment->pod_photo) || !empty($dbShipment->pod_foto)),
                ];
            }
        } else {
            // Fallback ke trackingHistory
            $operationalHistories = $dbShipment->trackingHistory
                ->reject(fn (ShipmentHistory $h) => $h->isInternalAuditEntry())
                ->values();

            foreach ($operationalHistories as $idx => $history) {
                $checkpoints[] = [
                    'id'               => $history->id,
                    'time'             => $history->created_at->format('d M Y, H:i') . ' WIB',
                    'date_short'       => $history->created_at->format('d M Y'),
                    'time_short'       => $history->created_at->format('H:i') . ' WIB',
                    'macro_status'     => 'Dalam Perjalanan & Transit',
                    'title'            => $history->status,
                    'location'         => $history->lokasi ?: 'Hub Logistik Batam',
                    'desc'             => $history->keterangan ?: 'Status pengiriman kargo tercatat dalam sistem terintegrasi.',
                    'pic'              => $history->petugas ?: $history->updated_by ?: 'Operasional Logistik DTS',
                    'is_current'       => $idx === 0,
                    'leg'              => null,
                    'has_pickup_photo' => false,
                    'has_pod_photo'    => false,
                ];
            }

            if (count($checkpoints) <= 1) {
                $vesselName = $dbShipment->nama_kapal ?: 'KM DTS Trans Express';
                $pol = $dbShipment->port_of_loading ?: ($dbShipment->kota_asal ?: 'Pelabuhan Batu Ampar Batam');
                $pod = $dbShipment->port_of_discharge ?: ($dbShipment->kota_tujuan ?: 'Pelabuhan Tujuan');
                $createdAt = $dbShipment->created_at ?: now();

                $physicalMilestones = [
                    1 => [
                        'title'        => 'Booking Kargo Diterima & Terdaftar',
                        'location'     => $pol,
                        'macro_status' => 'Booking Diterima',
                        'desc'         => 'Surat muatan nomor ' . $dbShipment->no_resi . ' diterbitkan. Kargo terdaftar resmi dalam manifes operasional DTS.',
                        'pic'          => 'Customer Service DTS',
                        'hours'        => 0,
                    ],
                    2 => [
                        'title'        => 'Penjemputan / Kargo Tiba di Gudang Shipper',
                        'location'     => $dbShipment->pengirim_kota ? 'Gudang Shipper (' . $dbShipment->pengirim_kota . ')' : 'Hub Asal Batam',
                        'macro_status' => 'Pick Up / Penjemputan',
                        'desc'         => 'Armada pick-up telah menerima muatan kargo dari shipper (' . $dbShipment->pengirim_nama . ').',
                        'pic'          => 'Tim First-Mile DTS Logistics',
                        'hours'        => 2,
                    ],
                    3 => [
                        'title'        => 'Pemeriksaan Gudang & Konsolidasi Kontainer',
                        'location'     => 'Warehouse Transit Batu Ampar Batam',
                        'macro_status' => 'Dalam Perjalanan & Transit',
                        'desc'         => 'Fisik kargo ditimbang (' . number_format($dbShipment->total_berat, 2) . ' Kg / ' . ($dbShipment->total_pcs ?: 1) . ' Koli), stuffing peti kemas, dan pemasangan e-seal kontainer selesai.',
                        'pic'          => 'Supervisor Gudang & Terminal',
                        'hours'        => 5,
                    ],
                    4 => [
                        'title'        => 'Clearance Dokumen Kepabeanan Batam FTZ',
                        'location'     => 'Kantor Pelayanan Bea dan Cukai Tipe B Batam',
                        'macro_status' => 'Dalam Perjalanan & Transit',
                        'desc'         => 'Pemberitahuan Pabean Kawasan Bebas (PPFTZ-03) terverifikasi modul CEISA 4.0. Status Jalur Hijau (NPE) telah terbit.',
                        'pic'          => 'PPJK DTS Batam FTZ',
                        'hours'        => 8,
                    ],
                    5 => [
                        'title'        => 'Pemuatan ke Kapal di Pelabuhan Asal',
                        'location'     => $pol,
                        'macro_status' => 'Dalam Perjalanan & Transit',
                        'desc'         => 'Kontainer selesai dimuat (loading/lashing) ke atas armada kapal ' . $vesselName . ($dbShipment->no_voyage ? ' (Voyage ' . $dbShipment->no_voyage . ')' : '') . '. Kapal bersiap tolak.',
                        'pic'          => 'Operasional Pelabuhan & Stevedoring',
                        'hours'        => 12,
                    ],
                    6 => [
                        'title'        => 'Kapal Dalam Pelayaran Laut Menuju Pelabuhan Tujuan',
                        'location'     => 'Perairan Selat Karimun / Koridor Laut Kepri',
                        'macro_status' => 'Dalam Perjalanan & Transit',
                        'desc'         => 'Armada kapal ' . $vesselName . ' sedang berlayar dalam koridor laut aman mengarah ke ' . $pod . '. Posisi kapal terpantau GPS AIS.',
                        'pic'          => 'Nahkoda & Operasional Maritim DTS',
                        'hours'        => 18,
                    ],
                    7 => [
                        'title'        => 'Kapal Bersandar di Pelabuhan Tujuan',
                        'location'     => $pod,
                        'macro_status' => 'Proses Pengantaran Akhir',
                        'desc'         => 'Kapal telah sandar di dermaga ' . $pod . '. Peti kemas diturunkan (discharged) ke lapangan penumpukan terminal.',
                        'pic'          => 'Terminal Operator ' . $pod,
                        'hours'        => 28,
                    ],
                    8 => [
                        'title'        => 'Muatan Telah Sampai & Selesai Diterima (POD)',
                        'location'     => $dbShipment->penerima_kota ?: $dbShipment->kota_tujuan,
                        'macro_status' => 'Selesai (POD)',
                        'desc'         => 'Kargo telah diserahterimakan langsung ke alamat penerima (' . $dbShipment->penerima_nama . '). Dokumen bukti serah terima (POD) sah dan ditandatangani.',
                        'pic'          => 'Kurir Last-Mile DTS Logistics',
                        'hours'        => 36,
                    ],
                ];

                $effectiveMilestone = max(1, min(8, match($currentMacro) {
                    5 => 8,
                    4 => 7,
                    3 => 5,
                    2 => 2,
                    default => 1,
                }));

                $builtCheckpoints = [];
                for ($st = $effectiveMilestone; $st >= 1; $st--) {
                    if (!isset($physicalMilestones[$st])) {
                        continue;
                    }
                    $m = $physicalMilestones[$st];
                    $checkpointTime = $createdAt->copy()->addHours($m['hours']);
                    if ($checkpointTime->isFuture()) {
                        $checkpointTime = now()->subMinutes(($effectiveMilestone - $st) * 45 + 5);
                    }

                    $builtCheckpoints[] = [
                        'id'               => $st,
                        'time'             => $checkpointTime->format('d M Y, H:i') . ' WIB',
                        'date_short'       => $checkpointTime->format('d M Y'),
                        'time_short'       => $checkpointTime->format('H:i') . ' WIB',
                        'macro_status'     => $m['macro_status'],
                        'title'            => $m['title'],
                        'location'         => $m['location'],
                        'desc'             => $m['desc'],
                        'pic'              => $m['pic'],
                        'is_current'       => $st === $effectiveMilestone,
                        'leg'              => null,
                        'has_pickup_photo' => false,
                        'has_pod_photo'    => false,
                    ];
                }

                if (!empty($builtCheckpoints)) {
                    $checkpoints = $builtCheckpoints;
                }
            }
        }

        $pkgTotal = $forPublic
            ? ($dbShipment->items->sum('qty_pkg') ?: $dbShipment->total_pcs) . ' PKG'
            : ($dbShipment->items->sum('qty') ?: $dbShipment->total_pcs) . ' Qty';

        $podPhotoUrl = ($dbShipment->pod_photo ?: $dbShipment->pod_foto)
            ? asset('storage/' . ($dbShipment->pod_photo ?: $dbShipment->pod_foto))
            : null;
        $pickupPhotoUrl = $dbShipment->pickup_photo
            ? asset('storage/' . $dbShipment->pickup_photo)
            : null;

        $fleetInterp = $this->computeActiveFleetInterpolation($dbShipment, $legsPayload, $currentMacro);

        return [
            'raw'                  => $dbShipment,
            'id'                   => $dbShipment->id,
            'cached_route_geojson' => $dbShipment->cached_route_geojson,
            'resi'                 => $dbShipment->no_resi,
            'no_bl'                => $dbShipment->no_bl ?: 'BL-DTS/' . date('Y/m/') . str_replace('DTS-', '', $dbShipment->no_resi),
            'no_container'         => $dbShipment->no_kontainer ?: '-',
            'ukuran_kontainer'     => $dbShipment->ukuran_kontainer,
            'jumlah_kontainer'     => $dbShipment->jumlah_kontainer,
            'container_spec'       => ($dbShipment->jumlah_kontainer ? $dbShipment->jumlah_kontainer . 'x ' : '') . ($dbShipment->ukuran_kontainer ?: ''),
            'no_po'                => $dbShipment->no_po_pelanggan ?: '-',
            'no_invoice'           => $dbShipment->no_invoice_pelanggan ?: '-',
            'sender'               => $dbShipment->pengirim_nama,
            'sender_address'       => $dbShipment->pengirim_alamat . ', ' . $dbShipment->pengirim_kota,
            'sender_pic'           => $dbShipment->pengirim_pic ?: '-',
            'sender_npwp'          => $dbShipment->pengirim_npwp ?: '-',
            'receiver'             => $dbShipment->penerima_nama,
            'receiver_address'     => $dbShipment->penerima_alamat . ', ' . $dbShipment->penerima_kota,
            'receiver_pic'         => $dbShipment->penerima_pic ?: '-',
            'receiver_npwp'        => $dbShipment->penerima_npwp ?: '-',
            'origin'               => $dbShipment->port_of_loading ?: $dbShipment->kota_asal,
            'destination'          => $dbShipment->port_of_discharge ?: $dbShipment->kota_tujuan,
            'origin_city'          => $dbShipment->kota_asal,
            'destination_city'     => $dbShipment->kota_tujuan,
            'origin_lat'           => $dbShipment->origin_lat !== null ? (float) $dbShipment->origin_lat : null,
            'origin_lng'           => $dbShipment->origin_lng !== null ? (float) $dbShipment->origin_lng : null,
            'dest_lat'             => $dbShipment->dest_lat !== null ? (float) $dbShipment->dest_lat : null,
            'dest_lng'             => $dbShipment->dest_lng !== null ? (float) $dbShipment->dest_lng : null,
            'service_mode'         => $dbShipment->moda_layanan,
            'fleet_name'           => ($dbShipment->nama_kapal ?: 'Armada Logistik DTS') . ($dbShipment->no_voyage ? ' (' . $dbShipment->no_voyage . ')' : ''),
            'weight'               => number_format($dbShipment->total_berat, 2) . ($forPublic ? ' Kg (Gross Weight)' : ' Kg'),
            'volume'               => number_format($dbShipment->total_volume, 3) . ' CBM',
            'pkg_total'            => $pkgTotal,
            'booking_date'         => $dbShipment->tanggal_rencana ? Carbon::parse($dbShipment->tanggal_rencana)->format('d M Y') : $dbShipment->created_at->format('d M Y'),
            'estimated_arrival'    => $dbShipment->eta ? Carbon::parse($dbShipment->eta)->format('d M Y') : 'Estimasi Sesuai Jadwal',
            'etd'                  => $dbShipment->etd ? Carbon::parse($dbShipment->etd)->format('d M Y') : null,
            'eta'                  => $dbShipment->eta ? Carbon::parse($dbShipment->eta)->format('d M Y') : null,
            'current_stage_number' => $currentMacro,
            'macro_stage_number'   => $currentMacro,
            'macro_stages'         => $macroStages,
            'legs'                 => $legsPayload,
            'active_fleet_lat'     => $fleetInterp['active_fleet_lat'],
            'active_fleet_lng'     => $fleetInterp['active_fleet_lng'],
            'segment_progress_percent' => $fleetInterp['segment_progress_percent'],
            'active_segment_duration_hours' => $fleetInterp['active_segment_duration_hours'],
            'current_status'       => $dbShipment->status . ' - ' . (!empty($checkpoints[0]['title']) ? $checkpoints[0]['title'] : 'Dalam penanganan operasional.'),
            'status'               => $dbShipment->status,
            'status_badge'         => $dbShipment->current_step_label ?: $dbShipment->status,
            'created_at_raw'       => $dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null,
            'etd_raw'              => $dbShipment->etd ? Carbon::parse($dbShipment->etd)->toIso8601String() : ($dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null),
            'eta_raw'              => $dbShipment->eta ? Carbon::parse($dbShipment->eta)->toIso8601String() : null,
            'badge_color'          => $currentMacro === 5 ? 'emerald' : ($currentMacro >= 3 ? 'blue' : 'amber'),
            'fasilitas_ftz'        => (bool) $dbShipment->fasilitas_ftz,
            'customs_doc'          => $dbShipment->fasilitas_ftz ? 'PPFTZ-03 Fasilitas FTZ (Kode 070)' : ($dbShipment->status_bea_cukai ?? 'Dokumen Pabean'),
            'customs_status'       => $dbShipment->status_bea_cukai ?? 'Pemeriksaan Selesai',
            'stages'               => $macroStages, // untuk kompatibilitas tampilan lama
            'checkpoints'          => $checkpoints,
            'pickup_photo'         => $pickupPhotoUrl,
            'pickup_at'            => $dbShipment->pickup_at ? $dbShipment->pickup_at->format('d M Y, H:i') : null,
            'pod_photo'            => $podPhotoUrl,
            'pod_foto'             => $dbShipment->pod_foto,
            'pod_penerima'         => $dbShipment->pod_penerima,
            'pod_tanggal'          => $dbShipment->pod_at ? $dbShipment->pod_at->format('d M Y, H:i') : ($dbShipment->pod_tanggal ? Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') : null),
            'pod'                  => [
                'recipient_name'   => $dbShipment->pod_penerima ?: ($currentMacro === 5 ? 'Petugas Penerima Konsinyee' : 'Dalam Perjalanan'),
                'received_time'    => $currentMacro === 5
                    ? ($dbShipment->pod_at ? $dbShipment->pod_at->format('d M Y, H:i') . ' WIB' : ($dbShipment->pod_tanggal ? Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') . ' WIB' : 'Telah Diterima'))
                    : 'Estimasi: ' . ($dbShipment->eta ? Carbon::parse($dbShipment->eta)->format('d M Y') : 'Sesuai Jadwal'),
                'status'           => $currentMacro === 5 ? 'Selesai Serah Terima (POD Sah)' : 'Dalam Proses Distribusi',
                'photo'            => $podPhotoUrl,
            ],
            'items'                => $dbShipment->items,
        ];
    }

    /**
     * Ringkas nama lokasi panjang agar rapi di dropdown, stepper, dan checkpoint.
     */
    public function formatShortLocation(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '-';
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $raw))));
        if (count($parts) <= 2) {
            return implode(', ', $parts);
        }

        foreach ($parts as $p) {
            if (preg_match('/^(Pelabuhan|Bandara|Terminal|Port|Airport)/i', $p)) {
                $city = end($parts);
                return $p !== $city ? "{$p}, {$city}" : $p;
            }
        }

        $filtered = array_values(array_filter($parts, fn ($p) => !preg_match('/^(Jalan|Jl\.|Gg\.|Komplek|Ruko|Blok)/i', $p)));
        $sliced = array_slice($filtered ?: $parts, -2);

        return implode(', ', $sliced);
    }

    /**
     * Hitung jarak Haversine antar dua koordinat dalam kilometer.
     */
    private function calculateHaversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return max(1.0, $earthRadius * $c);
    }

    /**
     * Hitung koordinat interpolasi armada aktif berbasis estimasi waktu ETD-ETA dan kontrol Admin.
     *
     * @param  array<int, array<string, mixed>>  $legsPayload
     * @return array<string, mixed>
     */
    private function computeActiveFleetInterpolation(Shipment $dbShipment, array $legsPayload, int $currentMacro): array
    {
        $legCount = max(1, count($legsPayload));
        $totalHours = 24.0 * $legCount;
        if ($dbShipment->etd && $dbShipment->eta) {
            $diffHours = Carbon::parse($dbShipment->etd)->diffInMinutes(Carbon::parse($dbShipment->eta), false) / 60.0;
            if ($diffHours > 0) {
                $totalHours = $diffHours;
            }
        }

        // Hitung bobot jarak * moda per segmen
        $weights = [];
        $totalWeight = 0.0;
        foreach ($legsPayload as $idx => $leg) {
            $oLat = (float) ($leg['origin'][0] ?? 1.1611);
            $oLng = (float) ($leg['origin'][1] ?? 104.0044);
            $dLat = (float) ($leg['destination'][0] ?? -6.1025);
            $dLng = (float) ($leg['destination'][1] ?? 106.8833);
            $dist = $this->calculateHaversineKm($oLat, $oLng, $dLat, $dLng);
            $moda = strtolower((string) ($leg['moda'] ?? 'darat'));
            $modaWeight = match ($moda) {
                'laut'  => 1.4,
                'udara' => 0.35,
                default => 1.0,
            };
            $w = $dist * $modaWeight;
            $weights[$idx] = $w;
            $totalWeight += $w;
        }

        $activeIdx = null;
        $lastCompletedIdx = null;
        foreach ($legsPayload as $idx => $leg) {
            if (($leg['status'] ?? '') === 'in_transit' && $activeIdx === null) {
                $activeIdx = $idx;
            }
            if (($leg['status'] ?? '') === 'completed') {
                $lastCompletedIdx = $idx;
            }
        }

        $firstLeg = $legsPayload[0] ?? null;
        $lastLeg = $legsPayload[$legCount - 1] ?? null;
        $fallbackLat = (float) ($firstLeg['origin'][0] ?? 1.1611);
        $fallbackLng = (float) ($firstLeg['origin'][1] ?? 104.0044);

        if ($currentMacro <= 2) {
            return [
                'active_fleet_lat'              => $fallbackLat + 0.002,
                'active_fleet_lng'              => $fallbackLng + 0.002,
                'segment_progress_percent'      => 0,
                'active_segment_duration_hours' => round($totalHours / $legCount, 1),
            ];
        }

        if ($currentMacro >= 5) {
            return [
                'active_fleet_lat'              => (float) ($lastLeg['destination'][0] ?? -6.1025),
                'active_fleet_lng'              => (float) ($lastLeg['destination'][1] ?? 106.8833),
                'segment_progress_percent'      => 100,
                'active_segment_duration_hours' => round($totalHours / $legCount, 1),
            ];
        }

        if ($activeIdx !== null) {
            $leg = $legsPayload[$activeIdx];
            $segHours = $totalWeight > 0 ? ($totalHours * ($weights[$activeIdx] / $totalWeight)) : ($totalHours / $legCount);
            $segHours = max(1.0, $segHours);

            $stepStartedAt = null;
            if (!empty($leg['id'])) {
                $stepStartedAt = $dbShipment->checkpoints()
                    ->where('shipment_leg_id', $leg['id'])
                    ->latest('happened_at')
                    ->value('happened_at');
            }
            $startedAt = $stepStartedAt ? Carbon::parse($stepStartedAt) : ($dbShipment->updated_at ?? Carbon::now());
            $elapsedHours = max(0.0, $startedAt->diffInMinutes(Carbon::now(), false) / 60.0);
            $rawProgress = $elapsedHours / $segHours;
            $progress = min(0.95, max(0.05, $rawProgress));

            $oLat = (float) ($leg['origin'][0] ?? $fallbackLat);
            $oLng = (float) ($leg['origin'][1] ?? $fallbackLng);
            $dLat = (float) ($leg['destination'][0] ?? $fallbackLat);
            $dLng = (float) ($leg['destination'][1] ?? $fallbackLng);

            return [
                'active_fleet_lat'              => $oLat + ($dLat - $oLat) * $progress,
                'active_fleet_lng'              => $oLng + ($dLng - $oLng) * $progress,
                'segment_progress_percent'      => (int) round($progress * 100),
                'active_segment_duration_hours' => round($segHours, 1),
            ];
        }

        if ($lastCompletedIdx !== null) {
            $leg = $legsPayload[$lastCompletedIdx];
            $segHours = $totalWeight > 0 ? ($totalHours * ($weights[$lastCompletedIdx] / $totalWeight)) : ($totalHours / $legCount);

            return [
                'active_fleet_lat'              => (float) ($leg['destination'][0] ?? $fallbackLat) + 0.002,
                'active_fleet_lng'              => (float) ($leg['destination'][1] ?? $fallbackLng) + 0.002,
                'segment_progress_percent'      => 100,
                'active_segment_duration_hours' => round($segHours, 1),
            ];
        }

        return [
            'active_fleet_lat'              => $fallbackLat + 0.002,
            'active_fleet_lng'              => $fallbackLng + 0.002,
            'segment_progress_percent'      => 0,
            'active_segment_duration_hours' => round($totalHours / $legCount, 1),
        ];
    }
}
