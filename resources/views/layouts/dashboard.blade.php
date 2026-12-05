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
    <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col justify-between overflow-y-auto transform transition-transform duration-200 ease-in-out -translate-x-full lg:translate-x-0"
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

    <!-- Backdrop Blur + SVG Cargo Truck Loader (Ringan, tanpa teks & kotak) -->
    <style>
        @keyframes truckBounce {
            0% { transform: translateY(0); }
            100% { transform: translateY(-2.5px); }
        }
        @keyframes roadDash {
            0% { stroke-dashoffset: 0; }
            100% { stroke-dashoffset: 48; }
        }
        @keyframes windFlow {
            0% { transform: translateX(0); opacity: 0.85; }
            100% { transform: translateX(-14px); opacity: 0; }
        }
        .dts-truck-body {
            animation: truckBounce 0.45s infinite alternate ease-in-out;
            will-change: transform;
        }
        .dts-road-dash {
            stroke-dasharray: 14 10;
            animation: roadDash 0.5s linear infinite;
        }
        .dts-wind-1 {
            animation: windFlow 0.7s linear infinite;
        }
        .dts-wind-2 {
            animation: windFlow 0.7s linear infinite 0.35s;
        }
    </style>
    <div id="dts-glass-loader" class="fixed inset-0 lg:left-64 z-30 flex items-center justify-center bg-white/65 opacity-0 pointer-events-none transition-opacity duration-150 ease-out">
        <svg id="dts-glass-loader-svg" viewBox="0 0 140 80" class="w-44 h-24 scale-90 transition-transform duration-150 ease-out drop-shadow-[0_4px_12px_rgba(37,99,235,0.25)]" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <!-- Garis angin kecepatan di belakang kontainer -->
            <line x1="22" y1="28" x2="8" y2="28" stroke="#2563eb" stroke-width="2.5" stroke-linecap="round" class="dts-wind-1"/>
            <line x1="26" y1="38" x2="10" y2="38" stroke="#f97316" stroke-width="2.5" stroke-linecap="round" class="dts-wind-2"/>

            <!-- Badan truk & kabin -->
            <g class="dts-truck-body">
                <!-- Kontainer kargo -->
                <rect x="26" y="18" width="60" height="36" rx="4" fill="#2563eb"/>
                <rect x="26" y="18" width="60" height="10" rx="4" fill="#1d4ed8"/>
                <!-- Aksen garis dinamis oranye-merah DTS -->
                <path d="M 32 42 L 80 42" stroke="#f97316" stroke-width="3.5" stroke-linecap="round"/>
                <path d="M 32 47.5 L 66 47.5" stroke="#ef4444" stroke-width="2.5" stroke-linecap="round"/>

                <!-- Kabin depan -->
                <path d="M 88 26 L 106 26 C 110 26 113 28.5 114.5 32 L 119 42 C 120 44 120 46 120 48 L 120 52 C 120 53.5 118.8 54 117 54 L 88 54 Z" fill="#1d4ed8"/>
                <!-- Kaca depan -->
                <path d="M 93 30 L 105 30 C 107.5 30 109.5 31.5 110.5 34 L 113 40 L 93 40 Z" fill="#bae6fd"/>
                <!-- Bumper & lampu -->
                <rect x="115" y="45" width="5" height="3.5" rx="1" fill="#f97316"/>
            </g>

            <!-- Roda belakang & depan -->
            <g>
                <circle cx="44" cy="56" r="8" fill="#1e293b"/>
                <circle cx="44" cy="56" r="3.5" fill="#e2e8f0"/>
                <circle cx="104" cy="56" r="8" fill="#1e293b"/>
                <circle cx="104" cy="56" r="3.5" fill="#e2e8f0"/>
            </g>

            <!-- Lintasan jalan bergerak -->
            <line x1="12" y1="68" x2="128" y2="68" stroke="#64748b" stroke-width="3" stroke-linecap="round" class="dts-road-dash opacity-70"/>
        </svg>
    </div>
    <script>
        (function() {
            const loader = document.getElementById('dts-glass-loader');
            const svg = document.getElementById('dts-glass-loader-svg');
            const showLoader = () => {
                if (!loader) return;
                loader.classList.remove('opacity-0', 'pointer-events-none');
                loader.classList.add('opacity-100', 'pointer-events-auto');
                if (svg) {
                    svg.classList.remove('scale-75');
                    svg.classList.add('scale-100');
                }
            };
            const hideLoader = () => {
                if (!loader) return;
                loader.classList.remove('opacity-100', 'pointer-events-auto');
                loader.classList.add('opacity-0', 'pointer-events-none');
                if (svg) {
                    svg.classList.remove('scale-100');
                    svg.classList.add('scale-75');
                }
            };
            window.addEventListener('pageshow', hideLoader);
            document.addEventListener('click', (e) => {
                const a = e.target.closest('a[href]');
                if (!a) return;
                const href = a.getAttribute('href') || '';
                if (a.target === '_blank' || href.startsWith('#') || href.startsWith('javascript:') || e.ctrlKey || e.metaKey || e.shiftKey) return;
                showLoader();
            });
            window.addEventListener('beforeunload', showLoader);
            document.addEventListener('submit', (e) => {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.hasAttribute('data-no-loading')) return;
                showLoader();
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
    <!-- Modal Pratinjau Dokumen (PDF-style Viewer tanpa pindah halaman) -->
    <div id="dts-doc-viewer-modal" class="fixed inset-0 z-[80] hidden items-center justify-center p-4 sm:p-6 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-5xl w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[88vh]">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 bg-slate-50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 id="dts-doc-viewer-title" class="text-sm font-bold text-slate-900">Pratinjau Dokumen</h3>
                        <p class="text-[11px] text-slate-500">Pratinjau langsung tanpa meninggalkan halaman</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a id="dts-doc-download-btn" href="#" download
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-2xs transition-colors cursor-pointer">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span>Unduh Dokumen</span>
                    </a>
                    <button type="button" id="dts-doc-close-btn"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-200 hover:bg-slate-300 text-slate-700 transition-colors cursor-pointer">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        <span>Tutup</span>
                    </button>
                </div>
            </div>
            <div class="flex-1 bg-slate-700 p-2 sm:p-3 overflow-hidden">
                <iframe id="dts-doc-viewer-frame" src="about:blank" class="w-full h-[75vh] bg-white rounded-xl border border-slate-600 shadow-inner"></iframe>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const modal = document.getElementById('dts-doc-viewer-modal');
            const frame = document.getElementById('dts-doc-viewer-frame');
            const titleEl = document.getElementById('dts-doc-viewer-title');
            const closeBtn = document.getElementById('dts-doc-close-btn');
            const downloadBtn = document.getElementById('dts-doc-download-btn');
            let currentUrl = '';

            window.openDtsDocViewer = function(url, title) {
                if (!modal || !frame) return;
                currentUrl = url;
                if (titleEl) titleEl.textContent = title || 'Pratinjau Dokumen';
                frame.src = url;
                if (downloadBtn) {
                    downloadBtn.href = url + (url.includes('?') ? '&' : '?') + 'download=1';
                }
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                if (window.lucide) lucide.createIcons();
            };

            const closeViewer = () => {
                if (!modal || !frame) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                frame.src = 'about:blank';
                currentUrl = '';
            };

            if (closeBtn) closeBtn.addEventListener('click', closeViewer);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeViewer();
                });
            }

            if (downloadBtn) {
                downloadBtn.addEventListener('click', () => {
                    const orig = downloadBtn.innerHTML;
                    downloadBtn.innerHTML = '<span class="inline-block w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span><span>Mengunduh...</span>';
                    setTimeout(() => { downloadBtn.innerHTML = orig; }, 1500);
                });
            }

            document.addEventListener('click', (e) => {
                const a = e.target.closest('a[href]');
                if (!a) return;
                const href = a.getAttribute('href') || '';
                if (href.includes('/print/')) {
                    e.preventDefault();
                    e.stopPropagation();
                    const label = a.getAttribute('title') || a.textContent.trim() || 'Pratinjau Dokumen';
                    window.openDtsDocViewer(a.href, label);
                }
            }, true);
        })();
    </script>

    <!-- Modern Minimalist Confirm Pop-up Modal -->
    <div id="dts-confirm-modal" class="fixed inset-0 z-[90] hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-3xl max-w-md w-full p-7 shadow-2xl border border-slate-200/80 space-y-5">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-slate-900">Konfirmasi Tindakan</h3>
                    <p id="dts-confirm-message" class="text-sm text-slate-600 leading-relaxed"></p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" id="dts-confirm-cancel"
                        class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" id="dts-confirm-ok"
                        class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition-colors cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const cModal = document.getElementById('dts-confirm-modal');
            const cMsg = document.getElementById('dts-confirm-message');
            const cOk = document.getElementById('dts-confirm-ok');
            const cCancel = document.getElementById('dts-confirm-cancel');
            let pendingAction = null;

            const closeConfirm = () => {
                if (!cModal) return;
                cModal.classList.add('hidden');
                cModal.classList.remove('flex');
                pendingAction = null;
            };

            window.dtsShowConfirm = (message, onConfirm) => {
                if (!cModal || !cMsg) return;
                cMsg.textContent = message;
                pendingAction = onConfirm;
                cModal.classList.remove('hidden');
                cModal.classList.add('flex');
                if (window.lucide) lucide.createIcons();
            };

            if (cCancel) cCancel.addEventListener('click', closeConfirm);
            if (cModal) cModal.addEventListener('click', (e) => { if (e.target === cModal) closeConfirm(); });
            if (cOk) cOk.addEventListener('click', () => {
                const fn = pendingAction;
                closeConfirm();
                if (typeof fn === 'function') fn();
            });

            // Intercept native onsubmit="return confirm('...')" & onclick="return confirm('...')"
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('form[onsubmit*="confirm("]').forEach((form) => {
                    const raw = form.getAttribute('onsubmit') || '';
                    const match = raw.match(/confirm\((['"])([\s\S]*?)\1\)/);
                    if (!match) return;
                    form.removeAttribute('onsubmit');
                    form.addEventListener('submit', (e) => {
                        if (form.dataset.confirmed === '1') {
                            delete form.dataset.confirmed;
                            return;
                        }
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        window.dtsShowConfirm(match[2], () => {
                            form.dataset.confirmed = '1';
                            form.requestSubmit ? form.requestSubmit() : form.submit();
                        });
                    });
                });

                document.querySelectorAll('button[onclick*="confirm("], a[onclick*="confirm("]').forEach((el) => {
                    const raw = el.getAttribute('onclick') || '';
                    const match = raw.match(/confirm\((['"])([\s\S]*?)\1\)/);
                    if (!match) return;
                    el.removeAttribute('onclick');
                    el.addEventListener('click', (e) => {
                        if (el.dataset.confirmed === '1') {
                            delete el.dataset.confirmed;
                            return;
                        }
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        window.dtsShowConfirm(match[2], () => {
                            el.dataset.confirmed = '1';
                            el.click();
                        });
                    });
                });
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
