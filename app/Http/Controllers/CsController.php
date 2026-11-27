<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Payment;
use App\Models\ShipmentHistory;
use App\Models\User;
use App\Models\ChangeRequest;

class CsController extends Controller
{
    /**
     * Menu 1: Dashboard Utama CS
     */
    public function index()
    {
        // 4 Kartu Statistik Dinamis dari Database
        $stats = [
            'total_shipments' => Shipment::count(),
            'in_progress' => Shipment::whereIn('status', ['Diproses', 'Dalam Perjalanan'])->count(),
            'delivered' => Shipment::where('status', 'Terkirim')->count(),
            'new_booking' => Shipment::where('status', 'Booking')->count(),
        ];

        // 10 Pengiriman Terbaru dari Database
        $recentShipments = Shipment::with(['items', 'payment'])
            ->latest()
            ->take(10)
            ->get();

        return view('cs.index', compact('stats', 'recentShipments'));
    }

    /**
     * Menu 2: Input Booking Baru (Form)
     */
    public function createBooking()
    {
        $nextResi = Shipment::generateNoResi();
        return view('cs.create-booking', compact('nextResi'));
    }

    /**
     * Menu 2: Proses Simpan Booking Baru (DB Transaction)
     */
    public function storeBooking(Request $request)
    {
        $request->validate([
            'pengirim_nama'     => 'required|string|max:255',
            'pengirim_telepon'  => 'required|string|max:50',
            'pengirim_alamat'   => 'required|string',
            'penerima_nama'     => 'required|string|max:255',
            'penerima_telepon'  => 'required|string|max:50',
            'penerima_alamat'   => 'required|string',
            'moda_layanan'      => 'required|string',
            'kota_asal'         => 'required|string',
            'kota_tujuan'       => 'required|string',
            'tanggal_rencana'   => 'nullable|date',          // opsional, default hari ini
            'total_tarif'       => 'nullable|numeric|min:0', // opsional, default 0
            'dpp'               => 'nullable|numeric|min:0',
            'jenis_pajak'       => 'nullable|string|max:50',
            'harga_bm'          => 'nullable|numeric|min:0',
            'harga_pph'         => 'nullable|numeric|min:0',
            'harga_ppn'         => 'nullable|numeric|min:0',
            'persen_bm'         => 'nullable|numeric|min:0',
            'persen_ppn'        => 'nullable|numeric|min:0',
            'persen_pph'        => 'nullable|numeric|min:0',
            'total_bm'          => 'nullable|numeric|min:0',
            'total_pph'         => 'nullable|numeric|min:0',
            'total_ppn'         => 'nullable|numeric|min:0',
            'nilai_pajak_bm'    => 'nullable|numeric|min:0',
            'nilai_pajak_pph'   => 'nullable|numeric|min:0',
            'nilai_pajak_ppn'   => 'nullable|numeric|min:0',
            'tarif_freight'     => 'nullable|numeric|min:0',
            'jasa_dokumen'      => 'nullable|numeric|min:0',
            'items'             => 'required|array|min:1',
            'items.*.deskripsi' => 'required|string|max:255',
            'items.*.qty'       => 'nullable|integer|min:1',
            'items.*.qty_unit'  => 'nullable|integer|min:0',
            'items.*.qty_pkg'   => 'nullable|integer|min:0',
            'items.*.berat'     => 'nullable|numeric|min:0',
            'is_vendor'         => 'nullable|boolean',
            'vendor_nama'       => 'required_if:is_vendor,1|nullable|string|max:255',
            'vendor_telepon'    => 'nullable|string|max:50',
            'vendor_alamat'     => 'nullable|string',
            'vendor_npwp'       => 'nullable|string|max:50',
            'vendor_pic'        => 'nullable|string|max:100',
            'vendor_provinsi'   => 'nullable|string|max:100',
            'vendor_kota'       => 'nullable|string|max:100',
            'vendor_kecamatan'  => 'nullable|string|max:100',
            'vendor_kelurahan'  => 'nullable|string|max:100',
            'vendor_kodepos'    => 'nullable|string|max:20',
            'no_kontainer'      => 'nullable|string',
            'ukuran_kontainer'  => 'nullable|string|max:100',
            'jumlah_kontainer'  => 'nullable|integer|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Hitung total akumulasi item kargo
            $totalPcs = 0;
            $totalBerat = 0;
            $totalVolume = 0;

            foreach ($request->items as $it) {
                $qtyUnit = intval($it['qty_unit'] ?? ($it['qty'] ?? 1));
                $qtyPkg = intval($it['qty_pkg'] ?? ($it['qty'] ?? 1));
                $p = floatval($it['panjang'] ?? 0);
                $l = floatval($it['lebar'] ?? 0);
                $t = floatval($it['tinggi'] ?? 0);
                $berat = floatval($it['berat'] ?? 0);

                // Perhitungan CBM otomatis berdasarkan Qty Kemasan/PKG
                $cbm = ($p * $l * $t / 1000000) * $qtyPkg;

                $totalPcs += $qtyPkg; // Total kemasan PKG
                $totalBerat += $berat;
                $totalVolume += $cbm;
            }

            // Generate No Resi Unik
            $noResi = Shipment::generateNoResi();

            // Hitung DPP & PPN Otomatis
            $fasilitasFtz = $request->boolean('fasilitas_ftz');
            $dpp = floatval($request->dpp ?? $request->total_tarif ?? 0);
            $ppn = $fasilitasFtz ? 0.00 : floatval($request->ppn ?? ($dpp * 0.11));
            $totalTarif = floatval($request->total_tarif ?? ($dpp + $ppn));

            // Dapatkan User ID
            $userId = Auth::id() ?? session('auth_user.id');
            if (!$userId) {
                $defaultUser = User::firstOrCreate(
                    ['username' => 'cs_sarah'],
                    ['name' => 'Sarah Amanda', 'email' => 'cs@dtslogistics.co.id', 'password' => Hash::make('password123'), 'role' => 'cs', 'is_active' => true]
                );
                $userId = $defaultUser->id;
            }

            // 1. Simpan Data Shipment Lengkap B2B & FTZ
            $shipment = Shipment::create([
                'no_resi' => $noResi,
                'pengirim_nama' => $request->pengirim_nama,
                'pengirim_telepon' => $request->pengirim_telepon,
                'pengirim_npwp' => $request->pengirim_npwp,
                'pengirim_pic' => $request->pengirim_pic,
                'pengirim_alamat' => $request->pengirim_alamat,
                'pengirim_provinsi' => $request->pengirim_provinsi,
                'pengirim_kota' => $request->pengirim_kota,
                'pengirim_kecamatan' => $request->pengirim_kecamatan,
                'pengirim_kelurahan' => $request->pengirim_kelurahan,
                'pengirim_kodepos' => $request->pengirim_kodepos,

                'penerima_nama' => $request->penerima_nama,
                'penerima_telepon' => $request->penerima_telepon,
                'penerima_npwp' => $request->penerima_npwp,
                'penerima_pic' => $request->penerima_pic,
                'penerima_alamat' => $request->penerima_alamat,
                'penerima_provinsi' => $request->penerima_provinsi,
                'penerima_kota' => $request->penerima_kota,
                'penerima_kecamatan' => $request->penerima_kecamatan,
                'penerima_kelurahan' => $request->penerima_kelurahan,
                'penerima_kodepos' => $request->penerima_kodepos,

                'is_vendor' => $request->boolean('is_vendor'),
                'vendor_nama' => $request->vendor_nama,
                'vendor_npwp' => $request->vendor_npwp,
                'vendor_pic' => $request->vendor_pic,
                'vendor_telepon' => $request->vendor_telepon,
                'vendor_alamat' => $request->vendor_alamat,
                'vendor_provinsi' => $request->vendor_provinsi,
                'vendor_kota' => $request->vendor_kota,
                'vendor_kecamatan' => $request->vendor_kecamatan,
                'vendor_kelurahan' => $request->vendor_kelurahan,
                'vendor_kodepos' => $request->vendor_kodepos,

                'no_po_pelanggan' => $request->no_po_pelanggan,
                'no_invoice_pelanggan' => $request->no_invoice_pelanggan,

                'moda_layanan' => $request->moda_layanan,
                'kota_asal' => $request->kota_asal,
                'kota_tujuan' => $request->kota_tujuan,
                'port_of_loading' => $request->port_of_loading ?? $request->kota_asal,
                'port_of_discharge' => $request->port_of_discharge ?? $request->kota_tujuan,
                'nama_kapal' => $request->nama_kapal,
                'no_voyage' => $request->no_voyage,
                'no_bl' => $request->no_bl,
                'freight_terms' => $request->freight_terms ?? 'Freight Prepaid',
                'etd' => $request->etd,
                'eta' => $request->eta,
                'no_kontainer'     => $request->no_kontainer ? $this->normalizeContainerNos($request->no_kontainer) : null,
                'ukuran_kontainer' => ($request->boolean('with_container') || $request->no_kontainer) ? $request->ukuran_kontainer : null,
                'jumlah_kontainer' => ($request->boolean('with_container') || $request->no_kontainer) ? intval($request->jumlah_kontainer ?? 1) : 0,

                'koli'             => $totalPcs,
                'total_pcs'        => $totalPcs,
                'total_berat' => $totalBerat,
                'total_volume' => $totalVolume,

                'fasilitas_ftz' => $fasilitasFtz,
                'no_faktur_pajak' => $request->no_faktur_pajak,
                'dpp' => $dpp,
                'ppn' => $ppn,
                'total_tarif' => $totalTarif,
                'tarif_freight' => floatval($request->tarif_freight ?? 0),
                'jasa_dokumen' => floatval($request->jasa_dokumen ?? 0),
                'harga_bm' => floatval($request->harga_bm ?? 0),
                'persen_bm' => floatval($request->persen_bm ?? 0),
                'total_bm' => floatval($request->total_bm ?? 0),
                'harga_pph' => floatval($request->harga_pph ?? 0),
                'persen_pph' => floatval($request->persen_pph ?? 0),
                'total_pph' => floatval($request->total_pph ?? 0),
                'harga_ppn' => floatval($request->harga_ppn ?? 0),
                'persen_ppn' => floatval($request->persen_ppn ?? 0),
                'total_ppn' => floatval($request->total_ppn ?? 0),
                'tanggal_jatuh_tempo' => $request->tanggal_jatuh_tempo,

                'tanggal_rencana' => $request->tanggal_rencana ?? now()->format('Y-m-d'),
                'status' => 'Booking',
                'status_bea_cukai' => $fasilitasFtz ? 'PPFTZ-03 (Fasilitas FTZ)' : 'Pending',
                'created_by' => $userId,
            ]);

            // 2. Simpan Item Barang dengan HS Code, PKG & Shipping Marks
            foreach ($request->items as $it) {
                $qtyUnit = intval($it['qty_unit'] ?? ($it['qty'] ?? 1));
                $qtyPkg = intval($it['qty_pkg'] ?? ($it['qty'] ?? 1));
                $p = floatval($it['panjang'] ?? 0);
                $l = floatval($it['lebar'] ?? 0);
                $t = floatval($it['tinggi'] ?? 0);
                $berat = floatval($it['berat'] ?? 0);
                $cbm = ($p * $l * $t / 1000000) * $qtyPkg;

                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'deskripsi' => $it['deskripsi'],
                    'hs_code' => $it['hs_code'] ?? null,
                    'qty_unit' => $qtyUnit,
                    'qty_pkg' => $qtyPkg,
                    'qty' => $qtyPkg,
                    'jenis_kemasan' => $it['jenis_kemasan'] ?? 'PKG',
                    'panjang' => $p,
                    'lebar' => $l,
                    'tinggi' => $t,
                    'berat' => $berat,
                    'volume_cbm' => $cbm,
                    'shipping_marks' => $it['shipping_marks'] ?? null,
                ]);
            }

            // 3. Simpan Tagihan Pembayaran Awal (Unpaid)
            Payment::create([
                'shipment_id' => $shipment->id,
                'no_invoice' => 'INV-' . str_replace('DTS-', '', $shipment->no_resi),
                'jumlah' => $totalTarif,
                'status_pembayaran' => 'Unpaid',
            ]);

            // 4. Catat Log Riwayat Pertama
            ShipmentHistory::create([
                'shipment_id' => $shipment->id,
                'status' => 'Booking Kargo Diterima',
                'lokasi' => $shipment->port_of_loading ?? $request->kota_asal,
                'keterangan' => 'Order pendaftaran kargo B2B resmi berhasil dibuat oleh Customer Service.',
                'updated_by' => session('auth_user.name', 'Sarah Amanda'),
            ]);

            DB::commit();

            return redirect()->route('dashboard.cs.shipments')
                ->with('success', "Booking baru berhasil disimpan! No. Resi resmi: {$shipment->no_resi}. Menyiapkan dokumen...");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan booking: ' . $e->getMessage());
        }
    }

    /**
     * Menu 3: Lacak Resi Internal CS (Peta Rute GPS Leaflet.js & Pipeline 8 Tahap Lengkap)
     */
    public function tracking(Request $request)
    {
        $search = trim($request->input('resi') ?: $request->input('q') ?: '');
        $cleaned = preg_replace('/[^a-zA-Z0-9]/', '', $search);

        $dbShipment = null;

        if ($search) {
            // Pencarian cerdas: nomor resi lengkap, resi tanpa prefix DTS-, nomor B/L, PO pelanggan, atau nomor kontainer
            $dbShipment = Shipment::with(['items', 'payment', 'history' => fn($q) => $q->orderBy('created_at', 'desc')])
                ->where('no_resi', $search)
                ->orWhere('no_resi', 'DTS-' . $search)
                ->orWhere('no_resi', 'like', '%' . $search . '%')
                ->orWhere('no_bl', 'like', '%' . $search . '%')
                ->orWhere('no_po_pelanggan', 'like', '%' . $search . '%')
                ->orWhere('no_kontainer', 'like', '%' . $search . '%')
                ->first();

            // Fallback: pencarian tanpa tanda hubung / spasi
            if (!$dbShipment && !empty($cleaned)) {
                $dbShipment = Shipment::with(['items', 'payment', 'history' => fn($q) => $q->orderBy('created_at', 'desc')])
                    ->whereRaw("REPLACE(REPLACE(no_resi, '-', ''), ' ', '') LIKE ?", ['%' . $cleaned . '%'])
                    ->first();
            }
        }

        // Jika tidak mencari atau tidak ditemukan, ambil pengiriman terbaru sebagai preview
        if (!$dbShipment && empty($search)) {
            $dbShipment = Shipment::with(['items', 'payment', 'history' => fn($q) => $q->orderBy('created_at', 'desc')])->latest()->first();
        }

        // Ambil daftar resi sampel aktif dari database
        $sampleResiList = Shipment::latest()->take(4)->pluck('no_resi')->toArray();
        if (empty($sampleResiList)) {
            $sampleResiList = ['DTS-01112026001', 'DTS-01112026002', 'DTS-01112026003'];
        }

        $shipment = null;
        if ($dbShipment) {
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

            $checkpoints = [];
            foreach ($dbShipment->history as $idx => $h) {
                $checkpoints[] = [
                    'time' => $h->created_at->format('d M Y, H:i') . ' WIB',
                    'location' => $h->lokasi ?: 'Hub Logistik Batam',
                    'title' => $h->status,
                    'desc' => $h->keterangan ?: 'Status pengiriman kargo tercatat dalam sistem terintegrasi.',
                    'pic' => $h->petugas ?: $h->updated_by ?: 'Operasional Logistik DTS',
                    'is_current' => $idx === 0,
                ];
            }

            if (empty($checkpoints)) {
                $checkpoints[] = [
                    'time' => $dbShipment->created_at->format('d M Y, H:i') . ' WIB',
                    'location' => $dbShipment->port_of_loading ?: 'Warehouse Batu Ampar Batam',
                    'title' => 'Booking Kargo Diterima',
                    'desc' => 'Surat muatan resmi dan manifes kargo telah diterbitkan.',
                    'pic' => 'Customer Service DTS',
                    'is_current' => true,
                ];
            }

            $shipment = [
                'raw' => $dbShipment,
                'resi' => $dbShipment->no_resi,
                'no_bl' => $dbShipment->no_bl ?: 'BL-DTS/' . date('Y/m/') . str_replace('DTS-', '', $dbShipment->no_resi),
                'no_container' => $dbShipment->no_kontainer ?: '-',
                'ukuran_kontainer' => $dbShipment->ukuran_kontainer,
                'jumlah_kontainer' => $dbShipment->jumlah_kontainer,
                'container_spec' => ($dbShipment->jumlah_kontainer ? $dbShipment->jumlah_kontainer . 'x ' : '') . ($dbShipment->ukuran_kontainer ?: ''),
                'no_po' => $dbShipment->no_po_pelanggan ?: '-',
                'no_invoice' => $dbShipment->no_invoice_pelanggan ?: '-',
                'sender' => $dbShipment->pengirim_nama,
                'sender_address' => $dbShipment->pengirim_alamat . ', ' . $dbShipment->pengirim_kota,
                'sender_pic' => $dbShipment->pengirim_pic ?: '-',
                'sender_npwp' => $dbShipment->pengirim_npwp ?: '-',
                'receiver' => $dbShipment->penerima_nama,
                'receiver_address' => $dbShipment->penerima_alamat . ', ' . $dbShipment->penerima_kota,
                'receiver_pic' => $dbShipment->penerima_pic ?: '-',
                'receiver_npwp' => $dbShipment->penerima_npwp ?: '-',
                'origin' => $dbShipment->port_of_loading ?: $dbShipment->kota_asal,
                'destination' => $dbShipment->port_of_discharge ?: $dbShipment->kota_tujuan,
                'origin_city' => $dbShipment->kota_asal,
                'destination_city' => $dbShipment->kota_tujuan,
                'service_mode' => $dbShipment->moda_layanan,
                'fleet_name' => ($dbShipment->nama_kapal ?: 'Armada Logistik DTS') . ($dbShipment->no_voyage ? ' (' . $dbShipment->no_voyage . ')' : ''),
                'weight' => number_format($dbShipment->total_berat, 2) . ' Kg',
                'volume' => number_format($dbShipment->total_volume, 3) . ' CBM',
                'pkg_total' => ($dbShipment->items->sum('qty') ?: $dbShipment->total_pcs) . ' Qty',
                'booking_date' => $dbShipment->tanggal_rencana ? \Carbon\Carbon::parse($dbShipment->tanggal_rencana)->format('d M Y') : $dbShipment->created_at->format('d M Y'),
                'estimated_arrival' => $dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->format('d M Y') : 'Estimasi Sesuai Jadwal',
                'etd' => $dbShipment->etd ? \Carbon\Carbon::parse($dbShipment->etd)->format('d M Y') : null,
                'eta' => $dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->format('d M Y') : null,
                'current_stage_number' => $currentStage,
                'current_status' => $dbShipment->status . ' - ' . (optional($dbShipment->history->first())->keterangan ?: 'Dalam penanganan operasional.'),
                'status' => $dbShipment->status,
                'status_badge' => $dbShipment->status,
                'created_at_raw' => $dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null,
                'etd_raw' => $dbShipment->etd ? \Carbon\Carbon::parse($dbShipment->etd)->toIso8601String() : ($dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null),
                'eta_raw' => $dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->toIso8601String() : null,
                'badge_color' => $currentStage === 8 ? 'emerald' : ($currentStage >= 5 ? 'indigo' : 'amber'),
                'fasilitas_ftz' => (bool)$dbShipment->fasilitas_ftz,
                'customs_doc' => $dbShipment->fasilitas_ftz ? 'PPFTZ-03 Fasilitas FTZ (Kode 070)' : ($dbShipment->status_bea_cukai ?? 'Dokumen Pabean'),
                'customs_status' => $dbShipment->status_bea_cukai ?? 'Pemeriksaan Selesai',
                'stages' => $stages,
                'checkpoints' => $checkpoints,
                'pod_foto' => $dbShipment->pod_foto,
                'pod_penerima' => $dbShipment->pod_penerima,
                'pod_tanggal' => $dbShipment->pod_tanggal ? \Carbon\Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') : null,
                'pod' => [
                    'recipient_name' => $dbShipment->pod_penerima ?: ($currentStage === 8 ? 'Petugas Penerima Konsinyee' : 'Dalam Perjalanan'),
                    'received_time' => $currentStage === 8 ? ($dbShipment->pod_tanggal ? \Carbon\Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') . ' WIB' : 'Telah Diterima Resmi') : 'Estimasi: ' . ($dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->format('d M Y') : 'Sesuai Jadwal'),
                    'status' => $currentStage === 8 ? 'Selesai Serah Terima (POD Sah)' : 'Dalam Proses Distribusi',
                    'photo' => $dbShipment->pod_foto,
                ],
                'items' => $dbShipment->items,
            ];
        }

        return view('cs.tracking', [
            'shipment' => $shipment,
            'search' => $search,
            'sampleResiList' => $sampleResiList,
            'trackingNumber' => $search,
        ]);
    }

    /**
     * Menu 4: Data Pengiriman (Tabel Lengkap + Filter + Pagination)
     */
    public function shipments(Request $request)
    {
        $query = Shipment::with(['items', 'payment'])->latest();

        // Filter Pencarian
        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                  ->orWhere('pengirim_nama', 'like', "%{$search}%")
                  ->orWhere('penerima_nama', 'like', "%{$search}%")
                  ->orWhere('kota_tujuan', 'like', "%{$search}%")
                  ->orWhere('no_kontainer', 'like', "%{$search}%");
            });
        }

        // Filter Status
        if ($status = $request->input('status')) {
            if ($status !== 'All') {
                $query->where('status', $status);
            }
        }

        $shipments = $query->paginate(10)->withQueryString();

        return view('cs.shipments', compact('shipments'));
    }

    /**
     * Edit Pengiriman (Terkunci untuk CS - Wajib melalui Pengajuan Perubahan)
     */
    public function editShipment($id)
    {
        abort(403, 'Akses Ditolak. Data pengiriman telah terkunci permanen bagi Customer Service. Silakan gunakan tombol Ajukan Perubahan untuk diteruskan ke Admin & Manager.');
    }

    /**
     * Update Pengiriman (Terkunci untuk CS)
     */
    public function updateShipment(Request $request, $id)
    {
        abort(403, 'Akses Ditolak. Customer Service tidak memiliki otoritas mengubah data pengiriman secara langsung. Silakan gunakan alur Pengajuan Perubahan.');
    }

    /**
     * Hapus Pengiriman (Terkunci untuk CS)
     */
    public function destroyShipment($id)
    {
        abort(403, 'Akses Ditolak. Customer Service tidak diizinkan menghapus data pengiriman secara langsung. Silakan ajukan permohonan pembatalan/hapus kargo.');
    }

    /**
     * Update Nominal Invoice (Terkunci untuk CS)
     */
    public function updatePrice(Request $request, $id)
    {
        abort(403, 'Akses Ditolak. Perubahan nominal tarif tagihan wajib diajukan melalui persetujuan berjenjang Admin & Manager.');
    }

    /**
     * Menu 5: Ajukan Perubahan Data / Pembatalan oleh CS
     */
    public function storeChangeRequest(Request $request, $id)
    {
        $shipment = Shipment::findOrFail($id);

        $request->validate([
            'cs_request_type' => 'required|in:update,delete',
            'cs_message' => 'required|string|max:2000',
        ]);

        $userId = Auth::id() ?? session('auth_user.id');
        if (!$userId) {
            $defaultUser = User::where('role', 'cs')->first() ?: User::firstOrCreate(
                ['email' => 'cs@dtslogistics.co.id'],
                ['username' => 'cs_sarah', 'name' => 'Sarah Amanda', 'password' => Hash::make('password123'), 'role' => 'cs', 'is_active' => true]
            );
            $userId = $defaultUser->id;
        }

        $changeRequest = ChangeRequest::create([
            'shipment_id' => $shipment->id,
            'requested_by_cs' => $userId,
            'cs_request_type' => $request->cs_request_type,
            'cs_message' => $request->cs_message,
            'status' => 'pending_admin',
        ]);

        // Catat riwayat log checkpoint pengiriman
        ShipmentHistory::create([
            'shipment_id' => $shipment->id,
            'status' => 'Pengajuan ' . ($request->cs_request_type === 'delete' ? 'Pembatalan Booking' : 'Perubahan Data'),
            'lokasi' => 'CS Office Batam',
            'keterangan' => 'Tiket #' . $changeRequest->id . ': ' . $request->cs_message,
            'updated_by' => session('auth_user.name', 'Customer Service'),
        ]);

        return redirect()->back()->with('success', 'Pengajuan perubahan untuk Resi ' . $shipment->no_resi . ' berhasil dikirim ke Admin Operasional untuk diverifikasi!');
    }

    /**
     * Menu 5: Daftar & Status Pengajuan Saya (CS)
     */
    public function changeRequests(Request $request)
    {
        $changeRequests = ChangeRequest::with(['shipment', 'requester', 'reviewer', 'approver'])
            ->latest()
            ->paginate(10);

        return view('cs.change-requests', compact('changeRequests'));
    }

    /**
     * Cetak Resi / Surat Jalan
     */
    public function printResi($id)
    {
        $shipment = Shipment::with(['items', 'creator'])->findOrFail($id);
        return view('print.resi', compact('shipment'));
    }

    /**
     * Cetak Invoice Resmi
     */
    public function printInvoice($id)
    {
        $shipment = Shipment::with(['items', 'payment'])->findOrFail($id);
        return view('print.invoice', compact('shipment'));
    }

    /**
     * Cetak Lembar Perhitungan Pungutan Kepabeanan & Pajak Pabean (BM, PPH, PPN)
     */
    public function printCustoms($id)
    {
        $shipment = Shipment::with(['items', 'payment'])->findOrFail($id);
        return view('print.customs', compact('shipment'));
    }

    /**
     * Menu 5: Ganti Password Form
     */
    public function passwordForm()
    {
        return view('cs.password');
    }

    /**
     * Menu 5: Proses Ganti Password
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        $user = Auth::user();

        // Fallback jika login via demo session
        if (!$user) {
            $username = session('auth_user.username', 'cs_sarah');
            $user = User::where('username', $username)->first();
        }

        if (!$user) {
            return redirect()->back()->with('error', 'Sesi pengguna tidak valid. Silakan login kembali.');
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->with('error', 'Kata sandi saat ini tidak cocok.');
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return redirect()->back()->with('success', 'Kata sandi akun Anda berhasil diperbarui!');
    }

    /**
     * Normalisasi daftar nomor kontainer:
     * - Pisahkan berdasarkan koma, spasi ganda, atau baris baru
     * - Uppercase, hapus spasi berlebih
     * - Gabung kembali dengan ", "
     */
    private function normalizeContainerNos(string $raw): string
    {
        // Split by comma, newline, or multiple spaces
        $parts = preg_split('/[\r\n,;]+/', $raw);
        $cleaned = [];
        foreach ($parts as $p) {
            $p = strtoupper(trim($p));
            if ($p !== '') {
                $cleaned[] = $p;
            }
        }
        return implode(', ', $cleaned);
    }
}
