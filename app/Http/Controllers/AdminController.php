<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\ShipmentDocument;
use App\Services\ApprovalWorkflowService;
use App\Services\ShipmentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected ApprovalWorkflowService $approvalWorkflow
    ) {
    }

    /**
     * Menu 1: Dashboard Admin Operasional & Bea Cukai.
     */
    public function index(): View
    {
        $stats = $this->shipmentService->getAdminDashboardStats();
        $recentShipments = Shipment::with(['payment', 'history', 'trackingHistory', 'items', 'legs'])
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        return view('admin.dashboard.dashboard', compact('stats', 'recentShipments'));
    }

    /**
     * Menu 2: Daftar Pengiriman & Update Operasional.
     */
    public function shipments(Request $request): View
    {
        $shipments = $this->shipmentService->paginateForAdmin(
            $request->only(['search', 'status', 'status_bea_cukai', 'moda'])
        );
        $fleets = Fleet::where('status_armada', 'Tersedia')
            ->select('id', 'jenis_armada', 'plat_nomor', 'nama_kapal_maskapai', 'rute')
            ->get();

        return view('admin.pengiriman.pengiriman', compact('shipments', 'fleets'));
    }

    /**
     * Update Status Operasional, Bea Cukai & Upload Bukti Serah Terima (POD).
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status'            => 'required|string',
            'status_bea_cukai'  => 'nullable|string',
            'no_sipdec'         => 'nullable|string|max:255',
            'no_ijin_dishub'    => 'nullable|string|max:255',
            'no_sppb'           => 'nullable|string|max:255',
            'status_pembayaran' => 'nullable|in:Paid,Unpaid,Partial',
            'lokasi'            => 'required|string',
            'keterangan'        => 'nullable|string',
            'pod_penerima'      => 'nullable|string',
            'pod_foto'          => 'nullable|image|mimes:jpeg,png,jpg|mimetypes:image/jpeg,image/png|max:5120',
            'active_leg_id'      => 'nullable|integer',
            'active_leg_status'  => 'nullable|in:pending,in_transit,completed',
            'current_step'       => 'nullable|integer|min:1',
            'current_step_label' => 'nullable|string|max:255',
        ]);

        $shipment = $this->shipmentService->updateOperationalStatus($id, $validated, $request->file('pod_foto'));

        $stepLabel = $validated['current_step_label'] ?? $shipment->current_step_label ?? $validated['status'];

        return redirect()->back()
            ->with('success', "Status pengiriman resi {$shipment->no_resi} berhasil diperbarui menjadi '{$stepLabel}'!");
    }

    /**
     * Rollback Status Pengiriman ke Checkpoint Sebelumnya.
     */
    public function rollbackStatus(int $id): RedirectResponse
    {
        $result = $this->shipmentService->rollbackOperationalStatus($id);
        $resi = $result['shipment']->no_resi;

        if ($result['rolled_back'] && $result['previous']) {
            $prev = $result['previous'];
            return redirect()->back()
                ->with('success', "Status pengiriman resi {$resi} berhasil di-rollback ke tahap '{$prev->status}' ({$prev->lokasi})!");
        }

        return redirect()->back()
            ->with('warning', "Pengiriman resi {$resi} sudah berada pada status awal (Booking) dan tidak dapat di-rollback lagi.");
    }

    /**
     * Menu 3: Manajemen Armada.
     */
    public function fleet(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $fleets = Fleet::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('plat_nomor', 'like', "%{$search}%")
                    ->orWhere('jenis_armada', 'like', "%{$search}%")
                    ->orWhere('nama_kapal_maskapai', 'like', "%{$search}%")
                    ->orWhere('rute', 'like', "%{$search}%");
            }))
            ->when($request->filled('jenis_layanan'), fn ($q) => $q->where('jenis_layanan', $request->jenis_layanan))
            ->when($request->filled('status_armada'), fn ($q) => $q->where('status_armada', $request->status_armada))
            ->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $agg = Fleet::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status_armada = 'Tersedia' THEN 1 ELSE 0 END) as tersedia,
            SUM(CASE WHEN status_armada = 'Bertugas' THEN 1 ELSE 0 END) as bertugas,
            SUM(CASE WHEN status_armada = 'Maintenance' THEN 1 ELSE 0 END) as maintenance
        ")->first();

        $stats = [
            'total'       => (int) ($agg->total ?? 0),
            'tersedia'    => (int) ($agg->tersedia ?? 0),
            'bertugas'    => (int) ($agg->bertugas ?? 0),
            'maintenance' => (int) ($agg->maintenance ?? 0),
        ];

        return view('admin.armada.armada', compact('fleets', 'stats'));
    }

    /**
     * Simpan Armada Baru.
     */
    public function storeFleet(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_layanan'       => 'required|in:Darat,Laut,Udara',
            'jenis_armada'        => 'required|string|max:100',
            'plat_nomor'          => 'nullable|string|max:50',
            'nama_kapal_maskapai' => 'nullable|string|max:150',
            'rute'                => 'required|string|max:150',
            'kapasitas'           => 'required|string|max:100',
            'status_armada'       => 'required|in:Tersedia,Bertugas,Maintenance',
        ]);

        Fleet::create($validated);

        return redirect()->back()->with('success', 'Armada baru berhasil ditambahkan ke sistem operasional!');
    }

    /**
     * Update Status Armada.
     */
    public function updateFleetStatus(Request $request, int $id): RedirectResponse
    {
        $fleet = Fleet::findOrFail($id);
        $validated = $request->validate(['status_armada' => 'required|in:Tersedia,Bertugas,Maintenance']);
        $fleet->update($validated);

        $identifier = $fleet->plat_nomor ?? $fleet->nama_kapal_maskapai;

        return redirect()->back()
            ->with('success', "Status armada {$fleet->jenis_armada} ({$identifier}) berhasil diubah menjadi '{$fleet->status_armada}'!");
    }

    /**
     * Hapus Armada.
     */
    public function destroyFleet(int $id): RedirectResponse
    {
        $fleet = Fleet::findOrFail($id);
        $name = $fleet->jenis_armada . ' (' . ($fleet->plat_nomor ?? $fleet->nama_kapal_maskapai) . ')';
        $fleet->delete();

        return redirect()->back()->with('success', "Armada {$name} berhasil dihapus dari sistem!");
    }

    /**
     * Menu 4: Dokumen & B/L (Bill of Lading / PPFTZ-03).
     */
    public function documents(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $documents = ShipmentDocument::with('shipment')
            ->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('nomor_dokumen', 'like', "%{$search}%")
                    ->orWhere('jenis_dokumen', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sh) => $sh->where('no_resi', 'like', "%{$search}%")
                        ->orWhere('pengirim_nama', 'like', "%{$search}%")
                        ->orWhere('penerima_nama', 'like', "%{$search}%"));
            }))
            ->when($request->filled('jenis_dokumen'), fn ($q) => $q->where('jenis_dokumen', $request->jenis_dokumen))
            ->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $activeShipments = Shipment::select('id', 'no_resi', 'pengirim_nama', 'penerima_nama', 'kota_tujuan')
            ->orderBy('id', 'desc')->get();

        return view('admin.dokumen.dokumen', compact('documents', 'activeShipments'));
    }

    /**
     * Simpan Dokumen Kepabeanan Baru ke Disk Privat (`local`).
     */
    public function storeDocument(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_id'   => 'required|exists:shipments,id',
            'jenis_dokumen' => 'required|string',
            'nomor_dokumen' => 'required|string|max:100',
            'keterangan'    => 'nullable|string',
            'file_dokumen'  => 'nullable|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file_dokumen')) {
            $file = $request->file('file_dokumen');
            $cleanType = preg_replace('/[^A-Za-z0-9]/', '_', $validated['jenis_dokumen']);
            $filename = 'DOC_' . $cleanType . '_' . time() . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('documents', $filename, 'local');
        }

        ShipmentDocument::create([
            'shipment_id'   => $validated['shipment_id'],
            'jenis_dokumen' => $validated['jenis_dokumen'],
            'nomor_dokumen' => $validated['nomor_dokumen'],
            'nama_file'     => $filePath,
            'keterangan'    => $validated['keterangan'] ?? null,
            'uploaded_by'   => Auth::check() ? Auth::user()->name : 'Admin Operasional',
        ]);

        return redirect()->back()
            ->with('success', "Dokumen {$validated['jenis_dokumen']} [{$validated['nomor_dokumen']}] berhasil disimpan!");
    }

    /**
     * Unduh Dokumen Kepabeanan Privat.
     */
    public function downloadDocument(ShipmentDocument $document)
    {
        return $this->serveDocument($document, true);
    }

    /**
     * Pratinjau Dokumen Kepabeanan Privat.
     */
    public function previewDocument(ShipmentDocument $document)
    {
        return $this->serveDocument($document, false);
    }

    /**
     * Hapus Dokumen Kepabeanan.
     */
    public function destroyDocument(int $id): RedirectResponse
    {
        $doc = ShipmentDocument::findOrFail($id);

        if ($doc->nama_file) {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($doc->nama_file)) {
                    Storage::disk($disk)->delete($doc->nama_file);
                }
            }
        }

        $label = "{$doc->jenis_dokumen} [{$doc->nomor_dokumen}]";
        $doc->delete();

        return redirect()->back()->with('success', "Dokumen {$label} berhasil dihapus!");
    }

    /**
     * Menu 5: Keuangan & Invoice.
     */
    public function finance(Request $request): View
    {
        $data = $this->shipmentService->getFinanceData($request->only(['search', 'status_pembayaran']));

        return view('manager.keuangan.keuangan', $data);
    }

    /**
     * Toggle / Update Status Pembayaran (Paid / Unpaid).
     */
    public function updatePaymentStatus(Request $request, int $id): RedirectResponse
    {
        if ($request->hasFile('bukti_pembayaran')) {
            $request->validate([
                'bukti_pembayaran' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
            ]);
        }

        $result = DB::transaction(function () use ($request, $id) {
            $payment = Payment::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($request->filled('dp_amount')) {
                $dpAmount = max(0, (float) $request->input('dp_amount'));
                $payment->dp_amount = $dpAmount;
                $payment->tanggal_pembayaran = $request->filled('tanggal_pembayaran')
                    ? Carbon::parse($request->input('tanggal_pembayaran'))
                    : Carbon::now();

                if ($dpAmount >= (float) $payment->jumlah) {
                    $payment->status_pembayaran = 'Paid';
                } elseif ($dpAmount > 0) {
                    $payment->status_pembayaran = 'DP';
                } else {
                    $payment->status_pembayaran = 'Unpaid';
                    $payment->tanggal_pembayaran = null;
                }
                $payment->save();

                return "Pembayaran DP untuk invoice {$payment->no_invoice} berhasil diperbarui (Rp " . number_format($dpAmount, 0, ',', '.') . " - {$payment->status_pembayaran})!";
            }

            $newStatus = $request->input('status_pembayaran') ?: ($payment->status_pembayaran === 'Paid' ? 'Unpaid' : 'Paid');

            if ($request->hasFile('bukti_pembayaran')) {
                $path = $request->file('bukti_pembayaran')->store('bukti-pembayaran', 'public');
                $payment->bukti_pembayaran = $path;
            }

            $payment->status_pembayaran = $newStatus;
            $payment->tanggal_pembayaran = $newStatus === 'Paid' ? Carbon::now() : null;
            if ($newStatus === 'Paid' && empty($payment->metode_pembayaran)) {
                $payment->metode_pembayaran = $request->input('metode_pembayaran', 'Transfer Bank BCA');
            }
            $payment->save();

            return "Status invoice {$payment->no_invoice} berhasil diubah menjadi '{$newStatus}'!";
        });

        return redirect()->back()->with('success', $result);
    }

    /**
     * Menu 6: Daftar Pengajuan Perubahan CS untuk Verifikasi Admin.
     */
    public function changeRequests(Request $request): View
    {
        $queue = $this->approvalWorkflow->getQueueData((string) $request->query('status', 'all'), 'admin');

        return view('admin.pengajuan-perubahan.pengajuan-perubahan', [
            'changeRequests'      => $queue['items'],
            'pendingAdminCount'   => $queue['pendingAdminCount'],
            'pendingManagerCount' => $queue['pendingManagerCount'],
            'approvedCount'       => $queue['approvedCount'],
            'rejectedCount'       => $queue['rejectedCount'],
            'status'              => $queue['status'],
            'provincesList'       => config('wilayah.provinces', []),
            'batamZonesConfig'    => \App\Models\Shipment::BATAM_FCL_ZONES,
        ]);
    }

    /**
     * Halaman Penuh: Verifikasi & Draft Perubahan Data (Mirip Input Booking CS).
     */
    public function editChangeRequest(int $id): View
    {
        $changeRequest = \App\Models\ChangeRequest::with(['shipment.items', 'shipment.legs', 'requester'])->findOrFail($id);
        $shipment = $changeRequest->shipment;
        $provincesList = config('wilayah.provinces', []);

        return view('admin.pengajuan-perubahan.edit', compact('changeRequest', 'shipment', 'provincesList'));
    }

    /**
     * Tindak Lanjut Admin: Draft Usulan Perubahan & Eskalasi ke Manager.
     */
    public function escalateChangeRequest(Request $request, int $id): RedirectResponse
    {
        $request->validate(['admin_notes' => 'required|string|max:2000']);

        $changeRequest = $this->approvalWorkflow->escalateToManager($id, $request->only([
            'admin_notes',
            'proposed_changes',
            'draft_changes',
            'is_cancel',
            'action_type',
        ]));
        $noResi = $changeRequest->shipment?->no_resi ?? '-';

        return redirect()->route('dashboard.admin.change-requests')
            ->with('success', "Draft usulan perubahan untuk Resi {$noResi} berhasil dikirim ke Manager untuk persetujuan akhir!");
    }

    /**
     * Menu: Verifikasi & Review Dokumen Commercial Invoice Sebelum Terbit.
     */
    public function invoiceApprovals(Request $request): View
    {
        $status = $request->input('status', 'pending_admin');
        $search = $request->input('search');

        $query = Shipment::with(['payment', 'creator', 'items']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                  ->orWhere('pengirim_nama', 'like', "%{$search}%")
                  ->orWhere('penerima_nama', 'like', "%{$search}%")
                  ->orWhere('vendor_nama', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'all') {
            $query->where('invoice_status', $status);
        }

        $shipments = $query->orderBy('created_at', 'desc')->paginate(15);

        $agg = Shipment::selectRaw("
            SUM(CASE WHEN invoice_status = 'pending_admin' THEN 1 ELSE 0 END) as pending_admin,
            SUM(CASE WHEN invoice_status = 'pending_manager' THEN 1 ELSE 0 END) as pending_manager,
            SUM(CASE WHEN invoice_status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN invoice_status = 'rejected' THEN 1 ELSE 0 END) as rejected
        ")->first();

        $pendingAdminCount   = (int) ($agg->pending_admin ?? 0);
        $pendingManagerCount = (int) ($agg->pending_manager ?? 0);
        $approvedCount       = (int) ($agg->approved ?? 0);
        $rejectedCount       = (int) ($agg->rejected ?? 0);

        return view('admin.invoices.approvals', compact(
            'shipments',
            'status',
            'search',
            'pendingAdminCount',
            'pendingManagerCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    /**
     * Admin Review & Eskalasi Invoice ke Manager untuk Persetujuan Akhir.
     */
    public function forwardInvoiceToManager(Request $request, int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);
        $notes = $request->input('admin_notes', 'Telah diverifikasi Admin Operasional. Rincian tarif dan entitas tagihan sesuai.');

        $shipment->update([
            'invoice_status' => 'pending_manager',
            'invoice_admin_notes' => $notes,
        ]);

        return redirect()->back()->with('success', "Dokumen Invoice untuk Resi {$shipment->no_resi} berhasil direview dan diteruskan ke General Manager untuk persetujuan akhir!");
    }

    /**
     * Admin Menolak / Meminta Revisi Invoice.
     */
    public function rejectInvoiceByAdmin(Request $request, int $id): RedirectResponse
    {
        $request->validate(['notes' => 'required|string|max:1000']);
        $shipment = Shipment::findOrFail($id);

        $shipment->update([
            'invoice_status' => 'rejected',
            'invoice_admin_notes' => $request->input('notes'),
        ]);

        return redirect()->back()->with('success', "Penerbitan Invoice untuk Resi {$shipment->no_resi} ditolak dengan catatan revisi.");
    }

    /**
     * Validasi staf aktif & layani berkas dokumen dari disk privat (fallback disk publik untuk arsip lama).
     */
    protected function serveDocument(ShipmentDocument $document, bool $download)
    {
        $user = Auth::user();
        $allowedRoles = ['cs', 'admin', 'manager'];

        if (!$user || !$user->is_active || !in_array(strtolower((string) $user->role), $allowedRoles, true)) {
            abort(403, 'Akses ditolak. Hanya pegawai aktif yang berwenang mengakses dokumen kepabeanan.');
        }

        $path = $document->nama_file;
        abort_if(!$path, 404, 'Berkas dokumen tidak tersedia.');

        $disk = collect(['local', 'public'])->first(fn ($d) => Storage::disk($d)->exists($path));
        abort_if(!$disk, 404, 'Berkas dokumen tidak ditemukan di penyimpanan.');

        return $download
            ? Storage::disk($disk)->download($path, basename($path))
            : Storage::disk($disk)->response($path);
    }
}
