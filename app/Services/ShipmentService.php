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

            $normalizedItems[] = [
                'deskripsi'      => $it['deskripsi'],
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

                'invoice_bill_to'      => $data['invoice_bill_to'] ?? ($data['is_vendor'] ? 'vendor' : 'pengirim'),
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

                'no_po_pelanggan'      => $data['no_po_pelanggan'] ?? null,
                'nomor_penawaran'      => $data['nomor_penawaran'] ?? null,
                'no_invoice_pelanggan' => $data['no_invoice_pelanggan'] ?? null,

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

            Payment::create([
                'shipment_id'       => $shipment->id,
                'no_invoice'        => 'INV-' . str_replace('DTS-', '', $shipment->no_resi),
                'jumlah'            => $pricing['total_tarif'],
                'status_pembayaran' => 'Unpaid',
            ]);

            ShipmentHistory::create([
                'shipment_id' => $shipment->id,
                'status'      => 'Booking Kargo Diterima',
                'lokasi'      => $shipment->port_of_loading ?? $data['kota_asal'],
                'keterangan'  => 'Order pendaftaran kargo B2B resmi berhasil dibuat oleh Customer Service.',
                'updated_by'  => $actorName ?: session('auth_user.name', 'Sarah Amanda'),
            ]);

            // Jika dibuat dari pengajuan order pelanggan, kaitkan shipment_id & perbarui status
            if (!empty($data['customer_order_id'])) {
                \App\Models\CustomerOrder::where('id', $data['customer_order_id'])->update([
                    'shipment_id' => $shipment->id,
                    'status'      => 'booking_dibuat',
                ]);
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

        if (!empty($data['status_bea_cukai'])) {
            $shipment->status_bea_cukai = $data['status_bea_cukai'];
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
        $withRelations = ['items', 'payment', 'trackingHistory'];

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
        return [
            'need_pickup' => Shipment::whereIn('status', [
                'Booking', 'Pick Up', 'Penjemputan', 'Booking Diterima',
            ])->count(),
            'customs_process' => Shipment::where(function ($q) {
                $q->whereIn('status', ['Customs Clearance', 'Pemeriksaan Bea Cukai'])
                    ->orWhereIn('status_bea_cukai', [
                        'Pending', 'In Inspection', 'Pemeriksaan Fisik',
                        'Draft Pengajuan PPFTZ-03', 'Verifikasi Dokumen PPFTZ-03',
                        'Jalur Merah (Pemeriksaan Fisik)',
                    ]);
            })->count(),
            'in_transit' => Shipment::whereIn('status', [
                'On Process', 'In Transit', 'Berthing', 'Delivery',
                'Dalam Perjalanan', 'Sandar Pelabuhan', 'Pengantaran',
            ])->count(),
            'unpaid_count' => Payment::where('status_pembayaran', 'Unpaid')->count(),
            'unpaid_sum'   => Payment::where('status_pembayaran', 'Unpaid')->sum('jumlah'),
        ];
    }

    /**
     * Ringkasan analitik eksekutif untuk Dashboard Manager.
     *
     * @return array<string, mixed>
     */
    public function getExecutiveOverview(): array
    {
        $now = Carbon::now();
        $totalShipments = Shipment::count();
        $thisMonth = Shipment::whereMonth('created_at', $now->month)->whereYear('created_at', $now->year)->count();
        $lastMonth = Shipment::whereMonth('created_at', $now->copy()->subMonth()->month)
            ->whereYear('created_at', $now->copy()->subMonth()->year)
            ->count();

        $growthRate = $lastMonth > 0
            ? round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1)
            : ($thisMonth > 0 ? 100 : 0);

        $deliveredCount = Shipment::whereIn('status', ['Delivered', 'Selesai Diterima', 'Tiba di Tujuan'])->count();
        $stats = [
            'total_shipments'      => $totalShipments,
            'this_month_shipments' => $thisMonth,
            'growth_rate'          => $growthRate,
            'success_rate'         => $totalShipments > 0 ? round(($deliveredCount / $totalShipments) * 100, 1) : 100,
            'total_revenue_paid'   => Payment::where('status_pembayaran', 'Paid')->sum('jumlah'),
            'total_revenue_unpaid' => Payment::where('status_pembayaran', 'Unpaid')->sum('jumlah'),
            'available_fleets'     => Fleet::where('status_armada', 'Tersedia')->count(),
            'total_fleets'         => Fleet::count(),
        ];

        $monthlyLabels = [];
        $monthlyCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $now->copy()->subMonths($i);
            $monthlyLabels[] = $monthDate->translatedFormat('M Y');
            $monthlyCounts[] = Shipment::whereMonth('created_at', $monthDate->month)
                ->whereYear('created_at', $monthDate->year)
                ->count();
        }

        $statusDistribution = [
            'Booking / Pick Up'   => Shipment::whereIn('status', ['Booking', 'Booking Diterima', 'Pick Up', 'Penjemputan'])->count(),
            'Proses & Bea Cukai'  => Shipment::whereIn('status', ['On Process', 'Konsolidasi', 'Customs Clearance', 'Pemeriksaan Bea Cukai'])->count(),
            'Transit & Pelayaran' => Shipment::whereIn('status', ['In Transit', 'Dalam Perjalanan', 'Berthing', 'Sandar Pelabuhan'])->count(),
            'Last-Mile Delivery'  => Shipment::whereIn('status', ['Delivery', 'Pengantaran'])->count(),
            'Selesai (Delivered)' => $deliveredCount,
        ];

        $recentShipments = Shipment::with(['payment', 'items'])->orderBy('id', 'desc')->take(10)->get();

        return compact('stats', 'monthlyLabels', 'monthlyCounts', 'statusDistribution', 'recentShipments');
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
            $modaVolume[] = Shipment::where('moda_layanan', $moda)->count();
            $modaRevenue[] = Shipment::where('moda_layanan', $moda)->sum('total_tarif');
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

        return compact('modaLabels', 'modaVolume', 'modaRevenue', 'topRoutes', 'totalBC', 'bcCleared', 'bcRejected', 'bcPending');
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
            'items', 'payment', 'creator', 'history',
            'changeRequests.requester', 'changeRequests.reviewer', 'changeRequests.approver',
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
            'payment', 'history', 'trackingHistory', 'items', 'documents', 'creator',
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
     * Format objek Shipment menjadi array tampilan pelacakan lengkap.
     *
     * @return array<string, mixed>
     */
    private function formatTrackingPayload(Shipment $dbShipment, bool $forPublic): array
    {
        $stageMap = [
            'Booking' => 1, 'Booking Diterima' => 1,
            'Pick Up' => 2, 'Penjemputan' => 2,
            'On Process' => 3, 'Konsolidasi' => 3,
            'Customs Clearance' => 4, 'Pemeriksaan Bea Cukai' => 4,
            'In Transit' => 5, 'Dalam Perjalanan' => 5,
            'Berthing' => 6, 'Sandar Pelabuhan' => 6,
            'Delivery' => 7, 'Pengantaran' => 7,
            'Delivered' => 8, 'Selesai Diterima' => 8, 'Tiba di Tujuan' => 8, 'Terkirim' => 8,
        ];
        $currentStage = $stageMap[$dbShipment->status] ?? 3;

        $stages = [
            ['step' => 1, 'name' => 'Booking Diterima', 'desc' => 'Order terkonfirmasi', 'done' => $currentStage >= 1, 'current' => $currentStage === 1],
            ['step' => 2, 'name' => 'Pick Up Kargo', 'desc' => 'Gudang shipper Batam', 'done' => $currentStage >= 2, 'current' => $currentStage === 2],
            ['step' => 3, 'name' => 'Warehouse Batam', 'desc' => 'Timbang & stuffing', 'done' => $currentStage >= 3, 'current' => $currentStage === 3],
            ['step' => 4, 'name' => 'PPFTZ-03 Cleared', 'desc' => 'Bea Cukai Batam', 'done' => $currentStage >= 4, 'current' => $currentStage === 4],
            ['step' => 5, 'name' => 'Pemuatan Armada', 'desc' => $dbShipment->port_of_loading ?: 'Hub Pelabuhan Asal', 'done' => $currentStage >= 5, 'current' => $currentStage === 5],
            ['step' => 6, 'name' => 'Sandar Pelabuhan', 'desc' => $dbShipment->port_of_discharge ?: 'Pelabuhan Tujuan', 'done' => $currentStage >= 6, 'current' => $currentStage === 6],
            ['step' => 7, 'name' => 'Langsir Delivery', 'desc' => 'Armada last-mile', 'done' => $currentStage >= 7, 'current' => $currentStage === 7],
            ['step' => 8, 'name' => 'Selesai (POD)', 'desc' => 'Diterima konsinyee', 'done' => $currentStage >= 8, 'current' => $currentStage === 8],
        ];

        $operationalHistories = $dbShipment->trackingHistory
            ->reject(fn (ShipmentHistory $h) => $h->isInternalAuditEntry())
            ->values();

        $checkpoints = [];
        foreach ($operationalHistories as $idx => $history) {
            $checkpoints[] = [
                'time'       => $history->created_at->format('d M Y, H:i') . ' WIB',
                'location'   => $history->lokasi ?: 'Hub Logistik Batam',
                'title'      => $history->status,
                'desc'       => $history->keterangan ?: 'Status pengiriman kargo tercatat dalam sistem terintegrasi.',
                'pic'        => $history->petugas ?: $history->updated_by ?: 'Operasional Logistik DTS',
                'is_current' => $idx === 0,
            ];
        }

        // Jika riwayat fisik masih minim (misal baru booking), bangun milestone fisik kapal & barang sesuai tahapan saat ini
        if (count($checkpoints) <= 1) {
            $vesselName = $dbShipment->nama_kapal ?: 'KM DTS Trans Express';
            $pol = $dbShipment->port_of_loading ?: ($dbShipment->kota_asal ?: 'Pelabuhan Batu Ampar Batam');
            $pod = $dbShipment->port_of_discharge ?: ($dbShipment->kota_tujuan ?: 'Pelabuhan Tujuan');
            $createdAt = $dbShipment->created_at ?: now();

            // Rangkaian tahapan perjalanan fisik kargo & armada kapal
            $physicalMilestones = [
                1 => [
                    'title'    => 'Booking Kargo Diterima & Terdaftar',
                    'location' => $pol,
                    'desc'     => 'Surat muatan nomor ' . $dbShipment->no_resi . ' diterbitkan. Kargo terdaftar resmi dalam manifes operasional DTS.',
                    'pic'      => 'Customer Service DTS',
                    'hours'    => 0,
                ],
                2 => [
                    'title'    => 'Penjemputan / Kargo Tiba di Gudang Shipper',
                    'location' => $dbShipment->pengirim_kota ? 'Gudang Shipper (' . $dbShipment->pengirim_kota . ')' : 'Hub Asal Batam',
                    'desc'     => 'Armada pick-up telah menerima muatan kargo dari shipper (' . $dbShipment->pengirim_nama . ').',
                    'pic'      => 'Tim First-Mile DTS Logistics',
                    'hours'    => 2,
                ],
                3 => [
                    'title'    => 'Pemeriksaan Gudang & Konsolidasi Kontainer',
                    'location' => 'Warehouse Transit Batu Ampar Batam',
                    'desc'     => 'Fisik kargo ditimbang (' . number_format($dbShipment->total_berat, 2) . ' Kg / ' . ($dbShipment->total_pcs ?: 1) . ' Koli), stuffing peti kemas, dan pemasangan e-seal kontainer selesai.',
                    'pic'      => 'Supervisor Gudang & Terminal',
                    'hours'    => 5,
                ],
                4 => [
                    'title'    => 'Clearance Dokumen Kepabeanan Batam FTZ',
                    'location' => 'Kantor Pelayanan Bea dan Cukai Tipe B Batam',
                    'desc'     => 'Pemberitahuan Pabean Kawasan Bebas (PPFTZ-03) terverifikasi modul CEISA 4.0. Status Jalur Hijau (NPE) telah terbit.',
                    'pic'      => 'PPJK DTS Batam FTZ',
                    'hours'    => 8,
                ],
                5 => [
                    'title'    => 'Pemuatan ke Kapal di Pelabuhan Asal',
                    'location' => $pol,
                    'desc'     => 'Kontainer selesai dimuat (loading/lashing) ke atas armada kapal ' . $vesselName . ($dbShipment->no_voyage ? ' (Voyage ' . $dbShipment->no_voyage . ')' : '') . '. Kapal bersiap tolak.',
                    'pic'      => 'Operasional Pelabuhan & Stevedoring',
                    'hours'    => 12,
                ],
                6 => [
                    'title'    => 'Kapal Dalam Pelayaran Laut Menuju Pelabuhan Tujuan',
                    'location' => 'Perairan Selat Karimun / Koridor Laut Kepri',
                    'desc'     => 'Armada kapal ' . $vesselName . ' sedang berlayar dalam koridor laut aman mengarah ke ' . $pod . '. Posisi kapal terpantau GPS AIS.',
                    'pic'      => 'Nahkoda & Operasional Maritim DTS',
                    'hours'    => 18,
                ],
                7 => [
                    'title'    => 'Kapal Bersandar di Pelabuhan Tujuan',
                    'location' => $pod,
                    'desc'     => 'Kapal telah sandar di dermaga ' . $pod . '. Peti kemas diturunkan (discharged) ke lapangan penumpukan terminal.',
                    'pic'      => 'Terminal Operator ' . $pod,
                    'hours'    => 28,
                ],
                8 => [
                    'title'    => 'Muatan Telah Sampai & Selesai Diterima (POD)',
                    'location' => $dbShipment->penerima_kota ?: $dbShipment->kota_tujuan,
                    'desc'     => 'Kargo telah diserahterimakan langsung ke alamat penerima (' . $dbShipment->penerima_nama . '). Dokumen bukti serah terima (POD) sah dan ditandatangani.',
                    'pic'      => 'Kurir Last-Mile DTS Logistics',
                    'hours'    => 36,
                ],
            ];

            // Tentukan sampai milestone mana kapal/barang sudah bergerak berdasarkan status kargo
            $effectiveStage = max(1, min(8, $currentStage));
            $builtCheckpoints = [];

            for ($st = $effectiveStage; $st >= 1; $st--) {
                if (!isset($physicalMilestones[$st])) {
                    continue;
                }
                $m = $physicalMilestones[$st];
                $checkpointTime = $createdAt->copy()->addHours($m['hours']);
                if ($checkpointTime->isFuture()) {
                    $checkpointTime = now()->subMinutes(($effectiveStage - $st) * 45 + 5);
                }

                $builtCheckpoints[] = [
                    'time'       => $checkpointTime->format('d M Y, H:i') . ' WIB',
                    'location'   => $m['location'],
                    'title'      => $m['title'],
                    'desc'       => $m['desc'],
                    'pic'        => $m['pic'],
                    'is_current' => $st === $effectiveStage,
                ];
            }

            if (!empty($builtCheckpoints)) {
                $checkpoints = $builtCheckpoints;
            }
        }

        $pkgTotal = $forPublic
            ? ($dbShipment->items->sum('qty_pkg') ?: $dbShipment->total_pcs) . ' PKG'
            : ($dbShipment->items->sum('qty') ?: $dbShipment->total_pcs) . ' Qty';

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
            'current_stage_number' => $currentStage,
            'current_status'       => $dbShipment->status . ' - ' . (optional($operationalHistories->first())->keterangan ?: 'Dalam penanganan operasional.'),
            'status'               => $dbShipment->status,
            'status_badge'         => $dbShipment->status,
            'created_at_raw'       => $dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null,
            'etd_raw'              => $dbShipment->etd ? Carbon::parse($dbShipment->etd)->toIso8601String() : ($dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null),
            'eta_raw'              => $dbShipment->eta ? Carbon::parse($dbShipment->eta)->toIso8601String() : null,
            'badge_color'          => $currentStage === 8 ? 'emerald' : ($currentStage >= 5 ? 'indigo' : 'amber'),
            'fasilitas_ftz'        => (bool) $dbShipment->fasilitas_ftz,
            'customs_doc'          => $dbShipment->fasilitas_ftz ? 'PPFTZ-03 Fasilitas FTZ (Kode 070)' : ($dbShipment->status_bea_cukai ?? 'Dokumen Pabean'),
            'customs_status'       => $dbShipment->status_bea_cukai ?? 'Pemeriksaan Selesai',
            'stages'               => $stages,
            'checkpoints'          => $checkpoints,
            'pod_foto'             => $dbShipment->pod_foto,
            'pod_penerima'         => $dbShipment->pod_penerima,
            'pod_tanggal'          => $dbShipment->pod_tanggal ? Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') : null,
            'pod'                  => [
                'recipient_name' => $dbShipment->pod_penerima ?: ($currentStage === 8 ? 'Petugas Penerima Konsinyee' : 'Dalam Perjalanan'),
                'received_time'  => $currentStage === 8
                    ? ($dbShipment->pod_tanggal ? Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') . ' WIB' : 'Telah Diterima Resmi')
                    : 'Estimasi: ' . ($dbShipment->eta ? Carbon::parse($dbShipment->eta)->format('d M Y') : 'Sesuai Jadwal'),
                'status'         => $currentStage === 8 ? 'Selesai Serah Terima (POD Sah)' : 'Dalam Proses Distribusi',
                'photo'          => $dbShipment->pod_foto,
            ],
            'items'                => $dbShipment->items,
        ];
    }
}
