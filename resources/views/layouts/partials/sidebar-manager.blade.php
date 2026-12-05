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

    <!-- Laporan (Dropdown 2 Sub-menu) -->
    @php
        $isReportActive = request()->routeIs('dashboard.manager.reports*', 'dashboard.manager.financial-report*');
    @endphp
    <div x-data="{ open: {{ $isReportActive ? 'true' : 'false' }} }" class="space-y-1">
        <button type="button"
                @click="open = !open"
                class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors cursor-pointer {{ $isReportActive ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <div class="flex items-center gap-3">
                <i data-lucide="clipboard-list" class="w-4 h-4 {{ $isReportActive ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                <span>Laporan</span>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
        </button>

        <div x-show="open" x-cloak class="ml-4 pl-3 border-l border-slate-200 space-y-1">
            <!-- Sub-menu 1: Laporan Pengiriman -->
            <a href="{{ route('dashboard.manager.reports') }}"
               class="flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.reports*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <i data-lucide="clipboard-list" class="w-3.5 h-3.5 {{ request()->routeIs('dashboard.manager.reports*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                <span>Laporan Pengiriman</span>
            </a>

            <!-- Sub-menu 2: Laporan Transaksi -->
            <a href="{{ route('dashboard.manager.financial-report') }}"
               class="flex items-center gap-2.5 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.financial-report*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 {{ request()->routeIs('dashboard.manager.financial-report*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                <span>Laporan Transaksi</span>
            </a>
        </div>
    </div>

    <!-- Keuangan & Invoice -->
    <a href="{{ route('dashboard.manager.finance') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.finance*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="receipt" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.finance*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Keuangan</span>
    </a>

    <!-- Lacak Resi -->
    <a href="{{ route('dashboard.manager.tracking') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.tracking*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="navigation" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.tracking*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Lacak Resi</span>
    </a>

    <!-- Kinerja Layanan -->
    <a href="{{ route('dashboard.manager.performance') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.performance*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="trending-up" class="w-4 h-4 {{ request()->routeIs('dashboard.manager.performance*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
        <span>Kinerja Layanan</span>
    </a>

    <!-- Kelola Persetujuan (Dropdown 3 Sub-menu) -->
    @php
        $isApprovalActive = request()->routeIs('dashboard.manager.approvals*', 'dashboard.manager.invoice-approvals*', 'dashboard.manager.customer-approvals*');
        $totalApprovalPending = ($mgrPendingCount ?? 0) + ($mgrPendingInvoiceCount ?? 0) + ($mgrPendingCustomerCount ?? 0);
    @endphp
    <div x-data="{ open: {{ $isApprovalActive ? 'true' : 'false' }} }" class="space-y-1">
        <button type="button"
                @click="open = !open"
                class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors cursor-pointer {{ $isApprovalActive ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <div class="flex items-center gap-3">
                <i data-lucide="shield-check" class="w-4 h-4 {{ $isApprovalActive ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                <span>Kelola Persetujuan</span>
            </div>
            <div class="flex items-center gap-1.5">
                @if($totalApprovalPending > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500 text-white animate-pulse">
                        {{ $totalApprovalPending }}
                    </span>
                @endif
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
            </div>
        </button>

        <div x-show="open" x-cloak class="ml-4 pl-3 border-l border-slate-200 space-y-1">
            <!-- Sub-menu 1: Persetujuan Perubahan -->
            <a href="{{ route('dashboard.manager.approvals') }}"
               class="flex items-center justify-between px-3 py-1.5 text-xs font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.approvals*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="git-pull-request" class="w-3.5 h-3.5 {{ request()->routeIs('dashboard.manager.approvals*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                    <span>Persetujuan Perubahan</span>
                </div>
                @if($mgrPendingCount > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-500 text-white">
                        {{ $mgrPendingCount }}
                    </span>
                @endif
            </a>

            <!-- Sub-menu 2: Persetujuan Invoice -->
            <a href="{{ route('dashboard.manager.invoice-approvals') }}"
               class="flex items-center justify-between px-3 py-1.5 text-xs font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.invoice-approvals*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="file-check" class="w-3.5 h-3.5 {{ request()->routeIs('dashboard.manager.invoice-approvals*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                    <span>Persetujuan Invoice</span>
                </div>
                @if($mgrPendingInvoiceCount > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white">
                        {{ $mgrPendingInvoiceCount }}
                    </span>
                @endif
            </a>

            <!-- Sub-menu 3: Persetujuan Pelanggan -->
            <a href="{{ route('dashboard.manager.customer-approvals') }}"
               class="flex items-center justify-between px-3 py-1.5 text-xs font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.manager.customer-approvals*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="user-check" class="w-3.5 h-3.5 {{ request()->routeIs('dashboard.manager.customer-approvals*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                    <span>Persetujuan Pelanggan</span>
                </div>
                @if($mgrPendingCustomerCount > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white">
                        {{ $mgrPendingCustomerCount }}
                    </span>
                @endif
            </a>
        </div>
    </div>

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
