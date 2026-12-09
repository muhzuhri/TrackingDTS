<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CsController;
use App\Http\Controllers\DocumentPrintController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - PT Dinamik Transindo Solusi (DTS) Batam
|--------------------------------------------------------------------------
*/

// 1. Halaman Publik Multi-Halaman
Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::get('/tentang', [PublicController::class, 'about'])->name('public.about');
Route::get('/layanan', [PublicController::class, 'services'])->name('public.services');
Route::get('/cek-tarif', [PublicController::class, 'rates'])->name('public.rates');
Route::get('/kontak', [PublicController::class, 'contact'])->name('public.contact');
Route::get('/lacak-resi', [PublicController::class, 'tracking'])
    ->middleware('throttle:public-tracking')
    ->name('public.tracking');
Route::post('/api/tracking/cache-route', [PublicController::class, 'cacheRoute'])
    ->middleware('throttle:60,1')
    ->name('public.tracking.cacheRoute');

// Alias untuk kompatibilitas tautan lama jika ada
Route::redirect('/public', '/')->name('public.index');

// 2. Otentikasi Pegawai & Pelanggan
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login.post');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:register')
    ->name('register.post');
if (app()->environment(['local', 'testing'])) {
    Route::get('/login/demo/{role}', [AuthController::class, 'demoLogin'])->name('login.demo');
}
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// 3. Modul Customer Service (CS)
Route::middleware(['auth', 'role:cs'])->prefix('dashboard/cs')->name('dashboard.cs')->group(function () {
    // Menu 1: Dashboard
    Route::get('/', [CsController::class, 'index'])->name('');

    // Menu 2: Input Booking Baru
    Route::get('/booking/create', [CsController::class, 'createBooking'])->name('.booking.create');
    Route::post('/booking', [CsController::class, 'storeBooking'])->name('.booking.store');
    Route::get('/booking', fn () => redirect()->route('dashboard.cs.booking.create'))->name('.booking');

    // Menu: Pengajuan dari Pelanggan
    Route::get('/customer-orders', [CsController::class, 'customerOrders'])->name('.customer-orders');
    Route::post('/customer-orders/{id}/request-revision', [CsController::class, 'requestOrderRevision'])->name('.customer-orders.request-revision');
    Route::get('/pengajuan-pelanggan', fn () => redirect()->route('dashboard.cs.customer-orders'))->name('.pengajuan-pelanggan');

    // Menu: Verifikasi & Pengajuan Akun Pelanggan (CS Review & Ajukan ke Manager)
    Route::get('/customer-approvals', [CsController::class, 'customerApprovals'])->name('.customer-approvals');
    Route::post('/customer-approvals/{id}/forward', [CsController::class, 'forwardCustomerToManager'])->name('.customer-approvals.forward');
    Route::post('/customer-approvals/{id}/reject', [CsController::class, 'rejectCustomerByCs'])->name('.customer-approvals.reject');

    // Menu 3: Lacak Resi
    Route::get('/lacak', [CsController::class, 'tracking'])->name('.tracking');
    Route::post('/lacak/{id}/checkpoint', [CsController::class, 'storeCheckpoint'])->name('.tracking.checkpoint');
    Route::get('/tracking', fn () => redirect()->route('dashboard.cs.tracking'))->name('.tracking.alias');

    // Menu 4: Data Pengiriman
    Route::get('/pengiriman', [CsController::class, 'shipments'])->name('.shipments');
    Route::get('/shipments', fn () => redirect()->route('dashboard.cs.shipments'))->name('.shipments.alias');
    Route::get('/pengiriman/{id}/edit', [CsController::class, 'editShipment'])->name('.edit');
    Route::put('/pengiriman/{id}', [CsController::class, 'updateShipment'])->name('.update');
    Route::delete('/pengiriman/{id}', [CsController::class, 'destroyShipment'])->name('.destroy');
    Route::put('/pengiriman/{id}/price', [CsController::class, 'updatePrice'])->name('.updatePrice');

    // Menu 5: Pengajuan Perubahan Data (3-Level Approval Workflow)
    Route::post('/pengiriman/{id}/change-request', [CsController::class, 'storeChangeRequest'])->name('.change-request.store');
    Route::get('/change-requests', [CsController::class, 'changeRequests'])->name('.change-requests');
    Route::get('/pengajuan', fn () => redirect()->route('dashboard.cs.change-requests'))->name('.pengajuan');

    // Menu 6: Ganti Password (ProfileController Terpadu)
    Route::get('/password', [ProfileController::class, 'edit'])->name('.password');
    Route::put('/password', [ProfileController::class, 'update'])->middleware('throttle:password-update')->name('.password.update');
});

// Dokumen Kepabeanan Privat (Hanya Pegawai Aktif Terotentikasi)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard/documents/{document}/download', [AdminController::class, 'downloadDocument'])->name('dashboard.documents.download');
    Route::get('/dashboard/documents/{document}/preview', [AdminController::class, 'previewDocument'])->name('dashboard.documents.preview');
});

// Halaman Cetak Surat Jalan, Commercial Invoice & Lembar Kepabeanan
Route::middleware('auth')->group(function () {
    Route::get('/print/resi/{id}', [DocumentPrintController::class, 'printResi'])->name('print.resi');
    Route::get('/print/invoice/{id}', [DocumentPrintController::class, 'printInvoice'])->name('print.invoice');
    Route::get('/print/customs/{id}', [DocumentPrintController::class, 'printCustoms'])->name('print.customs');
});

// 4. Dashboard Admin Operasional & Bea Cukai
Route::middleware(['auth', 'role:admin'])->prefix('dashboard/admin')->name('dashboard.admin')->group(function () {
    // Menu 1: Dashboard
    Route::get('/', [AdminController::class, 'index'])->name('');

    // Menu 2: Semua Pengiriman & Operasional
    Route::get('/shipments', [AdminController::class, 'shipments'])->name('.shipments');
    Route::get('/pengiriman', fn () => redirect()->route('dashboard.admin.shipments'))->name('.pengiriman');
    Route::put('/shipments/{id}/status', [AdminController::class, 'updateStatus'])->name('.shipments.updateStatus');
    Route::put('/pengiriman/{id}/status', [AdminController::class, 'updateStatus'])->name('.pengiriman.status');
    Route::post('/shipments/{id}/rollback', [AdminController::class, 'rollbackStatus'])->name('.shipments.rollback');
    Route::post('/pengiriman/{id}/rollback', [AdminController::class, 'rollbackStatus'])->name('.pengiriman.rollback');

    // Menu 3: Manajemen Armada
    Route::get('/fleet', [AdminController::class, 'fleet'])->name('.fleet');
    Route::get('/armada', fn () => redirect()->route('dashboard.admin.fleet'))->name('.armada');
    Route::post('/fleet', [AdminController::class, 'storeFleet'])->name('.fleet.store');
    Route::post('/armada', [AdminController::class, 'storeFleet'])->name('.armada.store');
    Route::put('/fleet/{id}/status', [AdminController::class, 'updateFleetStatus'])->name('.fleet.updateStatus');
    Route::put('/armada/{id}/status', [AdminController::class, 'updateFleetStatus'])->name('.armada.status');
    Route::delete('/fleet/{id}', [AdminController::class, 'destroyFleet'])->name('.fleet.destroy');
    Route::delete('/armada/{id}', [AdminController::class, 'destroyFleet'])->name('.armada.destroy');

    // Menu 4: Dokumen & B/L
    Route::get('/documents', [AdminController::class, 'documents'])->name('.documents');
    Route::get('/dokumen', fn () => redirect()->route('dashboard.admin.documents'))->name('.dokumen');
    Route::post('/documents', [AdminController::class, 'storeDocument'])->name('.documents.store');
    Route::post('/dokumen', [AdminController::class, 'storeDocument'])->name('.dokumen.store');
    Route::delete('/documents/{id}', [AdminController::class, 'destroyDocument'])->name('.documents.destroy');
    Route::delete('/dokumen/{id}', [AdminController::class, 'destroyDocument'])->name('.dokumen.destroy');

    // Menu 5: Keuangan & Invoice
    Route::get('/finance', [AdminController::class, 'finance'])->name('.finance');
    Route::get('/keuangan', fn () => redirect()->route('dashboard.admin.finance'))->name('.keuangan');
    Route::put('/finance/{id}/status', [AdminController::class, 'updatePaymentStatus'])->name('.finance.updateStatus');
    Route::put('/keuangan/{id}/status', [AdminController::class, 'updatePaymentStatus'])->name('.keuangan.status');

    // Menu: Review & Verifikasi Dokumen Invoice (Approval Workflow)
    Route::get('/invoice-approvals', [AdminController::class, 'invoiceApprovals'])->name('.invoice-approvals');
    Route::post('/invoice-approvals/{id}/forward', [AdminController::class, 'forwardInvoiceToManager'])->name('.invoice-approvals.forward');
    Route::post('/invoice-approvals/{id}/reject', [AdminController::class, 'rejectInvoiceByAdmin'])->name('.invoice-approvals.reject');

    // Menu 6: Pengajuan Perubahan CS (Verifikasi & Eskalasi ke Manager)
    Route::get('/change-requests', [AdminController::class, 'changeRequests'])->name('.change-requests');
    Route::get('/change-requests/{id}/edit', [AdminController::class, 'editChangeRequest'])->name('.change-requests.edit');
    Route::get('/pengajuan', fn () => redirect()->route('dashboard.admin.change-requests'))->name('.pengajuan');
    Route::post('/change-requests/{id}/escalate', [AdminController::class, 'escalateChangeRequest'])->name('.change-requests.escalate');

    // Keuangan & Invoice (Dipindahkan ke Manager)
    Route::get('/finance', [AdminController::class, 'finance'])->name('.finance');
    Route::post('/finance/{id}/toggle', [AdminController::class, 'updatePaymentStatus'])->name('.finance.toggle');
    Route::match(['put', 'post'], '/finance/{id}/status', [AdminController::class, 'updatePaymentStatus'])->name('.finance.updateStatus');

    // Lacak Resi (Manager)
    Route::get('/lacak', [CsController::class, 'tracking'])->name('.tracking');

    // Menu 7: Ganti Password (ProfileController Terpadu)
    Route::get('/password', [ProfileController::class, 'edit'])->name('.password');
    Route::put('/password', [ProfileController::class, 'update'])->middleware('throttle:password-update')->name('.password.update');
});

// 6. Modul Pelanggan / Customer (B2B)
Route::middleware(['auth', 'role:customer'])->prefix('dashboard/customer')->name('dashboard.customer')->group(function () {
    Route::get('/', [\App\Http\Controllers\CustomerController::class, 'index'])->name('');
    Route::get('/orders', [\App\Http\Controllers\CustomerController::class, 'orders'])->name('.orders.index');
    Route::get('/orders/create', [\App\Http\Controllers\CustomerController::class, 'createOrder'])->name('.orders.create');
    Route::post('/orders', [\App\Http\Controllers\CustomerController::class, 'storeOrder'])->name('.orders.store');
    Route::get('/orders/{id}', [\App\Http\Controllers\CustomerController::class, 'showOrder'])->name('.orders.show');
    Route::get('/orders/{id}/edit', [\App\Http\Controllers\CustomerController::class, 'editOrder'])->name('.orders.edit');
    Route::put('/orders/{id}', [\App\Http\Controllers\CustomerController::class, 'updateOrder'])->name('.orders.update');
    Route::delete('/orders/{id}', [\App\Http\Controllers\CustomerController::class, 'destroyOrder'])->name('.orders.destroy');

    // Menu Khusus Lacak Barang Pelanggan
    Route::get('/tracking', [\App\Http\Controllers\CustomerController::class, 'tracking'])->name('.tracking');

    // Akses Cetak / Unduh Dokumen Resmi dengan validasi kepemilikan pelanggan
    Route::get('/orders/{id}/print/resi', [\App\Http\Controllers\CustomerController::class, 'printResi'])->name('.orders.print.resi');
    Route::get('/orders/{id}/print/invoice', [\App\Http\Controllers\CustomerController::class, 'printInvoice'])->name('.orders.print.invoice');

    // Ganti Password Pelanggan
    Route::get('/password', [ProfileController::class, 'edit'])->name('.password');
    Route::put('/password', [ProfileController::class, 'update'])->middleware('throttle:password-update')->name('.password.update');
});
Route::middleware(['auth', 'role:manager'])->prefix('dashboard/manager')->name('dashboard.manager')->group(function () {
    // Menu 1: Overview
    Route::get('/', [ManagerController::class, 'index'])->name('');

    // Menu 2: Laporan Pengiriman & Export
    Route::get('/reports', [ManagerController::class, 'reports'])->name('.reports');
    Route::get('/laporan', fn () => redirect()->route('dashboard.manager.reports'))->name('.laporan');
    Route::get('/reports/export-csv', [ManagerController::class, 'exportCsv'])->name('.reports.exportCsv');
    Route::get('/reports/pdf', [ManagerController::class, 'reportsPdf'])->name('.reports.pdf');
    Route::get('/laporan/export-csv', [ManagerController::class, 'exportCsv'])->name('.laporan.export-csv');
    Route::delete('/reports/{id}', [ManagerController::class, 'destroyShipment'])->name('.reports.destroy');
    Route::delete('/laporan/{id}', [ManagerController::class, 'destroyShipment'])->name('.laporan.destroy');

    // Menu Baru: Laporan Total Transaksi & Penagihan (PDF)
    Route::get('/financial-report', [ManagerController::class, 'financialReport'])->name('.financial-report');
    Route::get('/financial-report/pdf', [ManagerController::class, 'financialReportPdf'])->name('.financial-report.pdf');

    // Menu 3: Kinerja Layanan & Rute
    Route::get('/performance', [ManagerController::class, 'performance'])->name('.performance');
    Route::get('/kinerja', fn () => redirect()->route('dashboard.manager.performance'))->name('.kinerja');

    // Menu 4: Konfirmasi & Persetujuan Perubahan Data (Final Approval)
    Route::get('/approvals', [ManagerController::class, 'approvals'])->name('.approvals');
    Route::get('/persetujuan', fn () => redirect()->route('dashboard.manager.approvals'))->name('.persetujuan');
    Route::post('/approvals/{id}/approve', [ManagerController::class, 'approveChangeRequest'])->name('.approvals.approve');
    Route::post('/approvals/{id}/reject', [ManagerController::class, 'rejectChangeRequest'])->name('.approvals.reject');

    // Menu: Persetujuan Akhir Dokumen Invoice (Manager Approval)
    Route::get('/invoice-approvals', [ManagerController::class, 'invoiceApprovals'])->name('.invoice-approvals');
    Route::post('/invoice-approvals/{id}/approve', [ManagerController::class, 'approveInvoice'])->name('.invoice-approvals.approve');
    Route::post('/invoice-approvals/{id}/reject', [ManagerController::class, 'rejectInvoice'])->name('.invoice-approvals.reject');

    // Menu: Konfirmasi & Persetujuan Akhir Akun Pelanggan (Manager Final Approval)
    Route::get('/customer-approvals', [ManagerController::class, 'customerApprovals'])->name('.customer-approvals');
    Route::post('/customer-approvals/{id}/approve', [ManagerController::class, 'approveCustomer'])->name('.customer-approvals.approve');
    Route::post('/customer-approvals/{id}/reject', [ManagerController::class, 'rejectCustomer'])->name('.customer-approvals.reject');

    // Menu 5: Backup Database
    Route::get('/backup', [ManagerController::class, 'backup'])->name('.backup');
    Route::match(['get', 'post'], '/backup/download', [ManagerController::class, 'downloadSqlBackup'])->name('.backup.download');

    // Menu 6: Tambah Staf & Manajemen Pegawai
    Route::get('/staff', [ManagerController::class, 'staff'])->name('.staff');
    Route::get('/staf', fn () => redirect()->route('dashboard.manager.staff'))->name('.staf');
    Route::post('/staff', [ManagerController::class, 'storeStaff'])->name('.staff.store');
    Route::post('/staf', [ManagerController::class, 'storeStaff'])->name('.staf.store');
    Route::put('/staff/{id}/toggle-status', [ManagerController::class, 'toggleStaffStatus'])->name('.staff.toggleStatus');
    Route::put('/staf/{id}/toggle-status', [ManagerController::class, 'toggleStaffStatus'])->name('.staf.toggle-status');
    Route::put('/staff/{id}/reset-password', [ManagerController::class, 'resetStaffPassword'])->name('.staff.resetPassword');
    Route::put('/staf/{id}/reset-password', [ManagerController::class, 'resetStaffPassword'])->name('.staf.reset-password');
    Route::delete('/staff/{id}', [ManagerController::class, 'destroyStaff'])->name('.staff.destroy');
    Route::delete('/staf/{id}', [ManagerController::class, 'destroyStaff'])->name('.staf.destroy');

    // Keuangan & Invoice (Dipindahkan ke Manager)
    Route::get('/finance', [AdminController::class, 'finance'])->name('.finance');
    Route::post('/finance/{id}/toggle', [AdminController::class, 'updatePaymentStatus'])->name('.finance.toggle');
    Route::match(['put', 'post'], '/finance/{id}/status', [AdminController::class, 'updatePaymentStatus'])->name('.finance.updateStatus');

    // Lacak Resi (Manager)
    Route::get('/lacak', [CsController::class, 'tracking'])->name('.tracking');

    // Menu 7: Ganti Password (ProfileController Terpadu)
    Route::get('/password', [ProfileController::class, 'edit'])->name('.password');
    Route::put('/password', [ProfileController::class, 'update'])->middleware('throttle:password-update')->name('.password.update');
});
