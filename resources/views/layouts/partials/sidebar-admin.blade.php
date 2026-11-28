{{-- Sidebar Navigation: Admin Operasional & Bea Cukai --}}
<nav class="space-y-1">
    <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Manajemen Operasional
    </div>

    <!-- Dashboard -->
    <a href="{{ route('dashboard.admin') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin') && !request()->routeIs('dashboard.admin.*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="layout-dashboard" class="w-4 h-4 {{ request()->routeIs('dashboard.admin') && !request()->routeIs('dashboard.admin.*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
        <span>Dashboard</span>
    </a>

    <!-- Semua Pengiriman -->
    <a href="{{ route('dashboard.admin.shipments') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.shipments*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="boxes" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.shipments*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
        <span>Semua Pengiriman</span>
    </a>

    <!-- Manajemen Armada -->
    <a href="{{ route('dashboard.admin.fleet') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.fleet*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="truck" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.fleet*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
        <span>Manajemen Armada</span>
    </a>

    <!-- Dokumen & B/L -->
    <a href="{{ route('dashboard.admin.documents') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.documents*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="file-text" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.documents*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
        <span>Dokumen & B/L</span>
    </a>

    <!-- Keuangan & Invoice -->
    <a href="{{ route('dashboard.admin.finance') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.finance*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="receipt" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.finance*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
        <span>Keuangan</span>
    </a>

    <!-- Verifikasi Dokumen Invoice -->
    <a href="{{ route('dashboard.admin.invoice-approvals') }}"
       class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.invoice-approvals*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="file-check-2" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.invoice-approvals*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
            <span>Verifikasi Invoice</span>
        </div>
        @php
            $adminPendingInvoiceCount = \App\Models\Shipment::where('invoice_status', 'pending_admin')->count();
        @endphp
        @if($adminPendingInvoiceCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white animate-pulse">
                {{ $adminPendingInvoiceCount }}
            </span>
        @endif
    </a>

    <!-- Pengajuan Perubahan CS -->
    <a href="{{ route('dashboard.admin.change-requests') }}"
       class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.change-requests*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="git-pull-request" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.change-requests*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
            <span>Pengajuan Perubahan</span>
        </div>
        @php
            $adminPendingCount = \App\Models\ChangeRequest::where('status', 'pending_admin')->count();
        @endphp
        @if($adminPendingCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white animate-pulse">
                {{ $adminPendingCount }}
            </span>
        @endif
    </a>

    <!-- Persetujuan Akun Pelanggan -->
    <a href="{{ route('dashboard.admin.customer-approvals') }}"
       class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.customer-approvals*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="user-check" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.customer-approvals*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
            <span>Persetujuan Pelanggan</span>
        </div>
        @php
            $pendingCustomerCount = \App\Models\User::whereIn('role', ['customer', 'pelanggan'])->where('status', 'pending')->count();
        @endphp
        @if($pendingCustomerCount > 0)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white animate-pulse">
                {{ $pendingCustomerCount }}
            </span>
        @endif
    </a>

    <div class="pt-4 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Keamanan Akun
    </div>

    <!-- Ganti Password -->
    <a href="{{ route('dashboard.admin.password') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.admin.password*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="key-round" class="w-4 h-4 {{ request()->routeIs('dashboard.admin.password*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
        <span>Ganti Password</span>
    </a>
</nav>
