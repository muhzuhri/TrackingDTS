{{-- Topbar Atas Putih --}}
<header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-20">
    <div class="flex items-center gap-4">
        <!-- Hamburger Button Mobile (Buka Sidebar) -->
        <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 border border-slate-200 transition-colors">
            <i data-lucide="menu" class="w-5 h-5"></i>
        </button>

        <!-- Page Heading & Subtitle -->
        <div>
            <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
                @yield('page_title', 'Dashboard Utama')
            </h1>
            <p class="text-xs text-slate-500 hidden sm:block">
                @yield('page_subtitle', 'Sistem Manajemen Logistik Terpadu PT Dinamik Transindo Solusi')
            </p>
        </div>
    </div>

    <!-- Right Controls: Profile Dropdown & Action Buttons -->
    <div class="flex items-center gap-3">
        
        <!-- Tombol Lihat Website Publik -->
        <a href="{{ route('public.home') }}" 
           target="_blank" 
           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg shadow-2xs transition-colors">
            <i data-lucide="external-link" class="w-3.5 h-3.5 text-slate-500"></i>
            <span class="hidden sm:inline">Web Publik</span>
        </a>

        <!-- Profil & Role Menu Dropdown (Alpine.js) -->
        <div class="relative" x-data="{ profileOpen: false }" @click.outside="profileOpen = false">
            <button @click="profileOpen = !profileOpen" 
                    type="button" 
                    class="flex items-center gap-2 p-1 sm:px-2.5 sm:py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 transition-colors">
                <div class="w-7 h-7 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-[11px] shadow-2xs">
                    {{ strtoupper(substr(session('auth_user.name', 'Sarah Amanda'), 0, 2)) }}
                </div>
                <div class="hidden sm:block text-left text-xs leading-tight">
                    <p class="font-bold text-slate-900 truncate max-w-[120px]">{{ session('auth_user.name', 'Sarah Amanda') }}</p>
                    <p class="text-[10px] text-slate-500 capitalize">{{ session('auth_user.role', 'Customer Service') }}</p>
                </div>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
            </button>

            <!-- Dropdown Menu Box -->
            <div x-show="profileOpen" 
                 x-cloak 
                 class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-slate-200 py-1.5 z-50 text-xs">
                
                <div class="px-4 py-2 border-b border-slate-100 bg-slate-50/70">
                    <p class="font-bold text-slate-900 truncate">{{ session('auth_user.name', 'Sarah Amanda') }}</p>
                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 uppercase">
                        {{ session('auth_user.role', 'CS') }}
                    </span>
                </div>

                @php
                    $topbarRole = session('auth_user.role', request()->segment(2) ?? 'cs');
                    $passwordRoute = match ($topbarRole) {
                        'admin' => route('dashboard.admin.password'),
                        'manager', 'manajer' => route('dashboard.manager.password'),
                        default => route('dashboard.cs.password'),
                    };
                @endphp
                <div class="py-1">
                    <a href="{{ $passwordRoute }}" class="flex items-center gap-2 px-4 py-2 text-slate-700 hover:bg-slate-50 transition-colors">
                        <i data-lucide="key-round" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span>Ubah Password Akun</span>
                    </a>
                </div>

                <!-- Pilihan Switch Aktor Praktis -->
                @if(Route::has('login.demo'))
                    <div class="border-t border-slate-100 py-1">
                        <span class="px-4 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Switch Aktor Testing:</span>
                        <a href="{{ route('login.demo', 'cs') }}" class="flex items-center justify-between px-4 py-1.5 text-slate-700 hover:bg-slate-50 {{ request()->is('dashboard/cs*') ? 'font-bold text-blue-600 bg-blue-50/50' : '' }}">
                            <span>Customer Service (CS)</span>
                            @if(request()->is('dashboard/cs*')) <i data-lucide="check" class="w-3 h-3 text-blue-600"></i> @endif
                        </a>
                        <a href="{{ route('login.demo', 'admin') }}" class="flex items-center justify-between px-4 py-1.5 text-slate-700 hover:bg-slate-50 {{ request()->is('dashboard/admin*') ? 'font-bold text-indigo-600 bg-indigo-50/50' : '' }}">
                            <span>Admin Ops & BC</span>
                            @if(request()->is('dashboard/admin*')) <i data-lucide="check" class="w-3 h-3 text-indigo-600"></i> @endif
                        </a>
                        <a href="{{ route('login.demo', 'manager') }}" class="flex items-center justify-between px-4 py-1.5 text-slate-700 hover:bg-slate-50 {{ request()->is('dashboard/manager*') ? 'font-bold text-emerald-600 bg-emerald-50/50' : '' }}">
                            <span>General Manager</span>
                            @if(request()->is('dashboard/manager*')) <i data-lucide="check" class="w-3 h-3 text-emerald-600"></i> @endif
                        </a>
                    </div>
                @endif

                <!-- Logout -->
                <div class="border-t border-slate-100 pt-1">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-rose-700 hover:bg-rose-50 transition-colors font-semibold">
                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                            <span>Keluar (Logout)</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</header>
