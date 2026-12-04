<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Pegawai - PT Dinamik Transindo Solusi (DTS)</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 selection:bg-blue-100 selection:text-blue-900"
      x-data="{
        selectedRole: 'cs',
        username: 'cs_sarah',
        password: 'password123',
        setDemo(role) {
            this.selectedRole = role;
            if (role === 'cs') {
                this.username = 'cs_sarah';
            } else if (role === 'admin') {
                this.username = 'admin_bambang';
            } else if (role === 'manager') {
                this.username = 'mgr_hendra';
            } else if (role === 'customer') {
                this.username = 'procurement@mitramaju.co.id';
            }
        }
      }">

    <div class="w-full max-w-5xl bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[640px]">
        
        <!-- Sisi Kiri: Ringkasan Operasional Internal DTS Batam (Soft Grey bg-slate-100) -->
        <div class="lg:col-span-5 bg-slate-100/80 p-8 sm:p-10 border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col justify-between">
            <div>
                <!-- Brand Header -->
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center text-white shadow-sm">
                        <i data-lucide="ship" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="text-base font-bold tracking-tight text-slate-900">DTS <span class="text-blue-600">LOGISTICS</span></span>
                        <p class="text-[11px] text-slate-500 font-semibold tracking-wider uppercase">Portal Internal Karyawan</p>
                    </div>
                </div>

                <!-- Info Box Operasional Batam -->
                <div class="space-y-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded bg-white text-slate-700 border border-slate-200 shadow-2xs">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-blue-600"></i>
                        Akses Jaringan Tertutup (Intranet/VPN)
                    </span>

                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-snug">
                        Sistem Informasi Logistik & Kepabeanan Terpadu
                    </h2>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Pintu masuk otentikasi resmi untuk tim <strong>Customer Service</strong>, <strong>Admin Operasional Pelabuhan/Bandara & Bea Cukai</strong>, serta <strong>General Manager</strong> PT DTS Batam.
                    </p>

                    <!-- Operasional Stats Card -->
                    <div class="mt-6 pt-6 border-t border-slate-200 space-y-3">
                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span>Hub Aktif:</span>
                            <span class="font-bold text-slate-800">Batu Ampar, Sekupang, Hang Nadim</span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span>Koneksi Bea Cukai:</span>
                            <span class="font-bold text-emerald-700 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> PPFTZ Online V.4.0
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span>Status Server:</span>
                            <span class="font-bold text-slate-800 tabular-nums">99.98% Operational</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Kiri -->
            <div class="pt-8 text-xs text-slate-500">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 text-blue-600 hover:text-blue-700 font-semibold">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Website Utama</span>
                </a>
                <p class="mt-2 text-[11px] text-slate-400">&copy; {{ date('Y') }} PT Dinamik Transindo Solusi. All rights reserved.</p>
            </div>
        </div>

        <!-- Sisi Kanan: Form Login (Solid White bg-white) -->
        <div class="lg:col-span-7 bg-white p-8 sm:p-12 flex flex-col justify-center">
            <div class="max-w-md w-full mx-auto space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Masuk ke Dashboard</h2>
                    <p class="text-sm text-slate-500 mt-1">Silakan pilih peran dan masukkan kredensial akun Anda.</p>
                </div>

                <!-- Alert Notifikasi jika ada -->
                @if(session('info'))
                    <div class="p-3.5 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-xs flex items-center gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @if(session('success'))
                    <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <!-- Pilihan 4 Tombol Demo Cepat (CS, Admin, Manager, Pelanggan) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                        Pilih Aktor Demo (Klik Cepat Untuk Uji Coba):
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <!-- CS -->
                        <button type="button" 
                                @click="setDemo('cs')"
                                :class="selectedRole === 'cs' ? 'border-blue-600 bg-blue-50 text-blue-800 ring-2 ring-blue-600/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                class="p-2.5 rounded-lg border text-center transition-all cursor-pointer">
                            <i data-lucide="headset" class="w-4 h-4 mx-auto mb-1 text-sky-600"></i>
                            <span class="block text-xs font-bold">CS</span>
                            <span class="block text-[10px] text-slate-500 truncate">Sarah A.</span>
                        </button>

                        <!-- Admin -->
                        <button type="button" 
                                @click="setDemo('admin')"
                                :class="selectedRole === 'admin' ? 'border-indigo-600 bg-indigo-50 text-indigo-800 ring-2 ring-indigo-600/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                class="p-2.5 rounded-lg border text-center transition-all cursor-pointer">
                            <i data-lucide="clipboard-check" class="w-4 h-4 mx-auto mb-1 text-indigo-600"></i>
                            <span class="block text-xs font-bold">Admin Ops</span>
                            <span class="block text-[10px] text-slate-500 truncate">Bambang T.</span>
                        </button>

                        <!-- Manager -->
                        <button type="button" 
                                @click="setDemo('manager')"
                                :class="selectedRole === 'manager' ? 'border-emerald-600 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-600/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                class="p-2.5 rounded-lg border text-center transition-all cursor-pointer">
                            <i data-lucide="user-cog" class="w-4 h-4 mx-auto mb-1 text-emerald-600"></i>
                            <span class="block text-xs font-bold">Manager</span>
                            <span class="block text-[10px] text-slate-500 truncate">Hendra G.</span>
                        </button>

                        <!-- Pelanggan / Customer -->
                        <button type="button" 
                                @click="setDemo('customer')"
                                :class="selectedRole === 'customer' ? 'border-amber-600 bg-amber-50 text-amber-800 ring-2 ring-amber-600/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                class="p-2.5 rounded-lg border text-center transition-all cursor-pointer">
                            <i data-lucide="building-2" class="w-4 h-4 mx-auto mb-1 text-amber-600"></i>
                            <span class="block text-xs font-bold">Pelanggan</span>
                            <span class="block text-[10px] text-slate-500 truncate">PT Mitra</span>
                        </button>
                    </div>
                </div>

                <!-- Form Login -->
                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="role" :value="selectedRole">

                    <!-- Username / Email -->
                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username Pegawai / Email</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="user" class="w-4 h-4"></i>
                            </span>
                            <input type="text" 
                                   name="username" 
                                   id="username" 
                                   x-model="username" 
                                   required 
                                   class="w-full pl-9 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 font-medium focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
                            <span class="text-xs text-slate-400">Default: password123</span>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </span>
                            <input type="password" 
                                   name="password" 
                                   id="password" 
                                   x-model="password" 
                                   required 
                                   class="w-full pl-9 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 font-medium focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button type="submit" 
                                class="w-full flex items-center justify-center gap-2 py-2.5 px-4 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-sm font-semibold rounded-lg shadow-sm border border-blue-700 transition-colors">
                            <span>Masuk Sebagai</span>
                            <span class="uppercase font-bold" x-text="selectedRole">CS</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>

                <!-- One-click bypass links for test ease -->
                @if(Route::has('login.demo'))
                    <div class="text-center pt-2">
                        <p class="text-xs text-slate-400">Atau langsung buka dashboard:</p>
                        <div class="flex flex-wrap items-center justify-center gap-3 mt-1.5 text-xs">
                            <a href="{{ route('login.demo', 'cs') }}" class="font-semibold text-blue-600 hover:underline">CS</a>
                            <span class="text-slate-300">•</span>
                            <a href="{{ route('login.demo', 'admin') }}" class="font-semibold text-indigo-600 hover:underline">Admin</a>
                            <span class="text-slate-300">•</span>
                            <a href="{{ route('login.demo', 'manager') }}" class="font-semibold text-emerald-600 hover:underline">Manager</a>
                            <span class="text-slate-300">•</span>
                            <a href="{{ route('login.demo', 'customer') }}" class="font-semibold text-amber-600 hover:underline">Pelanggan</a>
                        </div>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-200 text-center">
                    <p class="text-xs text-slate-600">
                        Belum punya akun Pelanggan? 
                        <a href="{{ route('register') }}" class="font-semibold text-blue-600 hover:text-blue-700 underline">
                            Daftar Akun Baru di Sini
                        </a>
                    </p>
                </div>

            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
