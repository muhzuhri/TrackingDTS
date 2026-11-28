@extends('layouts.public')

@section('title', 'Tentang Kami - PT Dinamik Transindo Solusi (DTS Batam)')

@section('content')
<!-- Header Banner with Architectural Grid Lines -->
<section class="relative bg-white py-14 lg:py-20 border-b border-slate-200 overflow-hidden">
    <div class="absolute inset-0 architectural-grid opacity-50 pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-700 mb-4">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                Profil Resmi Korporat
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight">
                Mitra Strategis Logistik & Kepabeanan Terpercaya di Batam
            </h1>
            <p class="text-base sm:text-lg text-slate-600 mt-4 leading-relaxed">
                PT Dinamik Transindo Solusi (DTS) didirikan untuk menjembatani dinamika arus barang industri manufaktur di Kawasan Perdagangan Bebas Batam dengan standar internasional dan kepatuhan regulasi kepabeanan penuh.
            </p>
        </div>
    </div>
</section>

<!-- Section Stats & Profil Perusahaan -->
<section class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- 4 Key Numbers -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-16">
            @foreach($corporateStats as $st)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
                    <div class="text-3xl font-extrabold text-blue-600 tabular-nums">
                        {{ $st['value'] }} <span class="text-xs font-bold text-slate-400">{{ $st['unit'] }}</span>
                    </div>
                    <p class="text-xs font-semibold text-slate-700 mt-2">{{ $st['label'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-4">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Dedikasi Penuh Memperkuat Rantai Pasok Batam ke Seluruh Nusantara
                </h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Sebagai gerbang industri maritim terdepan di Selat Malaka, Batam beroperasi di bawah rezim fiskal <em>Free Trade Zone</em> yang spesifik. Setiap pergerakan barang keluar menuju daerah pabean Indonesia lainnya (TLDDP) memerlukan penanganan kepabeanan yang presisi.
                </p>
                <p class="text-sm text-slate-600 leading-relaxed">
                    DTS hadir dengan tim operasional kepabeanan berpengalaman, izin PPFTZ-03 elektronik terintegrasi CEISA 4.0 Bea Cukai, serta armada ekspedisi multimoda sendiri. Kami memastikan kargo Anda tiba tepat waktu, bebas resiko denda pabean, dan terlindungi asuransi menyeluruh.
                </p>

                <!-- Visi & Misi Box -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4">
                    <div class="bg-white p-4 rounded-lg border border-slate-200">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-600 block mb-1">Visi Perusahaan</span>
                        <p class="text-xs text-slate-600 leading-relaxed">Menjadi perusahaan penyedia jasa logistik multimoda & kepabeanan nomor satu di Batam yang diakui atas keandalan, transparansi, dan kepatuhan hukum.</p>
                    </div>
                    <div class="bg-white p-4 rounded-lg border border-slate-200">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 block mb-1">Misi Kami</span>
                        <p class="text-xs text-slate-600 leading-relaxed">Menyediakan solusi rantai pasok terpadu dengan biaya kompetitif, SLA on-time di atas 99%, dan teknologi pelacakan kontainer real-time.</p>
                    </div>
                </div>
            </div>

            <!-- Legalitas & Sertifikasi -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-6 sm:p-7 shadow-xs space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">Legalitas & Sertifikasi Mutu</h3>
                    <p class="text-xs text-slate-500">Legalitas badan usaha resmi dan akreditasi kepabeanan</p>
                </div>

                <div class="space-y-3">
                    @foreach($certifications as $cert)
                        <div class="flex items-start gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200/80">
                            <div class="w-8 h-8 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 mt-0.5">
                                <i data-lucide="{{ $cert['icon'] }}" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $cert['title'] }}</p>
                                <p class="text-[11px] text-slate-500">{{ $cert['issuer'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2 text-xs text-slate-500 space-y-1 border-t border-slate-100">
                    <p>• <strong>NIB / Izin Usaha:</strong> 9120301928192 (Jasa Pengurusan Transportasi / JPT)</p>
                    <p>• <strong>NPWP Perusahaan:</strong> 82.910.421.3-215.000</p>
                    <p>• <strong>Kantor Pelayanan Pabean:</strong> KPU Bea dan Cukai Tipe B Batam</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section Portofolio Pengiriman Nyata -->
<section class="py-16 bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-12">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2.5 py-1 rounded border border-blue-200">
                Rekam Jejak & Pengalaman
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                Portofolio Pengiriman Logistik Manufaktur Nyata
            </h2>
            <p class="text-sm text-slate-600 mt-2">
                Studi kasus penanganan kargo industri berukuran besar, bernilai tinggi, dan memerlukan perlakuan kepabeanan khusus.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($portfolio as $item)
                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs hover:border-slate-300 transition-colors">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <h3 class="text-base font-bold text-slate-900">{{ $item['title'] }}</h3>
                        <span class="px-2 py-0.5 text-[10px] font-bold bg-slate-100 text-slate-700 rounded border border-slate-200 shrink-0">
                            {{ $item['date'] }}
                        </span>
                    </div>
                    <p class="text-xs font-semibold text-blue-600 mb-3">{{ $item['client'] }}</p>

                    <div class="space-y-2 py-3 border-y border-slate-100 text-xs text-slate-600">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Moda Layanan:</span>
                            <span class="font-medium text-slate-800">{{ $item['mode'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Total Muatan:</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $item['volume'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Status Pabean:</span>
                            <span class="font-semibold text-emerald-700">{{ $item['customs'] }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Section CTA -->
<section class="py-16 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h3 class="text-2xl font-bold text-slate-900">Ingin Berdiskusi Seputar Rencana Pengiriman Perusahaan Anda?</h3>
        <p class="text-sm text-slate-600 mt-2 max-w-xl mx-auto">Tim spesialis logistik Batam kami siap memberikan paparan teknis dan simulasi biaya tanpa dipungut biaya survey.</p>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('public.contact') }}" class="px-5 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm">
                Hubungi Kantor Kami &rarr;
            </a>
            <a href="{{ route('public.rates') }}" class="px-5 py-2.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 rounded-lg border border-slate-200">
                Simulasi Tarif Pengiriman
            </a>
        </div>
    </div>
</section>
@endsection
