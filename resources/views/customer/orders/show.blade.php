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

            @if(in_array($order->status, ['menunggu_cs', 'revision_needed']))
                <a href="{{ route('dashboard.customer.orders.edit', $order->id) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold rounded-lg shadow-2xs transition-colors">
                    <i data-lucide="edit-3" class="w-4 h-4"></i>
                    <span>Edit Pengajuan</span>
                </a>

                <form action="{{ route('dashboard.customer.orders.destroy', $order->id) }}" method="POST"
                      onsubmit="return confirm('Apakah Anda yakin ingin membatalkan dan menghapus pengajuan pengiriman ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        <span>Batalkan</span>
                    </button>
                </form>
            @endif

            @if($order->shipment)
                <a href="{{ route('dashboard.customer.tracking', ['resi' => $order->shipment->no_resi]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-2xs transition-colors">
                    <i data-lucide="map-pin" class="w-4 h-4"></i>
                    <span>Lacak Barang Saya</span>
                </a>
                <a href="{{ route('public.tracking', ['resi' => $order->shipment->no_resi]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                    <span>Lacak Publik</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Banner Catatan Revisi dari CS jika status revision_needed -->
    @if($order->status === 'revision_needed' || $order->cs_notes)
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs sm:text-sm flex items-start justify-between gap-4 shadow-2xs">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <p class="font-bold text-rose-950 text-sm">Perlu Revisi Dokumen / Data Pengajuan</p>
                    <p class="text-rose-800 mt-1 font-medium leading-relaxed">
                        Catatan dari Tim CS DTS: <span class="bg-white/80 px-2 py-0.5 rounded border border-rose-200 font-bold text-rose-950">"{{ $order->cs_notes }}"</span>
                    </p>
                    <p class="text-[11px] text-rose-600 mt-1">Silakan klik tombol <strong>Edit Pengajuan</strong> di atas untuk memperbaiki nomor penawaran, mengunggah ulang dokumen, atau menyesuaikan titik lokasi.</p>
                </div>
            </div>
            <a href="{{ route('dashboard.customer.orders.edit', $order->id) }}"
               class="shrink-0 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-lg shadow-xs transition-colors">
                Perbaiki Sekarang
            </a>
        </div>
    @endif

    <!-- Status Banner -->
    <div class="p-4 rounded-xl border {{ $order->shipment ? 'bg-blue-50/70 border-blue-200' : ($order->status === 'revision_needed' ? 'bg-rose-50/70 border-rose-200' : 'bg-amber-50/70 border-amber-200') }} flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-lg {{ $order->shipment ? 'bg-blue-600 text-white' : ($order->status === 'revision_needed' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white') }} flex items-center justify-center shrink-0">
                <i data-lucide="{{ $order->shipment ? 'check-check' : ($order->status === 'revision_needed' ? 'alert-triangle' : 'clock') }}" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider {{ $order->shipment ? 'text-blue-700' : ($order->status === 'revision_needed' ? 'text-rose-700' : 'text-amber-800') }}">
                    Status Pengajuan: {{ $order->shipment ? 'BOOKING TELAH DITERBITKAN' : ($order->status === 'revision_needed' ? 'PERLU REVISI DOKUMEN / DATA' : 'MENUNGGU TINJAUAN CS') }}
                </p>
                <p class="text-sm font-semibold text-slate-900 mt-0.5">
                    @if($order->shipment)
                        Nomor Resi: <span class="font-mono text-blue-700 font-bold text-base">{{ $order->shipment->no_resi }}</span>
                        — Status Terkini: <span class="text-emerald-700 font-bold">{{ $order->shipment->status }}</span>
                    @elseif($order->status === 'revision_needed')
                        Pengajuan Anda membutuhkan perbaikan berkas/data sesuai catatan CS di atas.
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
                        @if($order->file_penawaran)
                            <a href="{{ asset('storage/' . $order->file_penawaran) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 mt-2 px-2.5 py-1 text-[11px] font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-md transition-colors">
                                <i data-lucide="file-text" class="w-3.5 h-3.5 text-blue-600"></i>
                                <span>Lihat Berkas Penawaran</span>
                            </a>
                        @else
                            <span class="text-[11px] text-slate-400 italic block mt-1">Tanpa lampiran berkas</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nomor Purchase Order (PO)</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $order->nomor_po }}</span>
                        @if($order->file_po)
                            <a href="{{ asset('storage/' . $order->file_po) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 mt-2 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-md transition-colors">
                                <i data-lucide="paperclip" class="w-3.5 h-3.5 text-emerald-600"></i>
                                <span>Lihat Berkas PO</span>
                            </a>
                        @else
                            <span class="text-[11px] text-slate-400 italic block mt-1">Tanpa lampiran berkas</span>
                        @endif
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

            <!-- Box Status Booking & Akses Unduh Dokumen Resmi -->
            @if($order->shipment)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i data-lucide="truck" class="w-4 h-4 text-blue-600"></i>
                        <span>Detail Ekspedisi & Dokumen Resmi</span>
                    </h3>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Nomor Resi Resmi</span>
                            <span class="font-mono font-bold text-blue-700">{{ $order->shipment->no_resi }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Moda Layanan</span>
                            <span class="font-bold text-slate-800">{{ $order->shipment->moda_layanan }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Rute Pengiriman</span>
                            <span class="font-bold text-slate-800">{{ $order->shipment->kota_asal }} &rarr; {{ $order->shipment->kota_tujuan }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Status Pembayaran</span>
                            <span class="font-bold {{ $order->shipment->payment?->status_pembayaran === 'Lunas' ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ $order->shipment->payment?->status_pembayaran ?? 'UNPAID' }}
                            </span>
                        </div>
                    </div>

                    <!-- Tombol Aksi Dokumen Resmi Pelanggan -->
                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Berkas Dokumen Resmi Pelanggan:</span>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <!-- Cetak Resi / Surat Jalan -->
                            <a href="{{ route('dashboard.customer.orders.print.resi', $order->id) }}" target="_blank"
                               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold rounded-lg transition-colors">
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                <span>Cetak Resi &amp; Surat Jalan</span>
                            </a>

                            <!-- Cetak Commercial Invoice (jika approved) -->
                            @if(($order->shipment->invoice_status ?? 'approved') === 'approved')
                                <a href="{{ route('dashboard.customer.orders.print.invoice', $order->id) }}" target="_blank"
                                   class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold rounded-lg transition-colors">
                                    <i data-lucide="file-check" class="w-3.5 h-3.5"></i>
                                    <span>Cetak Invoice Tagihan</span>
                                </a>
                            @else
                                <div class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-400 text-[11px] flex items-center justify-center gap-1" title="Invoice sedang dalam proses review Finance/Admin">
                                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                    <span>Invoice Menunggu Rilis</span>
                                </div>
                            @endif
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
document.addEventListener('DOMContentLoaded', async () => {
    const lat = {{ $order->penerima_lat ?? -6.2088 }};
    const lng = {{ $order->penerima_lng ?? 106.8456 }};
    const container = document.getElementById('destMapStatic');

    if (container) {
        const L = window.L || (window.loadLeaflet ? await window.loadLeaflet() : null);
        if (!L) return;
        const map = L.map(container).setView([lat, lng], 13);
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => map.invalidateSize()).observe(container);
        }
        setTimeout(() => map.invalidateSize(), 200);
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
