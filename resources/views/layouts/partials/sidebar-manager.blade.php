{{-- Sidebar Navigation: General Manager --}}
@php
    $managerBadges = session('manager_sidebar_badges');
    $managerBadgesAt = (int) session('manager_sidebar_badges_at', 0);
    if (!is_array($managerBadges) || (time() - $managerBadgesAt) > 60) {
        $row = \Illuminate\Support\Facades\DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM change_requests WHERE status = 'pending_manager') AS changes_pending,
                (SELECT COUNT(*) FROM shipments WHERE invoice_status = 'pending_manager') AS invoice_pending,
                (SELECT COUNT(*) FROM users WHERE role IN ('customer', 'pelanggan') AND status = 'pending_manager') AS customers_pending
        ");
        $managerBadges = [
            'changes_pending'   => (int) ($row->changes_pending ?? 0),
            'invoice_pending'   => (int) ($row->invoice_pending ?? 0),
            'customers_pending' => (int) ($row->customers_pending ?? 0),
        ];
        session([
            'manager_sidebar_badges'    => $managerBadges,
            'manager_sidebar_badges_at' => time(),
        ]);
    }
    $mgrPendingCount = $managerBadges['changes_pending'] ?? 0;
    $mgrPendingInvoiceCount = $managerBadges['invoice_pending'] ?? 0;
    $mgrPendingCustomerCount = $managerBadges['customers_pending'] ?? 0;
@endphp
<nav class="space-y-1">
    <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Eksekutif & Analitik
    </div>

    <!-- Overview -->
    <a href="{{ route('dashboard.manager') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager') && !request()->routeIs('dashboard.manager.*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="bar-chart-3" class="w-4 h-4 {{ request()->routeIs('dashboard.manager') && !request()->routeIs('dashboard.manager.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Overview</span>
    </a>

    <!-- Laporan Pengiriman -->
    <a href="{{ route('dashboard.manager.reports') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.reports*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="clipboard-list" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.reports*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Laporan Pengiriman</span>
    </a>

    <!-- Laporan Total Transaksi & Penagihan -->
    <a href="{{ route('dashboard.manager.financial-report') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.financial-report*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="file-spreadsheet" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.financial-report*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Laporan Transaksi</span>
    </a>

    <!-- Kinerja Layanan -->
    <a href="{{ route('dashboard.manager.performance') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.performance*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="trending-up" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.performance*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Kinerja Layanan</span>
    </a>

    <!-- Konfirmasi & Persetujuan Perubahan Data -->
    <a href="{{ route('dashboard.manager.approvals') }}"
       class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.approvals*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="shield-check" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.approvals*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
            <span>Persetujuan Perubahan</span>
        </div>
        @if($mgrPendingCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500 text-white animate-pulse">
                {{ $mgrPendingCount }}
            </span>
        @endif
    </a>

    <!-- Persetujuan Dokumen Invoice -->
    <a href="{{ route('dashboard.manager.invoice-approvals') }}"
       class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.invoice-approvals*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="file-check" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.invoice-approvals*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
            <span>Persetujuan Invoice</span>
        </div>
        @if($mgrPendingInvoiceCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white animate-pulse">
                {{ $mgrPendingInvoiceCount }}
            </span>
        @endif
    </a>

    <!-- Persetujuan Akun Pelanggan -->
    <a href="{{ route('dashboard.manager.customer-approvals') }}"
       class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.customer-approvals*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="user-check" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.customer-approvals*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
            <span>Persetujuan Pelanggan</span>
        </div>
        @if($mgrPendingCustomerCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white animate-pulse">
                {{ $mgrPendingCustomerCount }}
            </span>
        @endif
    </a>

    <div class="pt-4 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Administrasi Sistem
    </div>

    <!-- Backup Database -->
    <a href="{{ route('dashboard.manager.backup') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.backup*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="database" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.backup*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Backup Database</span>
    </a>

    <!-- Tambah Staf -->
    <a href="{{ route('dashboard.manager.staff') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.staff*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="user-plus" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.staff*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Tambah Staf</span>
    </a>

    <!-- Ganti Password -->
    <a href="{{ route('dashboard.manager.password') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.password*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="key-round" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.password*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Ganti Password</span>
    </a>
</nav>
