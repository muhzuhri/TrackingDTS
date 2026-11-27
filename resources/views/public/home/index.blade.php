@extends('layouts.public')

@section('title', 'PT Dinamik Transindo Solusi (DTS) - Freight Forwarding & Kepabeanan FTZ Batam')

@section('content')
<!-- Hero Section with Architectural Grid & Interactive Particle Network -->
<section id="hero-container" class="relative bg-white pt-12 pb-20 lg:pt-20 lg:pb-28 border-b border-slate-200 overflow-hidden">
    
    <!-- Architectural Grid Background (Crisp 40px x 40px lines) -->
    <div class="absolute inset-0 architectural-grid opacity-60 pointer-events-none"></div>

    <!-- Interactive Particle Network Canvas Layer -->
    <canvas id="particle-network" class="absolute inset-0 w-full h-full pointer-events-none z-0"></canvas>

    <!-- Subtle radial gradient highlight -->
    <div class="absolute inset-0 bg-radial-[at_50%_20%] from-white/70 via-transparent to-white/90 pointer-events-none z-0"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">
            
            <!-- Kolom Kiri: Headline Profil Perusahaan -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Badge Akreditasi -->
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/90 backdrop-blur border border-slate-300 text-xs font-semibold text-slate-800 shadow-2xs">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                    <span>Official Batam FTZ Logistics Partner</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-blue-700 font-bold">ISO 9001:2015</span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 tracking-tight leading-[1.15]">
                    Konektivitas Logistik <span class="text-blue-600">Multimoda & Kepabeanan</span> Terpadu Batam
                </h1>

                <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl font-normal">
                    PT Dinamik Transindo Solusi (DTS) menghadirkan layanan logistik ekspedisi laut, udara, dan darat untuk industri manufaktur Batam. Terintegrasi penuh dengan sistem kepabeanan <strong>PPFTZ-03</strong>, gudang modern 10.000+ m², dan kepastian jadwal tiba.
                </p>

                <!-- Tombol CTA -->
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('public.services') }}" class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 active:bg-blue-800 rounded-lg shadow-sm border border-blue-700 transition-colors">
                        <i data-lucide="boxes" class="w-4 h-4"></i>
                        <span>Jelajahi Layanan</span>
                    </a>
                    <a href="{{ route('public.about') }}" class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold text-slate-800 bg-white hover:bg-slate-50 border border-slate-300 rounded-lg shadow-2xs transition-colors">
                        <i data-lucide="file-text" class="w-4 h-4 text-slate-500"></i>
                        <span>Company Profile</span>
                    </a>
                    <a href="https://wa.me/628117700889?text=Halo%20PT%20DTS%20Batam,%20saya%20ingin%20konsultasi%20tarif%20pengiriman" 
                       target="_blank" 
                       class="inline-flex items-center gap-2 px-4 py-3 text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg border border-emerald-200 transition-colors">
                        <i data-lucide="message-square" class="w-4 h-4"></i>
                        <span>Konsultasi WA</span>
                    </a>
                </div>

                <!-- 3 Key Metric Bullets -->
                <div class="grid grid-cols-3 gap-4 pt-6 border-t border-slate-200 max-w-lg bg-white/80 backdrop-blur-xs p-4 rounded-xl border border-slate-200/80">
                    <div>
                        <p class="text-2xl font-bold text-slate-900 tabular-nums">10.000<span class="text-blue-600 text-lg">+</span></p>
                        <p class="text-xs text-slate-500 font-medium">m² Luas Gudang Batam</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-900 tabular-nums">99.4<span class="text-blue-600 text-lg">%</span></p>
                        <p class="text-xs text-slate-500 font-medium">On-Time SLA Delivery</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-900 tabular-nums">24<span class="text-blue-600 text-lg">/7</span></p>
                        <p class="text-xs text-slate-500 font-medium">Port Control & Tracking</p>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Quick Track Resi Box (Redirects to /lacak-resi) -->
            <div class="lg:col-span-5" x-data="{ trackingCode: '{{ $defaultResi }}' }">
                <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200 p-6 sm:p-7 shadow-xs relative">
                    <!-- Header Card -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600">
                                <i data-lucide="search" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Quick Track Resi</h3>
                                <p class="text-[11px] text-slate-500">Pelacakan Kontainer & Kargo Domestik</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded">
                            Live Tracking
                        </span>
                    </div>

                    <!-- Input Resi Form -->
                    <form action="{{ route('public.tracking') }}" method="GET" class="mt-4 space-y-3">
                        <div>
                            <label for="resi" class="block text-xs font-semibold text-slate-700 mb-1">Nomor Resi / Kontainer / B/L</label>
                            <div class="relative">
                                <input type="text" 
                                       name="resi" 
                                       id="resi"
                                       x-model="trackingCode"
                                       placeholder="Contoh: DTS-01112026889" 
                                       required
                                       class="w-full pl-3.5 pr-10 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-lg text-slate-900 font-medium tracking-wide focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent tabular-nums">
                                <button type="submit" class="absolute right-1.5 top-1.5 p-1.5 text-white bg-blue-600 hover:bg-blue-700 rounded-md transition-colors" title="Lacak Kargo">
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span>Coba resi:</span>
                                @if(isset($sampleResis) && count($sampleResis) > 0)
                                    @foreach($sampleResis as $sample)
                                        <button type="button" @click="trackingCode = '{{ $sample }}'" class="text-blue-600 font-mono underline hover:text-blue-800 font-bold bg-blue-50/80 px-1.5 py-0.5 rounded border border-blue-200">
                                            {{ $sample }}
                                        </button>
                                    @endforeach
                                @else
                                    <button type="button" @click="trackingCode = 'DTS-01112026001'" class="text-blue-600 font-mono underline hover:text-blue-800 font-bold">
                                        DTS-01112026001
                                    </button>
                                @endif
                            </p>
                        </div>

                        <div class="pt-2">
                            <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm transition-colors">
                                <i data-lucide="search" class="w-4 h-4"></i>
                                <span>Buka Halaman Pelacakan Lengkap</span>
                            </button>
                        </div>
                    </form>

                    <!-- Preview Cuplikan Status Terakhir -->
                    <div class="mt-4 pt-4 border-t border-slate-100 bg-slate-50/80 rounded-lg p-3.5 border border-slate-200 text-xs">
                        <div class="flex items-center justify-between text-[11px] mb-1.5">
                            <span class="text-slate-500 font-medium">Contoh Posisi Terkini:</span>
                            <span class="font-bold text-sky-700 bg-sky-50 px-2 py-0.5 rounded border border-sky-200">Transit Priok</span>
                        </div>
                        <p class="font-bold text-slate-800">Kapal MV Nusantara Carrier Bersandar</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Dermaga 102 Pelabuhan Tanjung Priok, Jakarta</p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>

<!-- Section Ringkasan Keunggulan FTZ Batam -->
<section class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mb-12">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2.5 py-1 rounded border border-blue-200">
                Keunggulan Spesifik Batam
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                Keahlian Kepabeanan & Infrastruktur Terintegrasi
            </h2>
            <p class="text-sm sm:text-base text-slate-600 mt-2 leading-relaxed">
                Kawasan Perdagangan Bebas dan Pelabuhan Bebas Batam menuntut kepatuhan regulasi pabean yang ketat. DTS memastikan pengiriman Anda aman tanpa denda atau hambatan operasional.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs hover:shadow-sm transition-shadow">
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <i data-lucide="warehouse" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-2">Gudang Hub 10.000+ m²</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Terletak strategis di kawasan industri Batu Ampar & Kabil dengan standar keamanan 24 jam CCTV, hydraulic loading docks, dan sistem barcode WMS.
                </p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs hover:shadow-sm transition-shadow">
                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                    <i data-lucide="stamp" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-2">Kepabeanan PPFTZ-03 Akurat</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Pengurusan dokumen pabean pengeluaran barang dari Kawasan Bebas Batam ke Tempat Lain Dalam Daerah Pabean (TLDDP) secara cepat dan transparan via CEISA 4.0.
                </p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs hover:shadow-sm transition-shadow">
                <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center mb-4">
                    <i data-lucide="network" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-2">Jaringan Multimoda Terluas</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Kombinasi kapal kontainer reguler, penyeberangan Ro-Ro via Sekupang, charter tongkang, serta kargo udara harian dari Bandara Hang Nadim.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Section Cuplikan 6 Layanan Multimoda -->
<section class="py-16 bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-12 gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2.5 py-1 rounded border border-blue-200">
                    Solusi Lengkap
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                    Layanan Logistik Multimoda Kami
                </h2>
                <p class="text-sm text-slate-600 mt-2">
                    Skalabilitas pengiriman kargo mulai dari konsolidasi LCL hingga carter kapal dan penanganan alat berat.
                </p>
            </div>
            <a href="{{ route('public.services') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:text-blue-700 group">
                <span>Lihat Spesifikasi 6 Layanan</span>
                <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- 1 -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 hover:border-slate-300 hover:shadow-sm transition-all">
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                    <i data-lucide="container" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Pengiriman Laut (Sea Freight)</h3>
                <p class="text-xs text-slate-600 leading-relaxed mb-3">Kontainer FCL 20ft/40ft & konsolidasi LCL reguler rute Batam ke Jakarta, Surabaya, Belawan, Makassar & Balikpapan.</p>
                <a href="{{ route('public.services') }}#sea-freight" class="text-xs font-bold text-blue-600 flex items-center gap-1">Pelajari lebih lanjut &rarr;</a>
            </div>
            <!-- 2 -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 hover:border-slate-300 hover:shadow-sm transition-all">
                <div class="w-10 h-10 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center mb-3">
                    <i data-lucide="plane" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Pengiriman Udara (Priority Air)</h3>
                <p class="text-xs text-slate-600 leading-relaxed mb-3">Kargo udara kilat via Bandara Hang Nadim (BTH) untuk komponen penting manufaktur dengan lead time 24 jam.</p>
                <a href="{{ route('public.services') }}#air-cargo" class="text-xs font-bold text-blue-600 flex items-center gap-1">Pelajari lebih lanjut &rarr;</a>
            </div>
            <!-- 3 -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 hover:border-slate-300 hover:shadow-sm transition-all">
                <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center mb-3">
                    <i data-lucide="truck" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Pengiriman Darat & Truk Ro-Ro</h3>
                <p class="text-xs text-slate-600 leading-relaxed mb-3">Armada truk box & trailer via kapal penyeberangan Ro-Ro Sekupang menghubungkan Batam dengan daratan Sumatera.</p>
                <a href="{{ route('public.services') }}#land-trucking" class="text-xs font-bold text-blue-600 flex items-center gap-1">Pelajari lebih lanjut &rarr;</a>
            </div>
        </div>
    </div>
</section>

<!-- Section Klien Korporat -->
<section class="py-14 bg-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-6">
            Dipercaya Oleh Perusahaan Multinasional & Industri Manufaktur Batam
        </p>
        <div class="flex flex-wrap items-center justify-center gap-4 sm:gap-6">
            @foreach($featuredClients as $client)
                <div class="px-4 py-2.5 bg-white rounded-lg border border-slate-200 font-bold text-xs text-slate-700 shadow-2xs">
                    {{ $client }}
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Section CTA Cek Tarif -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-8 sm:p-12 flex flex-col md:flex-row items-center justify-between gap-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">Kalkulator Tarif Online</span>
                <h3 class="text-2xl font-bold text-slate-900 mt-2">Butuh Estimasi Biaya Pengiriman Sekarang?</h3>
                <p class="text-sm text-slate-600 mt-1 max-w-xl">Gunakan kalkulator kami untuk menghitung perkiraan tarif kargo laut, udara, atau darat dari Batam ke seluruh Indonesia.</p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('public.rates') }}" class="px-5 py-3 text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm">
                    Buka Kalkulator Tarif &rarr;
                </a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Inisialisasi Interactive Particle Network Canvas pada Hero Container
        initParticleNetwork('particle-network', 'hero-container');
    });
</script>
@endpush
