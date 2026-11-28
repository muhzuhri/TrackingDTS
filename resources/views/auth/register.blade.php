<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Akun Pelanggan - PT Dinamik Transindo Solusi (DTS)</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 selection:bg-blue-100 selection:text-blue-900">

    <div class="w-full max-w-4xl bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[580px]">
        
        <!-- Sisi Kiri: Informasi Pendaftaran Pelanggan B2B -->
        <div class="lg:col-span-5 bg-slate-100/80 p-8 sm:p-10 border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col justify-between">
            <div>
                <!-- Brand Header -->
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center text-white shadow-sm">
                        <i data-lucide="ship" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="text-base font-bold tracking-tight text-slate-900">DTS <span class="text-blue-600">LOGISTICS</span></span>
                        <p class="text-[11px] text-slate-500 font-semibold tracking-wider uppercase">Portal Pelanggan B2B</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded bg-white text-slate-700 border border-slate-200 shadow-2xs">
                        <i data-lucide="building-2" class="w-3.5 h-3.5 text-blue-600"></i>
                        Registrasi Mitra Pengirim
                    </span>

                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-snug">
                        Akses Portal Booking & Tracking Pengiriman Mandiri
                    </h2>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Daftarkan akun perusahaan Anda untuk memudahkan pengajuan pengiriman kargo, memantau pergerakan kontainer, serta mengakses dokumen pengiriman FTZ secara real-time.
                    </p>

                    <div class="mt-6 pt-6 border-t border-slate-200 space-y-3">
                        <div class="flex items-start gap-2.5 text-xs text-slate-600">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                            <span>Verifikasi Akun Cepat & Transparan oleh Tim Admin Operasional</span>
                        </div>
                        <div class="flex items-start gap-2.5 text-xs text-slate-600">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                            <span>Integrasi nomor penawaran & Purchase Order (PO) langsung dengan CS</span>
                        </div>
                        <div class="flex items-start gap-2.5 text-xs text-slate-600">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                            <span>Pilih titik lokasi penerima presisi dengan peta Leaflet interaktif</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-8 text-xs text-slate-500">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-blue-600 hover:text-blue-700 font-semibold">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Sudah punya akun? Masuk</span>
                </a>
                <p class="mt-2 text-[11px] text-slate-400">&copy; {{ date('Y') }} PT Dinamik Transindo Solusi.</p>
            </div>
        </div>

        <!-- Sisi Kanan: Form Register -->
        <div class="lg:col-span-7 bg-white p-8 sm:p-12 flex flex-col justify-center">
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
