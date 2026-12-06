<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Akun Pelanggan - PT Dinamik Transindo Solusi (DTS)</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dts.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-200/70 text-slate-800 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6 selection:bg-blue-100 selection:text-blue-900">

    <div class="w-full max-w-4xl bg-white rounded-3xl border border-slate-200/80 shadow-2xl shadow-slate-400/40 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        <!-- Sisi Kiri: Brand Minimalis (Sama dengan Login) -->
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
                    Daftarkan akun perusahaan Anda untuk mengajukan pengiriman kargo dan memantau kontainer secara real-time.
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

        <!-- Sisi Kanan: Form Register -->
        <div class="lg:col-span-7 bg-white p-8 sm:p-10 flex flex-col justify-center">
            <div class="max-w-md w-full mx-auto space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Daftar Akun Baru</h2>
                    <p class="text-sm text-slate-500 mt-1">Lengkapi data berikut. Akun Anda akan diverifikasi oleh Admin DTS.</p>
                </div>

                @if ($errors->any())
                    <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                        @foreach ($errors->all() as $error)
                            <div class="flex items-center gap-1.5">
                                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                                <span>{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Lengkap / Nama Perusahaan <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="building" class="w-4 h-4"></i>
                            </span>
                            <input type="text" id="name" name="name" value="{{ old('name') }}" required
                                   placeholder="Contoh: PT Mitra Maju Logistik"
                                   class="w-full pl-9 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Alamat Email Resmi <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="mail" class="w-4 h-4"></i>
                            </span>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                                   placeholder="procurement@perusahaan.co.id"
                                   class="w-full pl-9 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Password <span class="text-rose-500">*</span>
                            </label>
                            <input type="password" id="password" name="password" required
                                   placeholder="Min. 8 karakter"
                                   class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Konfirmasi Password <span class="text-rose-500">*</span>
                            </label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required
                                   placeholder="Ulangi password"
                                   class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                        </div>
                    </div>

                    <div class="p-3 bg-amber-50 rounded-lg border border-amber-200 text-amber-800 text-[11px] leading-relaxed">
                        <strong class="font-semibold">Catatan:</strong> Setelah mendaftar, akun Anda berstatus <strong>Pending Approval</strong>. Anda baru dapat login setelah Admin menyetujui akun perusahaan Anda.
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors cursor-pointer">
                        Daftar Sebagai Pelanggan
                    </button>
                </form>

                <div class="text-center pt-2">
                    <p class="text-xs text-slate-500">
                        Sudah memiliki akun terverifikasi? 
                        <a href="{{ route('login') }}" class="text-blue-600 hover:text-blue-700 font-semibold underline">
                            Masuk di sini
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
