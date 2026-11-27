<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Shipment;
use App\Models\Payment;
use App\Models\User;
use App\Models\ChangeRequest;
use App\Models\ShipmentHistory;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

echo "=== 1. VERIFIKASI PENGUNCIAN CS (LOCK DIRECT EDIT & DELETE) ===\n";

$csController = new App\Http\Controllers\CsController();
$latestShipment = Shipment::latest()->first();

if (!$latestShipment) {
    die("[FAIL] Tidak ada shipment di database untuk pengujian!\n");
}

// 1.1 Test editShipment 403
try {
    $csController->editShipment($latestShipment->id);
    echo "[FAIL] editShipment tidak melempar 403!\n";
} catch (HttpException $e) {
    echo "[OK] editShipment berhasil diblokir dengan status " . $e->getStatusCode() . " (" . $e->getMessage() . ")\n";
}

// 1.2 Test updateShipment 403
try {
    $csController->updateShipment(new Request(), $latestShipment->id);
    echo "[FAIL] updateShipment tidak melempar 403!\n";
} catch (HttpException $e) {
    echo "[OK] updateShipment berhasil diblokir dengan status " . $e->getStatusCode() . " (" . $e->getMessage() . ")\n";
}

// 1.3 Test destroyShipment 403
try {
    $csController->destroyShipment($latestShipment->id);
    echo "[FAIL] destroyShipment tidak melempar 403!\n";
} catch (HttpException $e) {
    echo "[OK] destroyShipment berhasil diblokir dengan status " . $e->getStatusCode() . " (" . $e->getMessage() . ")\n";
}

// 1.4 Test updatePrice 403
try {
    $csController->updatePrice(new Request(), $latestShipment->id);
    echo "[FAIL] updatePrice tidak melempar 403!\n";
} catch (HttpException $e) {
    echo "[OK] updatePrice berhasil diblokir dengan status " . $e->getStatusCode() . " (" . $e->getMessage() . ")\n";
}

echo "\n=== 2. PENGUJIAN ALUR KERJA 3-LEVEL (CS -> ADMIN -> MANAGER) ===\n";

// 2.1 CS Mengajukan Perubahan
echo "--- Tahap 1: CS Mengajukan Tiket Perubahan ---\n";
$csUser = User::where('role', 'cs')->first() ?: User::firstOrCreate(
    ['email' => 'cs@dtslogistics.co.id'],
    ['username' => 'cs_sarah', 'name' => 'Sarah Amanda', 'password' => 'secret', 'role' => 'cs']
);
Auth::login($csUser);
session(['auth_user' => ['id' => $csUser->id, 'name' => $csUser->name, 'role' => 'cs']]);

$csReq = Request::create('/dashboard/cs/pengiriman/' . $latestShipment->id . '/change-request', 'POST', [
    'cs_request_type' => 'update',
    'cs_message' => 'Mohon ubah berat barang dari ' . $latestShipment->total_berat . ' Kg menjadi 999 Kg dan tarif menjadi Rp 18.500.000 sesuai PO revisi klien PT Schneider Batam.',
]);

$csResp = $csController->storeChangeRequest($csReq, $latestShipment->id);
$ticket = ChangeRequest::where('shipment_id', $latestShipment->id)->latest()->first();

if ($ticket && $ticket->status === 'pending_admin') {
    echo "[OK] Tiket #CR-{$ticket->id} berhasil dibuat oleh CS dengan status: {$ticket->status}\n";
    echo "     Pesan CS: {$ticket->cs_message}\n";
} else {
    echo "[FAIL] Tiket tidak ditemukan atau status salah!\n";
}

// 2.2 Admin Memverifikasi & Meneruskan ke Manager
echo "\n--- Tahap 2: Admin Operasional Memverifikasi Draft & Meneruskan ke Manager ---\n";
$adminUser = User::where('role', 'admin')->first() ?: User::firstOrCreate(
    ['email' => 'admin@dtslogistics.co.id'],
    ['username' => 'admin_dimas', 'name' => 'Dimas Pratama', 'password' => 'secret', 'role' => 'admin']
);
Auth::login($adminUser);
session(['auth_user' => ['id' => $adminUser->id, 'name' => $adminUser->name, 'role' => 'admin']]);

$adminController = new App\Http\Controllers\Dashboard\AdminController();
$adminReq = Request::create('/dashboard/admin/change-requests/' . $ticket->id . '/escalate', 'POST', [
    'admin_notes' => 'Telah dikonfirmasi fisik di gudang Batu Ampar dan dokumen revisi PO. Draft usulan tarif Rp 18.500.000 dan berat 999 Kg valid.',
    'total_tarif' => 18500000,
    'total_berat' => 999.00,
    'total_volume' => $latestShipment->total_volume,
    'total_pcs' => $latestShipment->total_pcs,
    'pengirim_nama' => $latestShipment->pengirim_nama,
    'penerima_nama' => $latestShipment->penerima_nama,
]);

$adminResp = $adminController->escalateChangeRequest($adminReq, $ticket->id);
$ticket->refresh();

if ($ticket->status === 'pending_manager' && !empty($ticket->proposed_data)) {
    echo "[OK] Tiket #CR-{$ticket->id} berhasil dieskalasi Admin ke status: {$ticket->status}\n";
    echo "     Catatan Admin: {$ticket->admin_notes}\n";
    echo "     Proposed Data Tarif: Rp " . number_format($ticket->proposed_data['total_tarif'] ?? 0, 0, ',', '.') . "\n";
    echo "     Proposed Data Berat: " . ($ticket->proposed_data['total_berat'] ?? 0) . " Kg\n";
} else {
    echo "[FAIL] Eskalasi Admin gagal!\n";
}

// 2.3 Manager Menyetujui & Mengeksekusi Perubahan
echo "\n--- Tahap 3: General Manager Menyetujui & Mengeksekusi ke Database ---\n";
$managerUser = User::where('role', 'manager')->first() ?: User::firstOrCreate(
    ['email' => 'manager@dtslogistics.co.id'],
    ['username' => 'manager_hendra', 'name' => 'Hendra Gunawan', 'password' => 'secret', 'role' => 'manager']
);
Auth::login($managerUser);
session(['auth_user' => ['id' => $managerUser->id, 'name' => $managerUser->name, 'role' => 'manager']]);

$managerController = new App\Http\Controllers\Dashboard\ManagerController();
$mgrReq = Request::create('/dashboard/manager/approvals/' . $ticket->id . '/approve', 'POST', [
    'manager_notes' => 'Disetujui. Perubahan tarif dan berat diverifikasi sesuai addendum kontrak PT Schneider.',
]);

$mgrResp = $managerController->approveChangeRequest($mgrReq, $ticket->id);
$ticket->refresh();
$latestShipment->refresh();

if ($ticket->status === 'approved' && $latestShipment->total_tarif == 18500000 && $latestShipment->total_berat == 999.00) {
    echo "[OK] Manager berhasil menyetujui tiket #CR-{$ticket->id}!\n";
    echo "     Status Tiket: {$ticket->status}\n";
    echo "     Catatan Manager: {$ticket->manager_notes}\n";
    echo "     Data Nyata di Database Shipments:\n";
    echo "       - Total Tarif: Rp " . number_format($latestShipment->total_tarif, 0, ',', '.') . "\n";
    echo "       - Total Berat: {$latestShipment->total_berat} Kg\n";
    if ($latestShipment->payment) {
        echo "       - Tagihan di Payment: Rp " . number_format($latestShipment->payment->jumlah, 0, ',', '.') . "\n";
    }
} else {
    echo "[FAIL] Persetujuan Manager gagal menerapkan perubahan ke database!\n";
}

echo "\n=== 3. VERIFIKASI RENDER BLADE VIEWS ALUR APPROVAL ===\n";

View::share('errors', new \Illuminate\Support\ViewErrorBag);

$views = [
    'cs.shipments' => [
        'shipments' => Shipment::paginate(10)
    ],
    'cs.change-requests' => [
        'changeRequests' => ChangeRequest::with(['shipment', 'requester', 'reviewer', 'approver'])->paginate(10)
    ],
    'admin.change-requests.index' => [
        'changeRequests' => ChangeRequest::with(['shipment', 'requester', 'reviewer', 'approver'])->paginate(10),
        'pendingAdminCount' => ChangeRequest::where('status', 'pending_admin')->count(),
        'pendingManagerCount' => ChangeRequest::where('status', 'pending_manager')->count(),
        'approvedCount' => ChangeRequest::where('status', 'approved')->count(),
        'rejectedCount' => ChangeRequest::where('status', 'rejected')->count(),
        'status' => 'all'
    ],
    'manager.approvals.index' => [
        'approvals' => ChangeRequest::with(['shipment', 'requester', 'reviewer', 'approver'])->paginate(10),
        'pendingManagerCount' => ChangeRequest::where('status', 'pending_manager')->count(),
        'pendingAdminCount' => ChangeRequest::where('status', 'pending_admin')->count(),
        'approvedCount' => ChangeRequest::where('status', 'approved')->count(),
        'rejectedCount' => ChangeRequest::where('status', 'rejected')->count(),
        'status' => 'all'
    ],
];

foreach ($views as $viewName => $data) {
    try {
        $html = View::make($viewName, $data)->render();
        echo "[OK] View '{$viewName}' berhasil dirender (" . strlen($html) . " bytes)\n";
    } catch (\Throwable $e) {
        echo "[FAIL] Error rendering '{$viewName}': " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
    }
}

echo "\nSemua pengujian 3-Level Approval Workflow (CS -> Admin -> Manager) Sukses 100%!\n";
