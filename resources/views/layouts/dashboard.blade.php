<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - PT DTS Batam</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen"
      x-data="{ sidebarOpen: false }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" 
         x-cloak
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden transition-opacity">
    </div>

    <!-- Sidebar Kiri: Lebar tetap w-64 (256px), Fixed Inset-y-0 Left-0 -->
    <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col justify-between transform transition-transform duration-200 ease-in-out -translate-x-full lg:translate-x-0"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        
        <!-- Sidebar Header: Logo & Branding -->
        <div>
            <div class="h-16 px-6 border-b border-slate-200 flex items-center justify-between">
                <a href="{{ route('public.home') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-dts.png') }}" alt="Logo DTS" class="w-8 h-8 object-contain">
                    <div>
                        <span class="text-base font-bold tracking-tight text-slate-900">DTS <span class="text-blue-600">LOGISTICS</span></span>
                        <p class="text-[10px] text-slate-500 font-semibold tracking-wider uppercase">Enterprise Portal</p>
                    </div>
                </a>

                <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Role Badge Banner -->
            @php
                $role = session('auth_user.role', request()->segment(2) ?? 'cs');
                $roleLabels = [
                    'cs' => ['label' => 'Customer Service', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
                    'admin' => ['label' => 'Admin Operasional & BC', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                    'manager' => ['label' => 'General Manager', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    'manajer' => ['label' => 'General Manager', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    'customer' => ['label' => 'Pelanggan / Mitra B2B', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
                    'pelanggan' => ['label' => 'Pelanggan / Mitra B2B', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
                ];
                $activeRoleInfo = $roleLabels[$role] ?? $roleLabels['cs'];
            @endphp
            <div class="px-6 py-3 border-b border-slate-100 bg-slate-50/70">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Aktor Aktif:</span>
                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded border {{ $activeRoleInfo['badge'] }}">
                        {{ $activeRoleInfo['label'] }}
                    </span>
                </div>
            </div>

            <!-- Navigation Links Berdasarkan Peran -->
            <div class="px-3 py-4">
                @if($role === 'admin')
                    @include('layouts.partials.sidebar-admin')
                @elseif($role === 'manager' || $role === 'manajer')
                    @include('layouts.partials.sidebar-manager')
                @elseif($role === 'customer' || $role === 'pelanggan')
                    @include('layouts.partials.sidebar-customer')
                @else
                    @include('layouts.partials.sidebar-cs')
                @endif
            </div>
        </div>

        <!-- Sidebar Footer / Quick User Info -->
        <div class="p-4 border-t border-slate-200 bg-white">
            <div class="flex items-center gap-3 px-2 py-2 rounded-lg bg-slate-50 border border-slate-200/80">
                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs">
                    {{ strtoupper(substr(session('auth_user.name', 'Sarah Amanda'), 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-slate-900 truncate">{{ session('auth_user.name', 'Sarah Amanda') }}</p>
                    <p class="text-[11px] text-slate-500 truncate">FTZ Hub Batu Ampar</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Wrapper Konten Kanan: Wajib lg:pl-64 agar tidak tertimpa/terpotong oleh Sidebar -->
    <div class="lg:pl-64 flex flex-col min-h-screen w-full min-w-0 transition-all duration-200">
        
        <!-- Topbar Atas Putih -->
        @include('layouts.partials.topbar')

        <!-- Konten Halaman Utama -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <!-- Alert Session jika ada -->
            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-xs sm:text-sm shadow-2xs" x-data="{ show: true }" x-show="show">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="text-emerald-600 hover:text-emerald-800 p-1">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-xs sm:text-sm shadow-2xs" x-data="{ show: true }" x-show="show">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0"></i>
                        <span class="font-medium">{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" class="text-rose-600 hover:text-rose-800 p-1">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Top Progress Bar & Submit Spinner (Ringan) -->
    <div id="dts-top-progress" class="fixed top-0 left-0 h-[3px] w-0 bg-blue-600 z-50 transition-all duration-300 ease-out pointer-events-none opacity-0"></div>
    <script>
        (function() {
            const bar = document.getElementById('dts-top-progress');
            const startBar = () => {
                if (!bar) return;
                bar.style.opacity = '1';
                bar.style.width = '35%';
                setTimeout(() => { if (bar.style.opacity === '1') bar.style.width = '75%'; }, 150);
            };
            document.addEventListener('click', (e) => {
                const a = e.target.closest('a[href]');
                if (!a) return;
                const href = a.getAttribute('href') || '';
                if (a.target === '_blank' || href.startsWith('#') || href.startsWith('javascript:') || e.ctrlKey || e.metaKey || e.shiftKey) return;
                startBar();
            });
            window.addEventListener('beforeunload', startBar);
            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!form || form.hasAttribute('data-no-loading')) return;
                startBar();
                const btn = form.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    btn.disabled = true;
                    btn.classList.add('opacity-75', 'cursor-not-allowed');
                    const spin = document.createElement('span');
                    spin.className = 'inline-block w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full animate-spin mr-1.5 align-middle';
                    btn.prepend(spin);
                }
            });
        })();
    </script>

    <!-- Script Init Lucide -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
