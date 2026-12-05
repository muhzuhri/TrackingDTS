{{-- Sidebar Navigation: Customer Service (CS) --}}
@php
    $csBadges = session('cs_sidebar_badges');
    $csBadgesAt = (int) session('cs_sidebar_badges_at', 0);
    if (!is_array($csBadges) || (time() - $csBadgesAt) > 60) {
        $row = \Illuminate\Support\Facades\DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM customer_orders WHERE status = 'menunggu_cs') AS orders_pending,
                (SELECT COUNT(*) FROM users WHERE role IN ('customer', 'pelanggan') AND status = 'pending') AS customers_pending,
                (SELECT COUNT(*) FROM change_requests WHERE status IN ('pending_admin', 'pending_manager')) AS changes_pending
        ");
        $csBadges = [
            'orders_pending'    => (int) ($row->orders_pending ?? 0),
            'customers_pending' => (int) ($row->customers_pending ?? 0),
            'changes_pending'   => (int) ($row->changes_pending ?? 0),
        ];
        session([
            'cs_sidebar_badges'    => $csBadges,
            'cs_sidebar_badges_at' => time(),
        ]);
    }
    $csCustomerOrdersPending = $csBadges['orders_pending'] ?? 0;
    $csPendingCustomerCount = $csBadges['customers_pending'] ?? 0;
    $csPendingCount = $csBadges['changes_pending'] ?? 0;
@endphp
<nav class="space-y-1">
    <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Operasional CS
    </div>

    <!-- 1. Dashboard -->
    <a href="{{ route('dashboard.cs') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs') && !request()->routeIs('dashboard.cs.*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="layout-dashboard" class="w-4 h-4 {{ request()->routeIs('dashboard.cs') && !request()->routeIs('dashboard.cs.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Dashboard</span>
    </a>

    <!-- 2. Input Booking Baru -->
    <a href="{{ route('dashboard.cs.booking.create') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs.booking*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="plus-circle" class="w-4 h-4 {{ request()->routeIs('dashboard.cs.booking*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Input Booking Baru</span>
    </a>

    <!-- 3. Lacak Resi -->
    <a href="{{ route('dashboard.cs.tracking') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs.tracking*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="search" class="w-4 h-4 {{ request()->routeIs('dashboard.cs.tracking*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Lacak Resi</span>
    </a>

    <!-- 4. Data Pengiriman -->
    <a href="{{ route('dashboard.cs.shipments') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs.shipments*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="package" class="w-4 h-4 {{ request()->routeIs('dashboard.cs.shipments*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Data Pengiriman</span>
    </a>

    <!-- 5. Pengajuan Perubahan Data -->
    <a href="{{ route('dashboard.cs.change-requests') }}"
       class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs.change-requests*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="git-pull-request" class="w-4 h-4 {{ request()->routeIs('dashboard.cs.change-requests*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
            <span>Pengajuan Perubahan</span>
        </div>
        {{-- Badge dari session/single-query --}}
        @if($csPendingCount > 0)
            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-800">
                {{ $csPendingCount }}
            </span>
        @endif
    </a>

    <!-- Pelanggan (Dropdown 2 Sub-menu) -->
    @php
        $isCsCustomerActive = request()->routeIs('dashboard.cs.customer-orders*', 'dashboard.cs.customer-approvals*');
        $totalCsCustomerPending = ($csCustomerOrdersPending ?? 0) + ($csPendingCustomerCount ?? 0);
    @endphp
    <div x-data="{ open: {{ $isCsCustomerActive ? 'true' : 'false' }} }" class="space-y-1">
        <button type="button"
                @click="open = !open"
                class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors cursor-pointer {{ $isCsCustomerActive ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <div class="flex items-center gap-3">
                <i data-lucide="users" class="w-4 h-4 {{ $isCsCustomerActive ? 'text-blue-600' : 'text-slate-400' }}"></i>
                <span>Pelanggan</span>
            </div>
            <div class="flex items-center gap-1.5">
                @if($totalCsCustomerPending > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white animate-pulse">
                        {{ $totalCsCustomerPending }}
                    </span>
                @endif
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
            </div>
        </button>

        <div x-show="open" x-cloak class="ml-4 pl-3 border-l border-slate-200 space-y-1">
            <!-- Sub-menu 1: Pengajuan Pelanggan -->
            <a href="{{ route('dashboard.cs.customer-orders') }}"
               class="flex items-center justify-between px-3 py-1.5 text-xs font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs.customer-orders*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="inbox" class="w-3.5 h-3.5 {{ request()->routeIs('dashboard.cs.customer-orders*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                    <span>Pengajuan Pelanggan</span>
                </div>
                @if($csCustomerOrdersPending > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white">
                        {{ $csCustomerOrdersPending }}
                    </span>
                @endif
            </a>

            <!-- Sub-menu 2: Persetujuan Pelanggan -->
            <a href="{{ route('dashboard.cs.customer-approvals') }}"
               class="flex items-center justify-between px-3 py-1.5 text-xs font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs.customer-approvals*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="user-check" class="w-3.5 h-3.5 {{ request()->routeIs('dashboard.cs.customer-approvals*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                    <span>Persetujuan Pelanggan</span>
                </div>
                @if($csPendingCustomerCount > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white">
                        {{ $csPendingCustomerCount }}
                    </span>
                @endif
            </a>
        </div>
    </div>

    

    

    <div class="pt-4 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Akun Saya
    </div>

    <!-- 6. Ganti Password -->
    <a href="{{ route('dashboard.cs.password') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.cs.password') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="key-round" class="w-4 h-4 {{ request()->routeIs('dashboard.cs.password') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Ganti Password</span>
    </a>
</nav>
