@extends('layouts.public')

@section('title', 'Layanan Multimoda - PT Dinamik Transindo Solusi (DTS Batam)')

@section('content')
<!-- Header Banner with Architectural Grid Lines -->
<section class="relative bg-white py-14 lg:py-20 border-b border-slate-200 overflow-hidden">
    <div class="absolute inset-0 architectural-grid opacity-50 pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-700 mb-4">
                <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                Portofolio Solusi Logistik
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight">
                6 Layanan Terpadu Logistik Multimoda Batam
            </h1>
            <p class="text-base sm:text-lg text-slate-600 mt-4 leading-relaxed">
                Dari pengiriman paket sampel cepat hingga carter kapal penuh dan pengurusan pabean PPFTZ-03, kami menyediakan kapasitas dan kepastian rute yang dibutuhkan pabrik manufaktur Anda.
            </p>
        </div>
    </div>
</section>

<!-- 6 Detail Layanan Multimoda -->
<section class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        @foreach($services as $svc)
            <div id="{{ $svc['id'] }}" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 shadow-2xs scroll-mt-28">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    
                    <!-- Left: Title, Description & Specs -->
                    <div class="lg:col-span-5 space-y-4">
                        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <i data-lucide="{{ $svc['icon'] }}" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">{{ $svc['title'] }}</h2>
                            <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $svc['subtitle'] }}</p>
                        </div>
                        <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-600">
                            <span class="font-bold text-slate-800 block mb-0.5">Spesifikasi Layanan:</span>
                            {{ $svc['specs'] }}
                        </div>
                        <div class="pt-2">
                            <a href="{{ route('public.rates') }}" class="inline-flex items-center gap-2 text-xs font-bold text-blue-600 hover:text-blue-700">
                                <span>Hitung Estimasi Biaya Layanan Ini</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Right: Features List -->
                    <div class="lg:col-span-7 bg-slate-50/70 p-6 rounded-xl border border-slate-200 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Cakupan Fasilitas & Keunggulan Operasional:</h3>
                        <ul class="space-y-2.5">
                            @foreach($svc['features'] as $feat)
                                <li class="flex items-start gap-2.5 text-xs text-slate-700 leading-relaxed">
                                    <div class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i data-lucide="check" class="w-2.5 h-2.5"></i>
                                    </div>
                                    <span>{{ $feat }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                </div>
            </div>
        @endforeach
    </div>
</section>

<!-- Alur Kerja Pengiriman Kargo 5 Tahap -->
<section class="py-16 bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-12">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2.5 py-1 rounded border border-blue-200">
                SOP Terstandarisasi
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                Alur Kerja Penanganan Kargo Logistik Terpadu
            </h2>
            <p class="text-sm text-slate-600 mt-2">
                Setiap tahapan tercatat dalam sistem informasi kami sehingga pergerakan muatan dapat dipantau dari menit ke menit.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 relative">
            <div class="bg-slate-50 rounded-xl border border-slate-200 p-5 relative">
                <span class="text-2xl font-black text-blue-600/30 tabular-nums">01</span>
                <h4 class="text-sm font-bold text-slate-900 mt-2">Booking & Manifest</h4>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pendaftaran order muatan, pembuatan resi DTS, dan verifikasi spesifikasi kargo.</p>
            </div>
            <div class="bg-slate-50 rounded-xl border border-slate-200 p-5 relative">
                <span class="text-2xl font-black text-blue-600/30 tabular-nums">02</span>
                <h4 class="text-sm font-bold text-slate-900 mt-2">Pick Up & Timbang</h4>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Penjemputan kargo di pabrik shipper Batam, penimbangan akurat, dan barcode labeling.</p>
            </div>
            <div class="bg-slate-50 rounded-xl border border-slate-200 p-5 relative">
                <span class="text-2xl font-black text-blue-600/30 tabular-nums">03</span>
                <h4 class="text-sm font-bold text-slate-900 mt-2">Clearance PPFTZ-03</h4>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pengajuan dokumen elektronik pabean ke KPU Bea Cukai Batam hingga NPE terbit.</p>
            </div>
            <div class="bg-slate-50 rounded-xl border border-slate-200 p-5 relative">
                <span class="text-2xl font-black text-blue-600/30 tabular-nums">04</span>
                <h4 class="text-sm font-bold text-slate-900 mt-2">Muat & Transit</h4>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pemuatan ke kapal kontainer / pesawat / Ro-Ro dengan segel pelayaran resmi.</p>
            </div>
            <div class="bg-slate-50 rounded-xl border border-slate-200 p-5 relative">
                <span class="text-2xl font-black text-blue-600/30 tabular-nums">05</span>
                <h4 class="text-sm font-bold text-slate-900 mt-2">Bongkar & POD</h4>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pengantaran langsung ke konsinyee tujuan dengan bukti tanda terima digital.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Konsultasi Layanan -->
<section class="py-16 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h3 class="text-2xl font-bold text-slate-900">Perlu Penawaran Khusus untuk Kontrak Logistik Tahunan?</h3>
        <p class="text-sm text-slate-600 mt-2 max-w-xl mx-auto">Kami menyediakan tarif volume khusus dan dedicated customer service untuk perusahaan manufaktur di Batam.</p>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=sales@dinamiktransindo.com&su=Permintaan%20Penawaran%20Resmi%20Kontrak%20Logistik%20DTS" 
               target="_blank"
               rel="noopener noreferrer"
               class="px-5 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm flex items-center gap-1.5 transition-colors">
                <i data-lucide="mail" class="w-4 h-4"></i>
                <span>Hubungi via Gmail (sales@dinamiktransindo.com)</span>
            </a>
            <a href="{{ route('public.rates') }}" class="px-5 py-2.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 rounded-lg border border-slate-200">
                Hitung Simulasi Tarif
            </a>
        </div>
    </div>
</section>
@endsection
