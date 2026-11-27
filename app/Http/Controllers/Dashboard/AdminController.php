<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Payment;
use App\Models\ShipmentHistory;
use App\Models\Fleet;
use App\Models\ShipmentDocument;
use App\Models\User;
use App\Models\ChangeRequest;
use Carbon\Carbon;

class AdminController extends Controller
{
    /**
     * Menu 1: Dashboard Admin Operasional & Bea Cukai
     */
    public function index()
    {
        // 4 Dynamic Operational KPI Cards
        $needPickupCount = Shipment::whereIn('status', [
            'Booking', 'Pick Up', 'Penjemputan', 'Booking Diterima'
        ])->count();

        $customsCount = Shipment::where(function ($q) {
            $q->whereIn('status', ['Customs Clearance', 'Pemeriksaan Bea Cukai'])
              ->orWhereIn('status_bea_cukai', [
                  'Pending', 'In Inspection', 'Pemeriksaan Fisik',
                  'Draft Pengajuan PPFTZ-03', 'Verifikasi Dokumen PPFTZ-03',
                  'Jalur Merah (Pemeriksaan Fisik)'
              ]);
        })->count();

        $inTransitCount = Shipment::whereIn('status', [
            'On Process', 'In Transit', 'Berthing', 'Delivery',
            'Dalam Perjalanan', 'Sandar Pelabuhan', 'Pengantaran'
        ])->count();

        $unpaidCount = Payment::where('status_pembayaran', 'Unpaid')->count();
        $unpaidSum = Payment::where('status_pembayaran', 'Unpaid')->sum('jumlah');

        $stats = [
            'need_pickup' => $needPickupCount,
            'customs_process' => $customsCount,
            'in_transit' => $inTransitCount,
            'unpaid_count' => $unpaidCount,
            'unpaid_sum' => $unpaidSum,
        ];

        // 10 Pengiriman Aktif Terbaru untuk Tabel Monitoring
        $recentShipments = Shipment::with(['payment', 'history', 'items'])
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        return view('admin.dashboard.index', compact('stats', 'recentShipments'));
    }

    /**
     * Menu 2: Semua Pengiriman & Update Status Operasional
     */
    public function shipments(Request $request)
    {
        $query = Shipment::with(['payment', 'history', 'items', 'documents']);

        // Filter Pencarian
        if ($request->filled('search')) {
            $search = trim($request->search);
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

        // Filter Status Operasional
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter Status Bea Cukai
        if ($request->filled('status_bea_cukai')) {
            $query->where('status_bea_cukai', $request->status_bea_cukai);
        }

        // Filter Moda
        if ($request->filled('moda')) {
            $query->where('moda_layanan', $request->moda);
        }

        $shipments = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $fleets = Fleet::where('status_armada', 'Tersedia')->get();

        return view('admin.shipments.index', compact('shipments', 'fleets'));
    }

    /**
     * Update Status Operasional & Bea Cukai + Upload POD
     */
    public function updateStatus(Request $request, $id)
    {
        $shipment = Shipment::findOrFail($id);

        $request->validate([
            'status' => 'required|string',
            'status_bea_cukai' => 'nullable|string',
            'lokasi' => 'required|string',
            'keterangan' => 'nullable|string',
            'pod_penerima' => 'nullable|string',
            'pod_foto' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $shipment->status = $request->status;

        if ($request->filled('status_bea_cukai')) {
            $shipment->status_bea_cukai = $request->status_bea_cukai;
        }

        // Jika status Delivered dan ada data POD
        if ($request->status === 'Delivered' || $request->status === 'Selesai Diterima') {
            if ($request->filled('pod_penerima')) {
                $shipment->pod_penerima = $request->pod_penerima;
            }

            if ($request->hasFile('pod_foto')) {
                // Simpan foto POD ke disk public/pod
                $file = $request->file('pod_foto');
                $filename = 'POD_' . $shipment->no_resi . '_' . time() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('pod', $filename, 'public');
                $shipment->pod_foto = $path;
            }
        }

        $shipment->save();

        // Buat catatan di ShipmentHistory
        $keteranganHistory = $request->keterangan;
        if (empty($keteranganHistory)) {
            $keteranganHistory = "Status diperbarui menjadi '{$request->status}'" .
                ($request->filled('status_bea_cukai') ? " [Bea Cukai: {$request->status_bea_cukai}]" : "");
        }

        ShipmentHistory::create([
            'shipment_id' => $shipment->id,
            'status' => $request->status,
            'lokasi' => $request->lokasi,
            'keterangan' => $keteranganHistory,
            'updated_by' => Auth::check() ? Auth::user()->name : 'Admin Operasional DTS',
            'created_at' => Carbon::now(),
        ]);

        return redirect()->back()->with('success', "Status pengiriman resi {$shipment->no_resi} berhasil diperbarui menjadi '{$request->status}'!");
    }

    /**
     * Rollback Status Pengiriman ke Checkpoint Sebelumnya
     */
    public function rollbackStatus($id)
    {
        $shipment = Shipment::with('history')->findOrFail($id);
        $histories = $shipment->history()->orderBy('id', 'desc')->get();

        if ($histories->count() > 1) {
            // Hapus checkpoint terakhir
            $latest = $histories->first();
            $latest->delete();

            // Ambil checkpoint sebelumnya sebagai status aktif saat ini
            $previous = $histories->skip(1)->first();
            $shipment->status = $previous->status;
            $shipment->save();

            return redirect()->back()->with('success', "Status pengiriman resi {$shipment->no_resi} berhasil di-rollback ke tahap '{$previous->status}' ({$previous->lokasi})!");
        }

        return redirect()->back()->with('warning', "Pengiriman resi {$shipment->no_resi} sudah berada pada status awal (Booking) dan tidak dapat di-rollback lagi.");
    }

    /**
     * Menu 3: Manajemen Armada
     */
    public function fleet(Request $request)
    {
        $query = Fleet::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('plat_nomor', 'like', "%{$search}%")
                  ->orWhere('jenis_armada', 'like', "%{$search}%")
                  ->orWhere('nama_kapal_maskapai', 'like', "%{$search}%")
                  ->orWhere('rute', 'like', "%{$search}%");
            });
        }

        if ($request->filled('jenis_layanan')) {
            $query->where('jenis_layanan', $request->jenis_layanan);
        }

        if ($request->filled('status_armada')) {
            $query->where('status_armada', $request->status_armada);
        }

        $fleets = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $stats = [
            'total' => Fleet::count(),
            'tersedia' => Fleet::where('status_armada', 'Tersedia')->count(),
            'bertugas' => Fleet::where('status_armada', 'Bertugas')->count(),
            'maintenance' => Fleet::where('status_armada', 'Maintenance')->count(),
        ];

        return view('admin.fleet.index', compact('fleets', 'stats'));
    }

    /**
     * Simpan Armada Baru
     */
    public function storeFleet(Request $request)
    {
        $request->validate([
            'jenis_layanan' => 'required|in:Darat,Laut,Udara',
            'jenis_armada' => 'required|string|max:100',
            'plat_nomor' => 'nullable|string|max:50',
            'nama_kapal_maskapai' => 'nullable|string|max:150',
            'rute' => 'required|string|max:150',
            'kapasitas' => 'required|string|max:100',
            'status_armada' => 'required|in:Tersedia,Bertugas,Maintenance',
        ]);

        Fleet::create([
            'jenis_layanan' => $request->jenis_layanan,
            'jenis_armada' => $request->jenis_armada,
            'plat_nomor' => $request->plat_nomor,
            'nama_kapal_maskapai' => $request->nama_kapal_maskapai,
            'rute' => $request->rute,
            'kapasitas' => $request->kapasitas,
            'status_armada' => $request->status_armada,
        ]);

        return redirect()->back()->with('success', 'Armada baru berhasil ditambahkan ke sistem operasional!');
    }

    /**
     * Update Status Armada
     */
    public function updateFleetStatus(Request $request, $id)
    {
        $fleet = Fleet::findOrFail($id);

        $request->validate([
            'status_armada' => 'required|in:Tersedia,Bertugas,Maintenance',
        ]);

        $fleet->status_armada = $request->status_armada;
        $fleet->save();

        return redirect()->back()->with('success', "Status armada {$fleet->jenis_armada} (" . ($fleet->plat_nomor ?? $fleet->nama_kapal_maskapai) . ") berhasil diubah menjadi '{$fleet->status_armada}'!");
    }

    /**
     * Hapus Armada
     */
    public function destroyFleet($id)
    {
        $fleet = Fleet::findOrFail($id);
        $name = $fleet->jenis_armada . ' (' . ($fleet->plat_nomor ?? $fleet->nama_kapal_maskapai) . ')';
        $fleet->delete();

        return redirect()->back()->with('success', "Armada {$name} berhasil dihapus dari sistem!");
    }

    /**
     * Menu 4: Dokumen & B/L (Bill of Lading / PPFTZ-03)
     */
    public function documents(Request $request)
    {
        $query = ShipmentDocument::with('shipment');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_dokumen', 'like', "%{$search}%")
                  ->orWhere('jenis_dokumen', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%")
                  ->orWhereHas('shipment', function ($sq) use ($search) {
                      $sq->where('no_resi', 'like', "%{$search}%")
                         ->orWhere('pengirim_nama', 'like', "%{$search}%")
                         ->orWhere('penerima_nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('jenis_dokumen')) {
            $query->where('jenis_dokumen', $request->jenis_dokumen);
        }

        $documents = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        // Ambil daftar resi aktif untuk dropdown upload modal
        $activeShipments = Shipment::select('id', 'no_resi', 'pengirim_nama', 'penerima_nama', 'kota_tujuan')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.documents.index', compact('documents', 'activeShipments'));
    }

    /**
     * Simpan Dokumen Baru dengan File Upload
     */
    public function storeDocument(Request $request)
    {
        $request->validate([
            'shipment_id' => 'required|exists:shipments,id',
            'jenis_dokumen' => 'required|string',
            'nomor_dokumen' => 'required|string|max:100',
            'keterangan' => 'nullable|string',
            'file_dokumen' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file_dokumen')) {
            $file = $request->file('file_dokumen');
            $cleanDocType = preg_replace('/[^A-Za-z0-9]/', '_', $request->jenis_dokumen);
            $filename = 'DOC_' . $cleanDocType . '_' . time() . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('documents', $filename, 'public');
        }

        ShipmentDocument::create([
            'shipment_id' => $request->shipment_id,
            'jenis_dokumen' => $request->jenis_dokumen,
            'nomor_dokumen' => $request->nomor_dokumen,
            'nama_file' => $filePath,
            'keterangan' => $request->keterangan,
            'uploaded_by' => Auth::check() ? Auth::user()->name : 'Admin Operasional',
        ]);

        return redirect()->back()->with('success', "Dokumen {$request->jenis_dokumen} [{$request->nomor_dokumen}] berhasil disimpan!");
    }

    /**
     * Hapus Dokumen
     */
    public function destroyDocument($id)
    {
        $doc = ShipmentDocument::findOrFail($id);

        if ($doc->nama_file && Storage::disk('public')->exists($doc->nama_file)) {
            Storage::disk('public')->delete($doc->nama_file);
        }

        $docName = $doc->jenis_dokumen . ' [' . $doc->nomor_dokumen . ']';
        $doc->delete();

        return redirect()->back()->with('success', "Dokumen {$docName} berhasil dihapus!");
    }

    /**
     * Menu 5: Keuangan & Invoice
     */
    public function finance(Request $request)
    {
        // 3 Kartu Ringkasan Keuangan
        $paidSum = Payment::where('status_pembayaran', 'Paid')->sum('jumlah');
        $paidCount = Payment::where('status_pembayaran', 'Paid')->count();

        $unpaidSum = Payment::where('status_pembayaran', 'Unpaid')->sum('jumlah');
        $unpaidCount = Payment::where('status_pembayaran', 'Unpaid')->count();

        $totalSum = Payment::sum('jumlah');
        $totalCount = Payment::count();

        $financeStats = [
            'paid_sum' => $paidSum,
            'paid_count' => $paidCount,
            'unpaid_sum' => $unpaidSum,
            'unpaid_count' => $unpaidCount,
            'total_sum' => $totalSum,
            'total_count' => $totalCount,
        ];

        // Query Invoice & Pembayaran
        $query = Payment::with('shipment');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('no_invoice', 'like', "%{$search}%")
                  ->orWhereHas('shipment', function ($sq) use ($search) {
                      $sq->where('no_resi', 'like', "%{$search}%")
                         ->orWhere('pengirim_nama', 'like', "%{$search}%")
                         ->orWhere('penerima_nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status_pembayaran')) {
            $query->where('status_pembayaran', $request->status_pembayaran);
        }

        $payments = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('admin.finance.index', compact('payments', 'financeStats'));
    }

    /**
     * Toggle / Update Status Pembayaran (Paid / Unpaid)
     */
    public function updatePaymentStatus(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);

        $newStatus = $request->input('status_pembayaran');
        if (!$newStatus) {
            // Toggle otomatis jika tidak ditentukan
            $newStatus = ($payment->status_pembayaran === 'Paid') ? 'Unpaid' : 'Paid';
        }

        $payment->status_pembayaran = $newStatus;

        if ($newStatus === 'Paid') {
            $payment->tanggal_pembayaran = Carbon::now();
            if (empty($payment->metode_pembayaran)) {
                $payment->metode_pembayaran = $request->input('metode_pembayaran', 'Transfer Bank BCA');
            }
        } else {
            $payment->tanggal_pembayaran = null;
        }

        $payment->save();

        return redirect()->back()->with('success', "Status invoice {$payment->no_invoice} berhasil diubah menjadi '{$newStatus}'!");
    }

    /**
     * Menu 6: Ganti Password Form
     */
    public function password()
    {
        return view('admin.password.index');
    }

    /**
     * Proses Update Password
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = Auth::user();

        if (!$user) {
            return redirect()->back()->with('error', 'Sesi login tidak valid. Silakan login kembali.');
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->withErrors(['current_password' => 'Password saat ini salah.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->back()->with('success', 'Password Anda berhasil diperbarui!');
    }

    /**
     * Menu 6: Pengajuan Perubahan CS (Verifikasi Admin)
     */
    public function changeRequests(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = ChangeRequest::with(['shipment.items', 'shipment.payment', 'requester', 'reviewer', 'approver']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        // Urutkan pending_admin di atas
        $changeRequests = $query->orderByRaw("CASE WHEN status = 'pending_admin' THEN 1 WHEN status = 'pending_manager' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $pendingAdminCount = ChangeRequest::where('status', 'pending_admin')->count();
        $pendingManagerCount = ChangeRequest::where('status', 'pending_manager')->count();
        $approvedCount = ChangeRequest::where('status', 'approved')->count();
        $rejectedCount = ChangeRequest::where('status', 'rejected')->count();

        return view('admin.change-requests.index', compact(
            'changeRequests', 'pendingAdminCount', 'pendingManagerCount', 'approvedCount', 'rejectedCount', 'status'
        ));
    }

    /**
     * Tindak Lanjut Admin: Draft Usulan Perubahan & Eskalasi ke Manager
     */
    public function escalateChangeRequest(Request $request, $id)
    {
        $changeRequest = ChangeRequest::with('shipment')->findOrFail($id);

        $request->validate([
            'admin_notes' => 'required|string|max:2000',
        ]);

        $adminId = Auth::id() ?? session('auth_user.id');
        if (!$adminId) {
            $defaultAdmin = User::where('role', 'admin')->first() ?: User::firstOrCreate(
                ['email' => 'admin@dtslogistics.co.id'],
                ['username' => 'admin_dimas', 'name' => 'Dimas Pratama', 'password' => Hash::make('password123'), 'role' => 'admin', 'is_active' => true]
            );
            $adminId = $defaultAdmin->id;
        }

        $proposedData = null;

        if ($changeRequest->cs_request_type === 'update') {
            $fasilitasFtz = $request->boolean('fasilitas_ftz');
            $dpp = floatval($request->dpp ?? $request->total_tarif ?? 0);
            $ppn = $fasilitasFtz ? 0.00 : floatval($request->ppn ?? ($dpp * 0.11));
            $totalTarif = floatval($request->total_tarif ?? ($dpp + $ppn));

            $proposedData = [
                'pengirim_nama' => $request->pengirim_nama ?? $changeRequest->shipment->pengirim_nama,
                'pengirim_telepon' => $request->pengirim_telepon ?? $changeRequest->shipment->pengirim_telepon,
                'pengirim_npwp' => $request->pengirim_npwp ?? $changeRequest->shipment->pengirim_npwp,
                'pengirim_pic' => $request->pengirim_pic ?? $changeRequest->shipment->pengirim_pic,
                'pengirim_alamat' => $request->pengirim_alamat ?? $changeRequest->shipment->pengirim_alamat,
                'pengirim_kota' => $request->pengirim_kota ?? $changeRequest->shipment->pengirim_kota,

                'penerima_nama' => $request->penerima_nama ?? $changeRequest->shipment->penerima_nama,
                'penerima_telepon' => $request->penerima_telepon ?? $changeRequest->shipment->penerima_telepon,
                'penerima_npwp' => $request->penerima_npwp ?? $changeRequest->shipment->penerima_npwp,
                'penerima_pic' => $request->penerima_pic ?? $changeRequest->shipment->penerima_pic,
                'penerima_alamat' => $request->penerima_alamat ?? $changeRequest->shipment->penerima_alamat,
                'penerima_kota' => $request->penerima_kota ?? $changeRequest->shipment->penerima_kota,

                'no_po_pelanggan' => $request->no_po_pelanggan ?? $changeRequest->shipment->no_po_pelanggan,
                'no_bl' => $request->no_bl ?? $changeRequest->shipment->no_bl,
                'moda_layanan' => $request->moda_layanan ?? $changeRequest->shipment->moda_layanan,
                'nama_kapal' => $request->nama_kapal ?? $changeRequest->shipment->nama_kapal,
                'no_voyage' => $request->no_voyage ?? $changeRequest->shipment->no_voyage,
                'port_of_loading' => $request->port_of_loading ?? $changeRequest->shipment->port_of_loading,
                'port_of_discharge' => $request->port_of_discharge ?? $changeRequest->shipment->port_of_discharge,
                'total_berat' => floatval($request->total_berat ?? $changeRequest->shipment->total_berat),
                'total_volume' => floatval($request->total_volume ?? $changeRequest->shipment->total_volume),
                'total_pcs' => intval($request->total_pcs ?? $changeRequest->shipment->total_pcs),

                'fasilitas_ftz' => $fasilitasFtz,
                'dpp' => $dpp,
                'ppn' => $ppn,
                'total_tarif' => $totalTarif,
            ];
        }

        $changeRequest->update([
            'reviewed_by_admin' => $adminId,
            'admin_notes' => $request->admin_notes,
            'proposed_data' => $proposedData,
            'status' => 'pending_manager',
        ]);

        // Catat riwayat eskalasi ke Manager
        ShipmentHistory::create([
            'shipment_id' => $changeRequest->shipment_id,
            'status' => 'Diverifikasi Admin & Menunggu Manager',
            'lokasi' => 'Admin Ops Batu Ampar',
            'keterangan' => 'Admin memverifikasi permohonan #' . $changeRequest->id . ' dan meneruskan ke Manager: ' . $request->admin_notes,
            'updated_by' => session('auth_user.name', 'Admin Operasional'),
        ]);

        return redirect()->route('dashboard.admin.change-requests')
            ->with('success', 'Draft usulan perubahan untuk Resi ' . $changeRequest->shipment->no_resi . ' berhasil dikirim ke Manager untuk persetujuan akhir!');
    }
}
