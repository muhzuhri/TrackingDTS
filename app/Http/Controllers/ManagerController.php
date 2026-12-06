<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\ShipmentDocument;
use App\Models\ShipmentHistory;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use App\Services\DatabaseBackupService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManagerController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected ApprovalWorkflowService $approvalWorkflow
    ) {
    }

    /**
     * Menu 1: Overview Eksekutif & Analitik.
     */
    public function index(Request $request): View
    {
        $year = $request->filled('year') ? (int) $request->query('year') : null;

        return view('manager.dashboard.dashboard', $this->shipmentService->getExecutiveOverview($year));
    }

    /**
     * Menu 2: Laporan Pengiriman & Filter.
     */
    public function reports(Request $request): View
    {
        $query = $this->shipmentService->buildReportQuery($request->only(['search', 'moda', 'status', 'start_date', 'end_date']));
        $shipments = $query->paginate(15)->withQueryString();
        $totalTarifFilter = (clone $query)->sum('total_tarif');
        $totalKoliFilter = (clone $query)->sum('total_pcs');
        $totalBeratFilter = (clone $query)->sum('total_berat');

        return view('manager.laporan.laporan', compact('shipments', 'totalTarifFilter', 'totalKoliFilter', 'totalBeratFilter'));
    }

    /**
     * Download / Cetak PDF Laporan Terpusat Pengiriman Logistik.
     */
    public function reportsPdf(Request $request)
    {
        $query = $this->shipmentService->buildReportQuery($request->only(['search', 'moda', 'status', 'start_date', 'end_date']));
        $shipments = $query->get();
        $totalTarifFilter = (clone $query)->sum('total_tarif');
        $totalKoliFilter = (clone $query)->sum('total_pcs');
        $totalBeratFilter = (clone $query)->sum('total_berat');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('manager.laporan.pdf', compact(
            'shipments',
            'totalTarifFilter',
            'totalKoliFilter',
            'totalBeratFilter',
            'startDate',
            'endDate'
        ))->setPaper('a4', 'portrait');

        $filename = 'Laporan_Pengiriman_' . now()->format('Ymd_His') . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /**
     * Menu Baru: Laporan Total Transaksi & Penagihan (Ringkasan Eksekutif).
     */
    public function financialReport(Request $request): View
    {
        return view('manager.laporan-keuangan.index', $this->buildFinancialReportData($request));
    }

    /**
     * Halaman Cetak / Download PDF Laporan Total Transaksi & Penagihan.
     */
    public function financialReportPdf(Request $request)
    {
        $data = $this->buildFinancialReportData($request);
        $data['isPdfRender'] = true;
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('manager.laporan-keuangan.pdf', $data)
            ->setPaper('a4', 'portrait');

        $filename = 'Laporan_Transaksi_' . now()->format('Ymd_His') . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /**
     * Susun data ringkasan total transaksi, penagihan, dan rincian untuk Manager.
     *
     * @return array<string, mixed>
     */
    private function buildFinancialReportData(Request $request): array
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $search = trim((string) $request->query('search', ''));

        $shipmentQuery = Shipment::with('payment')->orderBy('id', 'desc');
        $paymentQuery = \App\Models\Payment::query();

        if ($search !== '') {
            $shipmentQuery->where(function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                    ->orWhere('pengirim_nama', 'like', "%{$search}%")
                    ->orWhere('penerima_nama', 'like', "%{$search}%")
                    ->orWhere('moda_layanan', 'like', "%{$search}%");
            });
            $paymentQuery->whereHas('shipment', function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                    ->orWhere('pengirim_nama', 'like', "%{$search}%")
                    ->orWhere('penerima_nama', 'like', "%{$search}%")
                    ->orWhere('moda_layanan', 'like', "%{$search}%");
            });
        }

        if (!empty($startDate)) {
            $shipmentQuery->whereDate('created_at', '>=', $startDate);
            $paymentQuery->whereDate('created_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $shipmentQuery->whereDate('created_at', '<=', $endDate);
            $paymentQuery->whereDate('created_at', '<=', $endDate);
        }

        $shipments = $shipmentQuery->get();
        $totalShipments = $shipments->count();
        $totalKoli = $shipments->sum('total_pcs');
        $totalBerat = $shipments->sum('total_berat');
        $totalTransactionValue = (float) $shipments->sum('total_tarif');

        $totalInvoiceBilled = (float) (clone $paymentQuery)->sum('jumlah');
        $totalPaid = (float) (clone $paymentQuery)->where('status_pembayaran', 'Paid')->sum('jumlah');
        $totalUnpaid = (float) (clone $paymentQuery)->where('status_pembayaran', 'Unpaid')->sum('jumlah');
        $selisih = $totalTransactionValue - $totalInvoiceBilled;

        return compact(
            'shipments',
            'startDate',
            'endDate',
            'search',
            'totalShipments',
            'totalKoli',
            'totalBerat',
            'totalTransactionValue',
            'totalInvoiceBilled',
            'totalPaid',
            'totalUnpaid',
            'selisih'
        );
    }

    /**
     * Ekspor Laporan Pengiriman ke File CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        return $this->shipmentService->streamReportsCsv(
            $request->only(['search', 'moda', 'status', 'start_date', 'end_date'])
        );
    }

    /**
     * Hapus Data Pengiriman secara Permanen oleh Manager.
     */
    public function destroyShipment(int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);
        $resi = $shipment->no_resi;
        $shipment->delete();

        return redirect()->back()
            ->with('success', "Data pengiriman resi {$resi} berhasil dihapus secara permanen dari sistem.");
    }

    /**
     * Menu 3: Kinerja Layanan & Analitik Rute.
     */
    public function performance(): View
    {
        return view('manager.kinerja.kinerja', $this->shipmentService->getServicePerformance());
    }

    /**
     * Menu 4: Halaman Konfirmasi & Persetujuan Perubahan Data.
     */
    public function approvals(Request $request): View
    {
        $queue = $this->approvalWorkflow->getQueueData((string) $request->query('status', 'all'), 'manager');

        return view('manager.persetujuan.persetujuan', [
            'approvals'           => $queue['items'],
            'pendingManagerCount' => $queue['pendingManagerCount'],
            'pendingAdminCount'   => $queue['pendingAdminCount'],
            'approvedCount'       => $queue['approvedCount'],
            'rejectedCount'       => $queue['rejectedCount'],
            'status'              => $queue['status'],
        ]);
    }

    /**
     * Setujui Perubahan Data / Pembatalan Kargo oleh Manager.
     */
    public function approveChangeRequest(Request $request, int $id): RedirectResponse
    {
        try {
            $changeRequest = $this->approvalWorkflow->approveChangeRequest($id, $request->input('manager_notes'));
            $ticketCode = '#CR-' . str_pad($changeRequest->id, 4, '0', STR_PAD_LEFT);

            return redirect()->route('dashboard.manager.approvals')
                ->with('success', "Pengajuan perubahan data tiket {$ticketCode} berhasil disetujui & diterapkan ke database!");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menerapkan persetujuan: ' . $e->getMessage());
        }
    }

    /**
     * Tolak Pengajuan Perubahan oleh Manager.
     */
    public function rejectChangeRequest(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate(['manager_notes' => 'required|string|max:1000']);
        $changeRequest = $this->approvalWorkflow->rejectChangeRequest($id, $validated['manager_notes']);
        $ticketCode = '#CR-' . str_pad($changeRequest->id, 4, '0', STR_PAD_LEFT);

        return redirect()->route('dashboard.manager.approvals')
            ->with('info', "Pengajuan perubahan tiket {$ticketCode} telah ditolak dengan catatan alasan resmi.");
    }

    /**
     * Menu: Persetujuan Akhir Dokumen Commercial Invoice oleh General Manager.
     */
    public function invoiceApprovals(Request $request): View
    {
        $status = $request->input('status', 'pending_manager');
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
            COUNT(*) as total_count,
            SUM(CASE WHEN invoice_status = 'pending_manager' THEN 1 ELSE 0 END) as pending_manager,
            SUM(CASE WHEN invoice_status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN invoice_status = 'rejected' THEN 1 ELSE 0 END) as rejected
        ")->first();

        $pendingManagerCount = (int) ($agg->pending_manager ?? 0);
        $approvedCount = (int) ($agg->approved ?? 0);
        $rejectedCount = (int) ($agg->rejected ?? 0);
        $totalCount = (int) ($agg->total_count ?? 0);

        return view('manager.invoices.approvals', compact(
            'shipments',
            'status',
            'search',
            'pendingManagerCount',
            'approvedCount',
            'rejectedCount',
            'totalCount'
        ));
    }

    /**
     * General Manager Memberikan Persetujuan Akhir untuk Penerbitan Dokumen Invoice.
     */
    public function approveInvoice(Request $request, int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);
        $notes = $request->input('manager_notes', 'Disetujui untuk cetak dan penagihan resmi.');

        $shipment->update([
            'invoice_status' => 'approved',
            'invoice_manager_notes' => $notes,
            'invoice_approved_at' => now(),
        ]);

        return redirect()->back()->with('success', "Invoice untuk Resi {$shipment->no_resi} resmi disetujui! Dokumen kini siap dicetak dan diunduh.");
    }

    /**
     * General Manager Menolak Penerbitan Invoice.
     */
    public function rejectInvoice(Request $request, int $id): RedirectResponse
    {
        $request->validate(['notes' => 'required|string|max:1000']);
        $shipment = Shipment::findOrFail($id);

        $shipment->update([
            'invoice_status' => 'rejected',
            'invoice_manager_notes' => $request->input('notes'),
        ]);

        return redirect()->back()->with('info', "Penerbitan Invoice untuk Resi {$shipment->no_resi} ditolak dengan catatan resmi.");
    }

    /**
     * Menu 5: Status & Info Backup Database.
     */
    public function backup(): View
    {
        $dbName = config('database.connections.mysql.database');
        $dbHost = config('database.connections.mysql.host');
        $dbPort = config('database.connections.mysql.port');

        $tableCounts = [
            'users'              => User::count(),
            'shipments'          => Shipment::count(),
            'shipment_items'     => ShipmentItem::count(),
            'payments'           => Payment::count(),
            'shipment_history'   => ShipmentHistory::count(),
            'fleets'             => Fleet::count(),
            'shipment_documents' => ShipmentDocument::count(),
        ];

        return view('manager.backup.backup', compact('dbName', 'dbHost', 'dbPort', 'tableCounts'));
    }

    /**
     * Download Backup Database (.sql murni via PHP/PDO Service).
     */
    public function downloadSqlBackup(DatabaseBackupService $backupService): StreamedResponse
    {
        return $backupService->streamDownload();
    }

    /**
     * Menu 6: Manajemen Pegawai & Akun Staf.
     */
    public function staff(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $counts = [
            'total'   => User::count(),
            'cs'      => User::where('role', 'cs')->count(),
            'admin'   => User::where('role', 'admin')->count(),
            'manager' => User::where('role', 'manager')->count(),
            'active'  => User::where('is_active', true)->count(),
        ];

        return view('manager.staf.staf', compact('users', 'counts'));
    }

    /**
     * Daftarkan Akun Pegawai Baru.
     */
    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:150',
            'username' => 'required|string|max:50|unique:users,username',
            'email'    => 'required|email|max:150|unique:users,email',
            'role'     => 'required|in:cs,admin,manager',
            'password' => 'required|string|min:8',
        ], [
            'username.unique' => 'Username ini sudah digunakan oleh pegawai lain.',
            'email.unique'    => 'Email ini sudah terdaftar di sistem.',
            'password.min'    => 'Password minimal terdiri dari 8 karakter.',
        ]);

        User::create([
            'name'      => $validated['name'],
            'username'  => $validated['username'],
            'email'     => $validated['email'],
            'role'      => $validated['role'],
            'password'  => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return redirect()->back()
            ->with('success', "Akun pegawai '{$validated['name']}' ({$validated['role']}) berhasil didaftarkan!");
    }

    /**
     * Aktifkan / Nonaktifkan Status Akun Pegawai.
     */
    public function toggleStaffStatus(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if (Auth::id() === $user->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif.');
        }

        $user->is_active = !$user->is_active;
        $user->save();
        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()->with('success', "Akun pegawai '{$user->name}' berhasil {$statusText}.");
    }

    /**
     * Reset Password Pegawai ke Default atau Input Baru.
     */
    public function resetStaffPassword(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $newPass = (string) $request->input('new_password', 'password123');
        $user->update(['password' => Hash::make($newPass)]);

        return redirect()->back()
            ->with('success', "Password akun '{$user->name}' berhasil di-reset menjadi: {$newPass}");
    }

    /**
     * Hapus Akun Pegawai.
     */
    public function destroyStaff(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if (Auth::id() === $user->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->back()->with('success', "Akun pegawai '{$name}' berhasil dihapus dari sistem.");
    }

    /**
     * Menu: Konfirmasi & Persetujuan Akhir Pendaftaran Akun Pelanggan oleh General Manager.
     */
    public function customerApprovals(Request $request): View
    {
        $status = $request->input('status', 'pending_manager');
        $search = $request->input('search');

        $query = User::whereIn('role', ['customer', 'pelanggan']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $customers = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $agg = User::whereIn('role', ['customer', 'pelanggan'])
            ->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'pending_manager' THEN 1 ELSE 0 END) as pending_manager,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
            ")->first();

        $pendingManagerCount = (int) ($agg->pending_manager ?? 0);
        $approvedCount = (int) ($agg->approved ?? 0);
        $rejectedCount = (int) ($agg->rejected ?? 0);
        $totalCount = (int) ($agg->total_count ?? 0);

        return view('manager.customer-approvals.customer-approvals', compact(
            'customers',
            'pendingManagerCount',
            'approvedCount',
            'rejectedCount',
            'totalCount',
            'status',
            'search'
        ));
    }

    /**
     * General Manager Menyetujui & Mengaktifkan Akun Pelanggan Resmi.
     */
    public function approveCustomer(int $id): RedirectResponse
    {
        $user = User::whereIn('role', ['customer', 'pelanggan'])->findOrFail($id);
        $user->update([
            'status' => 'approved',
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Akun pelanggan {$user->name} ({$user->email}) resmi disetujui General Manager! Pelanggan kini dapat login dan mengajukan pesanan.");
    }

    /**
     * General Manager Menolak Pendaftaran Akun Pelanggan.
     */
    public function rejectCustomer(int $id): RedirectResponse
    {
        $user = User::whereIn('role', ['customer', 'pelanggan'])->findOrFail($id);
        $user->update([
            'status' => 'rejected',
            'is_active' => false,
        ]);

        return redirect()->back()->with('success', "Pendaftaran akun pelanggan {$user->name} ({$user->email}) telah ditolak.");
    }
}
