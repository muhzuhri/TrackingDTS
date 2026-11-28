@extends('layouts.public')

@section('title', 'Kontak & Lokasi Hub - PT Dinamik Transindo Solusi (DTS Batam)')

@section('content')
<!-- Header Banner with Architectural Grid Lines -->
<section class="relative bg-white py-14 lg:py-20 border-b border-slate-200 overflow-hidden">
    <div class="absolute inset-0 architectural-grid opacity-50 pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-700 mb-4">
                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                Pusat Komunikasi & Layanan Pelanggan
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight">
                Hubungi Kami & Kunjungi Kantor Kami di Batam
            </h1>
            <p class="text-base sm:text-lg text-slate-600 mt-4 leading-relaxed">
                Tim operasional logistik, administrasi kepabeanan, dan customer service kami siap melayani kebutuhan pengiriman kargo Anda 24 jam sehari, 7 hari seminggu.
            </p>
        </div>
    </div>
</section>

<!-- 3 Kantor & Hub Batam -->
<section class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
            @foreach($offices as $office)
                <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-7 shadow-2xs flex flex-col justify-between">
                    <div>
                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded bg-blue-50 text-blue-700 border border-blue-200 mb-3">
                            {{ $office['type'] }}
                        </span>
                        <h3 class="text-base font-bold text-slate-900 mb-2">{{ $office['name'] }}</h3>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">{{ $office['address'] }}</p>

                        <div class="space-y-2 text-xs text-slate-600 pt-3 border-t border-slate-100">
                            <div class="flex items-center gap-2">
                                <i data-lucide="phone" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i>
                                <span class="font-medium text-slate-800">{{ $office['phone'] }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="message-circle" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                                <span class="font-medium text-slate-800">WA: {{ $office['whatsapp'] }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span class="text-slate-700">{{ $office['email'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 pt-1">
                                <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span class="text-[11px] text-slate-500">{{ $office['hours'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100">
                        <a href="https://mail.google.com/mail/?view=cm&fs=1&to=sales@dinamiktransindo.com&su={{ urlencode('Konsultasi Logistik - ' . $office['name']) }}" 
                           target="_blank"
                           rel="noopener noreferrer"
                           class="w-full flex items-center justify-center gap-1.5 py-2 px-3 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg border border-blue-200 transition-colors">
                            <i data-lucide="mail" class="w-3.5 h-3.5 text-blue-600"></i>
                            <span>Hubungi via Gmail</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Form Kirim Pesan & Konsultasi -->
        <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 shadow-xs">
            <div class="text-center max-w-xl mx-auto mb-8">
                <h2 class="text-2xl font-bold text-slate-900">Kirim Formulir Konsultasi Kargo</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Kami akan merespons dalam waktu maksimal 30 menit pada jam kerja.</p>
            </div>

            <form onsubmit="event.preventDefault(); alert('Terima kasih! Pesan Anda telah kami terima. Tim Customer Service DTS Batam akan segera menghubungi Anda.'); this.reset();" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap PIC *</label>
                        <input type="text" required placeholder="Nama Anda" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Pabrik *</label>
                        <input type="text" required placeholder="PT / CV Nama Perusahaan" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp Aktif *</label>
                        <input type="text" required placeholder="0812-xxxx-xxxx" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Perusahaan *</label>
                        <input type="email" required placeholder="nama@perusahaan.co.id" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kebutuhan Logistik *</label>
                    <select class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option>Pengiriman Kontainer Laut (FCL / LCL)</option>
                        <option>Kargo Udara Priority Express (NFO)</option>
                        <option>Pengiriman Darat & Truk Ro-Ro Sumatera</option>
                        <option>Sewa Pergudangan & WMS Batu Ampar</option>
                        <option>Jasa Kepabeanan PPFTZ-03 & CEISA 4.0</option>
                        <option>Proyek Charter Kapal Tongkang / Heavy Equipment</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pesan & Rincian Muatan *</label>
                    <textarea rows="4" required placeholder="Tuliskan rute asal, tujuan, estimasi berat, dan pertanyaan Anda..." class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                </div>

                <div class="pt-2 text-center">
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm transition-colors">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Kirim Pesan Konsultasi Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Section FAQ Singkat -->
<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10">
            <h3 class="text-2xl font-bold text-slate-900">Pertanyaan yang Sering Diajukan (FAQ)</h3>
            <p class="text-xs text-slate-500 mt-1">Seputar regulasi pengiriman kargo dari Kawasan Bebas Batam.</p>
        </div>

        <div class="space-y-4 text-xs">
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                <h4 class="font-bold text-slate-900 mb-1">Apakah setiap pengiriman barang keluar dari Batam wajib dokumen PPFTZ-03?</h4>
                <p class="text-slate-600 leading-relaxed">Ya, sesuai ketentuan PMK Kepabeanan Batam, seluruh pengeluaran barang dari Kawasan Perdagangan Bebas Batam menuju Tempat Lain Dalam Daerah Pabean (TLDDP) wajib dilengkapi dokumen pabean PPFTZ-03.</p>
            </div>
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                <h4 class="font-bold text-slate-900 mb-1">Berapa lama estimasi pengiriman kontainer laut Batam ke Jakarta?</h4>
                <p class="text-slate-600 leading-relaxed">Waktu tempuh pelayaran laut reguler dari Pelabuhan Batu Ampar ke Pelabuhan Tanjung Priok adalah 48 hingga 72 jam, dengan jadwal keberangkatan kapal 3 kali setiap minggu.</p>
            </div>
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                <h4 class="font-bold text-slate-900 mb-1">Apakah DTS melayani kargo berstatus Dangerous Goods (DG)?</h4>
                <p class="text-slate-600 leading-relaxed">Ya, tim logistik kami memiliki sertifikasi penanganan Dangerous Goods untuk moda laut maupun udara, lengkap dengan penyediaan material safety data sheet (MSDS) dan packaging tersertifikasi UN.</p>
            </div>
        </div>
    </div>
</section>
@endsection
