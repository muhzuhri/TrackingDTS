{{-- Sidebar Navigation: Pelanggan (Customer B2B) --}}
<nav class="space-y-1">
    <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Menu Pelanggan
    </div>

    <!-- 1. Dashboard / Beranda Pesanan -->
    <a href="{{ route('dashboard.customer') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.customer') && !request()->routeIs('dashboard.customer.orders.*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="layout-dashboard" class="w-4 h-4 {{ request()->routeIs('dashboard.customer') && !request()->routeIs('dashboard.customer.orders.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Dashboard Pesanan</span>
    </a>

    <!-- 2. Daftar Pengajuan -->
    <a href="{{ route('dashboard.customer.orders.index') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.customer.orders.index', 'dashboard.customer.orders.show', 'dashboard.customer.orders.edit') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="clipboard-list" class="w-4 h-4 {{ request()->routeIs('dashboard.customer.orders.index', 'dashboard.customer.orders.show', 'dashboard.customer.orders.edit') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Daftar Pengajuan</span>
    </a>

    <!-- 3. Pengajuan Pengiriman Baru -->
    <a href="{{ route('dashboard.customer.orders.create') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.customer.orders.create') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="plus-circle" class="w-4 h-4 {{ request()->routeIs('dashboard.customer.orders.create') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Pengajuan Baru</span>
    </a>

    <!-- 3. Lacak Barang / Tracking Internal Pelanggan -->
    <a href="{{ route('dashboard.customer.tracking') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.customer.tracking*') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="navigation" class="w-4 h-4 {{ request()->routeIs('dashboard.customer.tracking*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Lacak Barang</span>
    </a>

    <div class="pt-4 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Akun Perusahaan
    </div>

    <!-- 3. Ganti Password -->
    <a href="{{ route('dashboard.customer.password') }}"
       class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard.customer.password') ? 'bg-slate-100 text-slate-900 font-semibold border-l-2 border-blue-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
        <i data-lucide="key-round" class="w-4 h-4 {{ request()->routeIs('dashboard.customer.password') ? 'text-blue-600' : 'text-slate-400' }}"></i>
        <span>Ganti Password</span>
    </a>
</nav>
