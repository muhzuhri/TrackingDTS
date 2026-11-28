@extends('layouts.dashboard')

@section('title', 'Detail Pengajuan Pengiriman')

@section('content')
<div class="space-y-6">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('dashboard.customer') }}" class="hover:text-blue-600">Dashboard Pesanan</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Detail PO: {{ $order->nomor_po }}</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Detail Pengajuan Pengiriman</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Status pengajuan dan progres pembuatan booking oleh Customer Service DTS.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.customer') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Daftar</span>
            </a>
            @if($order->shipment)
                <a href="{{ route('public.tracking', ['resi' => $order->shipment->no_resi]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-2xs transition-colors">
                    <i data-lucide="navigation" class="w-4 h-4"></i>
                    <span>Buka Pelacakan Publik</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Status Banner -->
    <div class="p-4 rounded-xl border {{ $order->shipment ? 'bg-blue-50/70 border-blue-200' : 'bg-amber-50/70 border-amber-200' }} flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-lg {{ $order->shipment ? 'bg-blue-600 text-white' : 'bg-amber-500 text-white' }} flex items-center justify-center shrink-0">
                <i data-lucide="{{ $order->shipment ? 'check-check' : 'clock' }}" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider {{ $order->shipment ? 'text-blue-700' : 'text-amber-800' }}">
                    Status Pengajuan: {{ $order->shipment ? 'BOOKING TELAH DITERBITKAN' : 'MENUNGGU TINJAUAN CS' }}
                </p>
                <p class="text-sm font-semibold text-slate-900 mt-0.5">
                    @if($order->shipment)
                        Nomor Resi: <span class="font-mono text-blue-700 font-bold text-base">{{ $order->shipment->no_resi }}</span>
                        — Status Terkini: <span class="text-emerald-700 font-bold">{{ $order->shipment->status }}</span>
                    @else
                        Pengajuan Anda telah diterima pada {{ $order->created_at->format('d M Y, H:i') }} WIB dan sedang dalam antrean proses CS.
                    @endif
                </p>
            </div>
        </div>

        @if($order->shipment)
            <div class="text-right">
                <span class="text-xs text-slate-500">Estimasi Tiba (ETA):</span>
                <p class="text-sm font-bold text-slate-800">{{ $order->shipment->eta ? $order->shipment->eta->format('d M Y') : 'Menunggu Jadwal Kapal' }}</p>
            </div>
        @endif
    </div>

    <!-- Grid Detail Data -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Sisi Kiri: Informasi Kesepakatan & Penerima -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Box Referensi Kesepakatan -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4 text-blue-600"></i>
                    <span>1. Referensi Dokumen & Kesepakatan</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nomor Penawaran DTS</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $order->nomor_penawaran }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nomor Purchase Order (PO)</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $order->nomor_po }}</span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block text-[11px]">Nama Perusahaan Pemohon / Pengirim</span>
                        <span class="font-semibold text-slate-800 block">{{ $order->user->name }} ({{ $order->user->email }})</span>
                    </div>
                </div>
            </div>

            <!-- Box Data Penerima (Consignee) -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                    <i data-lucide="building-2" class="w-4 h-4 text-blue-600"></i>
                    <span>2. Informasi Konsinyee & Alamat Tujuan</span>
                </h3>
                
                <div class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nama Perusahaan / Penerima</span>
                            <span class="font-bold text-slate-900 text-sm mt-0.5 block">{{ $order->penerima_nama }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">PIC & No. Telepon / WhatsApp</span>
                            <span class="font-semibold text-slate-800 mt-0.5 block">
                                {{ $order->penerima_pic ?? '-' }} • {{ $order->penerima_telepon }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <span class="text-slate-400 block text-[11px]">Alamat Lengkap Pengiriman</span>
                        <p class="font-medium text-slate-800 mt-1 leading-relaxed bg-slate-50 p-3 rounded-lg border border-slate-200">
                            {{ $order->penerima_alamat }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                        <div>
                            <span class="text-slate-400 block text-[10px]">Provinsi</span>
                            <span class="font-semibold text-slate-800">{{ $order->penerima_provinsi }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kota / Kabupaten</span>
                            <span class="font-semibold text-slate-800">{{ $order->penerima_kota }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kecamatan</span>
                            <span class="font-semibold text-slate-800">{{ $order->penerima_kecamatan }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kelurahan / Kode Pos</span>
                            <span class="font-semibold text-slate-800">{{ $order->penerima_kelurahan ?? '-' }} ({{ $order->penerima_kode_pos ?? '-' }})</span>
                        </div>
                    </div>

                    @if($order->catatan)
                        <div class="pt-2 border-t border-slate-100">
                            <span class="text-slate-400 block text-[11px]">Catatan Khusus Pengiriman:</span>
                            <p class="text-slate-700 italic mt-0.5">{{ $order->catatan }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sisi Kanan: Titik Koordinat Peta & Riwayat Pelacakan -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Box Lokasi Koordinat Peta -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600"></i>
                        <span>Titik Pinpoint Peta Tujuan</span>
                    </span>
                    @if($order->penerima_lat && $order->penerima_lng)
                        <span class="text-[10px] font-mono bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded border border-emerald-200">
                            {{ round($order->penerima_lat, 4) }}, {{ round($order->penerima_lng, 4) }}
                        </span>
                    @endif
                </h3>

                <div id="destMapStatic" class="w-full h-56 rounded-xl border border-slate-300 relative overflow-hidden bg-slate-100 shadow-2xs z-0"></div>
                <p class="text-[11px] text-slate-400 text-center">Pin marker tujuan pengiriman yang dipilih pada peta interaktif.</p>
            </div>

            <!-- Box Status Booking Jika Ada -->
            @if($order->shipment)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="truck" class="w-4 h-4 text-blue-600"></i>
                        <span>Detail Ekspedisi Terdaftar</span>
                    </h3>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Moda Layanan</span>
                            <span class="font-bold text-slate-800">{{ $order->shipment->moda_layanan }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Rute Pengiriman</span>
                            <span class="font-bold text-slate-800">{{ $order->shipment->kota_asal }} &rarr; {{ $order->shipment->kota_tujuan }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Pelabuhan Muat & Bongkar</span>
                            <span class="font-medium text-slate-800">{{ $order->shipment->port_of_loading ?? '-' }} &rarr; {{ $order->shipment->port_of_discharge ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="text-slate-500">Status Pembayaran</span>
                            <span class="font-bold {{ $order->shipment->payment?->status_pembayaran === 'Lunas' ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ $order->shipment->payment?->status_pembayaran ?? 'UNPAID' }}
                            </span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

    </div>

</div>

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const lat = {{ $order->penerima_lat ?? -6.2088 }};
    const lng = {{ $order->penerima_lng ?? 106.8456 }};
    const container = document.getElementById('destMapStatic');

    if (container && window.L) {
        const map = L.map(container).setView([lat, lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const icon = L.divIcon({
            className: 'custom-pin-marker',
            html: `
                <div style="background-color: #059669; width: 32px; height: 32px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); border: 2.5px solid #FFFFFF; box-shadow: 0 3px 8px rgba(0,0,0,0.35); display: flex; align-items: center; justify-content: center;">
                    <span style="transform: rotate(45deg); color: #FFFFFF; font-size: 13px; font-weight: 800;">B</span>
                </div>
            `,
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -32]
        });

        const marker = L.marker([lat, lng], { icon }).addTo(map);
        marker.bindPopup(`<strong>{{ $order->penerima_nama }}</strong><br>{{ $order->penerima_kota }}`).openPopup();

        setTimeout(() => map.invalidateSize(), 300);
    }
});
</script>
@endpush
@endsection
