<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Payment;
use App\Models\ShipmentHistory;
use App\Models\Fleet;
use App\Models\ShipmentDocument;
use App\Models\User;
use App\Models\ChangeRequest;
use Carbon\Carbon;

class ManagerController extends Controller
{
    /**
     * Menu 1: Overview Eksekutif & Analitik
     */
    public function index()
    {
        $now = Carbon::now();

        // 1. Total Pengiriman & Pertumbuhan
        $totalShipments = Shipment::count();
        $thisMonthShipments = Shipment::whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();
        $lastMonthShipments = Shipment::whereMonth('created_at', $now->copy()->subMonth()->month)
            ->whereYear('created_at', $now->copy()->subMonth()->year)
            ->count();

        $growthRate = 0;
        if ($lastMonthShipments > 0) {
            $growthRate = round((($thisMonthShipments - $lastMonthShipments) / $lastMonthShipments) * 100, 1);
        } elseif ($thisMonthShipments > 0) {
            $growthRate = 100;
        }

        // 2. Tingkat Keberhasilan (Success Rate)
        $deliveredCount = Shipment::whereIn('status', ['Delivered', 'Selesai Diterima', 'Tiba di Tujuan'])->count();
        $successRate = $totalShipments > 0 ? round(($deliveredCount / $totalShipments) * 100, 1) : 100;

        // 3. Pendapatan Paid & Unpaid
        $totalRevenuePaid = Payment::where('status_pembayaran', 'Paid')->sum('jumlah');
        $totalRevenueUnpaid = Payment::where('status_pembayaran', 'Unpaid')->sum('jumlah');

        // 4. Armada Aktif & Total
        $availableFleets = Fleet::where('status_armada', 'Tersedia')->count();
        $totalFleets = Fleet::count();

        $stats = [
            'total_shipments' => $totalShipments,
            'this_month_shipments' => $thisMonthShipments,
            'growth_rate' => $growthRate,
            'success_rate' => $successRate,
            'total_revenue_paid' => $totalRevenuePaid,
            'total_revenue_unpaid' => $totalRevenueUnpaid,
            'available_fleets' => $availableFleets,
            'total_fleets' => $totalFleets,
        ];

        // 5. Tren Bulanan (6 Bulan Terakhir)
        $monthlyLabels = [];
        $monthlyCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $now->copy()->subMonths($i);
            $monthlyLabels[] = $monthDate->translatedFormat('M Y');
            $count = Shipment::whereMonth('created_at', $monthDate->month)
                ->whereYear('created_at', $monthDate->year)
                ->count();
            // Berikan baseline realistis jika DB baru
            $monthlyCounts[] = $count;
        }

        // 6. Distribusi Status Pengiriman (Doughnut Chart)
        $statusBooking = Shipment::whereIn('status', ['Booking', 'Booking Diterima', 'Pick Up', 'Penjemputan'])->count();
        $statusProcess = Shipment::whereIn('status', ['On Process', 'Konsolidasi', 'Customs Clearance', 'Pemeriksaan Bea Cukai'])->count();
        $statusTransit = Shipment::whereIn('status', ['In Transit', 'Dalam Perjalanan', 'Berthing', 'Sandar Pelabuhan'])->count();
        $statusDelivery = Shipment::whereIn('status', ['Delivery', 'Pengantaran'])->count();
        $statusDelivered = Shipment::whereIn('status', ['Delivered', 'Selesai Diterima', 'Tiba di Tujuan'])->count();

        $statusDistribution = [
            'Booking / Pick Up' => $statusBooking,
            'Proses & Bea Cukai' => $statusProcess,
            'Transit & Pelayaran' => $statusTransit,
            'Last-Mile Delivery' => $statusDelivery,
            'Selesai (Delivered)' => $statusDelivered,
        ];

        // 7. Tabel 10 Pengiriman Terbaru
        $recentShipments = Shipment::with(['payment', 'items'])
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        return view('manager.index', compact(
            'stats',
            'monthlyLabels',
            'monthlyCounts',
            'statusDistribution',
            'recentShipments'
        ));
    }

    /**
     * Menu 2: Laporan Pengiriman & Filter
     */
    public function reports(Request $request)
    {
        $query = $this->buildReportQuery($request);
        $shipments = $query->paginate(15)->withQueryString();

        // Ringkasan hasil filter
        $totalTarifFilter = (clone $query)->sum('total_tarif');
        $totalKoliFilter = (clone $query)->sum('total_pcs');
        $totalBeratFilter = (clone $query)->sum('total_berat');

        return view('manager.reports', compact('shipments', 'totalTarifFilter', 'totalKoliFilter', 'totalBeratFilter'));
    }

    /**
     * Ekspor Laporan Pengiriman ke File CSV (Streamed Response)
     */
    public function exportCsv(Request $request)
    {
        $query = $this->buildReportQuery($request);
        $shipments = $query->get();

        $filename = 'laporan_pengiriman_dts_' . date('Y-m-d_His') . '.csv';

        $response = new StreamedResponse(function () use ($shipments) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM untuk kompatibilitas sempurna dengan Microsoft Excel
            fputs($handle, "\xEF\xBB\xBF");

            // Header Kolom CSV
            fputcsv($handle, [
                'No. Resi',
                'Tanggal Rencana',
                'Pengirim',
                'Telepon Pengirim',
                'Kota Asal',
                'Penerima',
                'Telepon Penerima',
                'Kota Tujuan',
                'Moda Layanan',
                'Nama Kapal / Armada',
                'No. Kontainer',
                'Total Koli (Pcs)',
                'Total Berat (Kg)',
                'Total Volume (CBM)',
                'Tarif Pengiriman (Rp)',
                'Status Operasional',
                'Status Bea Cukai FTZ',
                'Status Pembayaran',
                'Dibuat Pada',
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
     * Hapus Data Pengiriman oleh Manager
     */
    public function destroyShipment($id)
    {
        $shipment = Shipment::findOrFail($id);
        $resi = $shipment->no_resi;
        $shipment->delete();

        return redirect()->back()->with('success', "Data pengiriman resi {$resi} berhasil dihapus secara permanen dari sistem.");
    }

    /**
     * Menu 3: Kinerja Layanan & Analitik Rute
     */
    public function performance(Request $request)
    {
        // 1. Performa per Moda Layanan (Laut FCL, Laut LCL, Darat, Udara, Kombinasi)
        $modas = ['Laut FCL', 'Laut LCL', 'Darat', 'Udara', 'Kombinasi'];
        $modaLabels = [];
        $modaVolume = [];
        $modaRevenue = [];

        foreach ($modas as $m) {
            $modaLabels[] = $m;
            $count = Shipment::where('moda_layanan', $m)->count();
            $rev = Shipment::where('moda_layanan', $m)->sum('total_tarif');
            $modaVolume[] = $count;
            $modaRevenue[] = $rev;
        }

        // 2. Rute Terpopuler (Top Routes Asal -> Tujuan)
        $topRoutes = Shipment::select('kota_asal', 'kota_tujuan', DB::raw('count(*) as total_volume'), DB::raw('sum(total_tarif) as total_omzet'))
            ->groupBy('kota_asal', 'kota_tujuan')
            ->orderBy('total_volume', 'desc')
            ->take(8)
            ->get();

        // 3. Statistik Ketepatan & Bea Cukai FTZ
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

        return view('manager.performance', compact(
            'modaLabels',
            'modaVolume',
            'modaRevenue',
            'topRoutes',
            'totalBC',
            'bcCleared',
            'bcRejected',
            'bcPending'
        ));
    }

    /**
     * Menu 4: Backup Database
     */
    public function backup()
    {
        $dbName = config('database.connections.mysql.database');
        $dbHost = config('database.connections.mysql.host');
        $dbPort = config('database.connections.mysql.port');

        // Hitung baris masing-masing tabel aplikasi
        $tableCounts = [
            'users' => User::count(),
            'shipments' => Shipment::count(),
            'shipment_items' => ShipmentItem::count(),
            'payments' => Payment::count(),
            'shipment_history' => ShipmentHistory::count(),
            'fleets' => Fleet::count(),
            'shipment_documents' => ShipmentDocument::count(),
        ];

        return view('manager.backup', compact('dbName', 'dbHost', 'dbPort', 'tableCounts'));
    }

    /**
     * Download Backup Database (.sql murni via PHP/PDO)
     */
    public function downloadSqlBackup()
    {
        $databaseName = config('database.connections.mysql.database');
        $filename = 'backup_dts_' . date('Y-m-d_His') . '.sql';

        return response()->streamDownload(function () use ($databaseName) {
            $pdo = DB::connection()->getPdo();

            echo "-- ============================================================\n";
            echo "-- PT DINAMIK TRANSINDO SOLUSI (DTS) BATAM\n";
            echo "-- Enterprise Logistics Database Backup\n";
            echo "-- Database: {$databaseName}\n";
            echo "-- Generated At: " . date('Y-m-d H:i:s') . "\n";
            echo "-- ============================================================\n\n";
            echo "SET FOREIGN_KEY_CHECKS=0;\n";
            echo "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            echo "SET time_zone = \"+00:00\";\n\n";

            // Ambil seluruh daftar tabel
            $tablesQuery = $pdo->query('SHOW TABLES');
            $tables = $tablesQuery->fetchAll(\PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                echo "-- ------------------------------------------------------------\n";
                echo "-- Struktur Tabel untuk `{$table}`\n";
                echo "-- ------------------------------------------------------------\n";
                echo "DROP TABLE IF EXISTS `{$table}`;\n";

                $createTableQuery = $pdo->query("SHOW CREATE TABLE `{$table}`");
                $createTableRow = $createTableQuery->fetch(\PDO::FETCH_NUM);
                echo $createTableRow[1] . ";\n\n";

                // Data isi tabel
                $rowsQuery = $pdo->query("SELECT * FROM `{$table}`");
                $rows = $rowsQuery->fetchAll(\PDO::FETCH_ASSOC);

                if (!empty($rows)) {
                    echo "-- Dumping data untuk tabel `{$table}`\n";
                    foreach ($rows as $row) {
                        $columns = array_map(function ($col) {
                            return "`" . str_replace("`", "``", $col) . "`";
                        }, array_keys($row));

                        $values = array_map(function ($val) use ($pdo) {
                            if (is_null($val)) {
                                return 'NULL';
                            }
                            return $pdo->quote($val);
                        }, array_values($row));

                        echo "INSERT INTO `{$table}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n";
                    }
                    echo "\n";
                }
            }

            echo "SET FOREIGN_KEY_CHECKS=1;\n";
            echo "-- Selesai diekspor pada " . date('Y-m-d H:i:s') . "\n";
        }, $filename, [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Menu 5: Tambah Staf / Manajemen Pegawai
     */
    public function staff(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $counts = [
            'total' => User::count(),
            'cs' => User::where('role', 'cs')->count(),
            'admin' => User::where('role', 'admin')->count(),
            'manager' => User::where('role', 'manager')->count(),
            'active' => User::where('is_active', true)->count(),
        ];

        return view('manager.staff', compact('users', 'counts'));
    }

    /**
     * Daftarkan Pegawai Baru
     */
    public function storeStaff(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:150|unique:users,email',
            'role' => 'required|in:cs,admin,manager',
            'password' => 'required|string|min:8',
        ], [
            'username.unique' => 'Username ini sudah digunakan oleh pegawai lain.',
            'email.unique' => 'Email ini sudah terdaftar di sistem.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
        ]);

        User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'role' => $request->role,
            'password' => Hash::make($request->password),
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Akun pegawai '{$request->name}' ({$request->role}) berhasil didaftarkan!");
    }

    /**
     * Aktifkan / Nonaktifkan Status Akun Pegawai
     */
    public function toggleStaffStatus(Request $request, $id)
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
     * Reset Password Pegawai ke Default atau Baru
     */
    public function resetStaffPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $newPass = $request->input('new_password', 'password123');
        $user->password = Hash::make($newPass);
        $user->save();

        return redirect()->back()->with('success', "Password akun '{$user->name}' berhasil di-reset menjadi: {$newPass}");
    }

    /**
     * Hapus Akun Pegawai
     */
    public function destroyStaff($id)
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
     * Menu 6: Ganti Password Manager
     */
    public function password()
    {
        return view('manager.password');
    }

    /**
     * Proses Pembaruan Password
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

        return redirect()->back()->with('success', 'Password akun Manager berhasil diperbarui!');
    }

    /**
     * Helper Query untuk Laporan & Export CSV
     */
    private function buildReportQuery(Request $request)
    {
        $query = Shipment::with(['payment', 'items'])->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('no_resi', 'like', "%{$search}%")
                  ->orWhere('pengirim_nama', 'like', "%{$search}%")
                  ->orWhere('penerima_nama', 'like', "%{$search}%")
                  ->orWhere('kota_asal', 'like', "%{$search}%")
                  ->orWhere('kota_tujuan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('moda') && $request->moda !== 'Semua') {
            $query->where('moda_layanan', $request->moda);
        }

        if ($request->filled('status') && $request->status !== 'Semua') {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('tanggal_rencana', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('tanggal_rencana', '<=', $request->end_date);
        }

        return $query;
    }

    /**
     * Menu 4: Konfirmasi & Persetujuan Perubahan Data (Manager Final Approval)
     */
    public function approvals(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = ChangeRequest::with(['shipment.items', 'shipment.payment', 'requester', 'reviewer', 'approver']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        // Tampilkan pending_manager di urutan paling atas
        $approvals = $query->orderByRaw("CASE WHEN status = 'pending_manager' THEN 1 WHEN status = 'pending_admin' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $pendingManagerCount = ChangeRequest::where('status', 'pending_manager')->count();
        $pendingAdminCount = ChangeRequest::where('status', 'pending_admin')->count();
        $approvedCount = ChangeRequest::where('status', 'approved')->count();
        $rejectedCount = ChangeRequest::where('status', 'rejected')->count();

        return view('manager.approvals.index', compact(
            'approvals', 'pendingManagerCount', 'pendingAdminCount', 'approvedCount', 'rejectedCount', 'status'
        ));
    }

    /**
     * Setujui Perubahan Data / Pembatalan oleh Manager
     */
    public function approveChangeRequest(Request $request, $id)
    {
        $changeRequest = ChangeRequest::with(['shipment.payment'])->findOrFail($id);

        $managerId = Auth::id() ?? session('auth_user.id');
        if (!$managerId) {
            $defaultManager = User::where('role', 'manager')->first() ?: User::firstOrCreate(
                ['email' => 'manager@dtslogistics.co.id'],
                ['username' => 'manager_hendra', 'name' => 'Hendra Gunawan', 'password' => Hash::make('password123'), 'role' => 'manager', 'is_active' => true]
            );
            $managerId = $defaultManager->id;
        }

        DB::beginTransaction();
        try {
            if ($changeRequest->cs_request_type === 'delete') {
                $resi = $changeRequest->shipment ? $changeRequest->shipment->no_resi : 'Unknown';
                if ($changeRequest->shipment) {
                    $changeRequest->shipment->delete();
                }

                $changeRequest->update([
                    'approved_by_manager' => $managerId,
                    'manager_notes' => $request->manager_notes ?: 'Disetujui untuk pembatalan kargo.',
                    'status' => 'approved',
                ]);
            } else {
                // Terapkan proposed_data ke tabel shipments
                $proposed = $changeRequest->proposed_data;
                if ($proposed && is_array($proposed) && $changeRequest->shipment) {
                    $changeRequest->shipment->update($proposed);

                    // Update payment jika tarif berubah
                    if (isset($proposed['total_tarif']) && $changeRequest->shipment->payment) {
                        $changeRequest->shipment->payment->update([
                            'jumlah' => $proposed['total_tarif']
                        ]);
                    }

                    // Catat log audit ke shipment_history
                    ShipmentHistory::create([
                        'shipment_id' => $changeRequest->shipment_id,
                        'status' => 'Perubahan Data Disetujui Manager',
                        'lokasi' => 'Head Office Batam',
                        'keterangan' => 'Manager menyetujui tiket #' . $changeRequest->id . ': ' . ($request->manager_notes ?: 'Perubahan data diterapkan ke database operasional.'),
                        'updated_by' => session('auth_user.name', 'General Manager'),
                    ]);
                }

                $changeRequest->update([
                    'approved_by_manager' => $managerId,
                    'manager_notes' => $request->manager_notes ?: 'Disetujui dan diterapkan.',
                    'status' => 'approved',
                ]);
            }

            DB::commit();

            return redirect()->route('dashboard.manager.approvals')
                ->with('success', 'Pengajuan perubahan data tiket #' . $changeRequest->id . ' berhasil disetujui & diterapkan ke database!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menerapkan persetujuan: ' . $e->getMessage());
        }
    }

    /**
     * Tolak Pengajuan Perubahan oleh Manager
     */
    public function rejectChangeRequest(Request $request, $id)
    {
        $request->validate([
            'manager_notes' => 'required|string|max:1000',
        ]);

        $changeRequest = ChangeRequest::with('shipment')->findOrFail($id);

        $managerId = Auth::id() ?? session('auth_user.id');
        if (!$managerId) {
            $defaultManager = User::where('role', 'manager')->first() ?: User::firstOrCreate(
                ['email' => 'manager@dtslogistics.co.id'],
                ['username' => 'manager_hendra', 'name' => 'Hendra Gunawan', 'password' => Hash::make('password123'), 'role' => 'manager', 'is_active' => true]
            );
            $managerId = $defaultManager->id;
        }

        $changeRequest->update([
            'approved_by_manager' => $managerId,
            'manager_notes' => $request->manager_notes,
            'status' => 'rejected',
        ]);

        if ($changeRequest->shipment) {
            ShipmentHistory::create([
                'shipment_id' => $changeRequest->shipment_id,
                'status' => 'Pengajuan Ditolak Manager',
                'lokasi' => 'Head Office Batam',
                'keterangan' => 'Tiket #' . $changeRequest->id . ' ditolak: ' . $request->manager_notes,
                'updated_by' => session('auth_user.name', 'General Manager'),
            ]);
        }

        return redirect()->route('dashboard.manager.approvals')
            ->with('info', 'Pengajuan perubahan tiket #' . $changeRequest->id . ' telah ditolak dengan catatan alasan resmi.');
    }
}
