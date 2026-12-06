<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk - PT Dinamik Transindo Solusi (DTS)</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dts.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-200/70 text-slate-800 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6 selection:bg-blue-100 selection:text-blue-900">

    <div class="w-full max-w-4xl bg-white rounded-3xl border border-slate-200/80 shadow-2xl shadow-slate-400/40 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        <!-- Sisi Kiri: Brand Minimalis -->
        <div class="lg:col-span-5 bg-gradient-to-br from-blue-900 via-blue-950 to-slate-900 text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-24 -right-24 w-64 h-64 rounded-full bg-red-600/15 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-64 h-64 rounded-full bg-amber-500/15 blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-10">
                    <img src="{{ asset('images/logo-dts-trans.png') }}" alt="Logo DTS" class="w-14 h-14 object-contain shrink-0">
                    <div>
                        <span class="text-base font-bold tracking-tight text-white">DTS <span class="text-amber-400">LOGISTICS</span></span>
                        <p class="text-[10px] text-blue-200/80 font-semibold tracking-widest uppercase">Enterprise Portal</p>
                    </div>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug text-white">
                    Logistik &amp; Kepabeanan Terpadu
                </h1>
                <p class="mt-3 text-sm text-slate-300 leading-relaxed">
                    Kelola pengiriman kargo, pelacakan armada, dan dokumen kepabeanan Batam dalam satu portal.
                </p>
            </div>

            <div class="relative z-10 pt-10">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-300 hover:text-white transition-colors">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Beranda</span>
                </a>
                <p class="mt-3 text-[11px] text-slate-500">&copy; {{ date('Y') }} PT Dinamik Transindo Solusi</p>
            </div>
        </div>

        <!-- Sisi Kanan: Form Login -->
        <div class="lg:col-span-7 bg-white p-8 sm:p-12 flex flex-col justify-center">
            <div class="max-w-sm w-full mx-auto space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Masuk</h2>
                    <p class="text-sm text-slate-500 mt-1">Masukkan username atau email akun Anda.</p>
                </div>

                @if(session('info'))
                    <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs flex items-center gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-blue-600 shrink-0"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @if(session('success'))
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username / Email</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="user" class="w-4 h-4"></i>
                            </span>
                            <input type="text"
                                   name="username"
                                   id="username"
                                   value="{{ old('username') }}"
                                   placeholder="nama@perusahaan.com"
                                   required
                                   autofocus
                                   class="w-full pl-10 pr-3.5 py-2.5 text-sm bg-slate-50/60 border border-slate-200 rounded-xl text-slate-900 font-medium placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-colors">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </span>
                            <input type="password"
                                   name="password"
                                   id="password"
                                   placeholder="••••••••"
                                   required
                                   class="w-full pl-10 pr-3.5 py-2.5 text-sm bg-slate-50/60 border border-slate-200 rounded-xl text-slate-900 font-medium placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-colors">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 py-2.5 px-4 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-sm font-semibold rounded-xl shadow-sm shadow-blue-600/20 transition-all cursor-pointer">
                            <span>Masuk</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>

                <div class="pt-4 border-t border-slate-100 text-center">
                    <p class="text-xs text-slate-500">
                        Belum punya akun Pelanggan?
                        <a href="{{ route('register') }}" class="font-semibold text-blue-600 hover:text-blue-700">
                            Daftar di sini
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
