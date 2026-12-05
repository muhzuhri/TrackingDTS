@extends('layouts.dashboard')

@section('title', 'Input Booking Kargo B2B & FTZ - CS DTS')
@section('page_title', 'Pendaftaran Pengiriman Kargo & Kepabeanan FTZ')

@section('content')
<div class="max-w-6xl mx-auto space-y-6"
     x-data="bookingApp()"
     x-init="init()">

    <!-- Top Action Bar -->
    <div class="flex items-center justify-between pb-2">
        <a href="{{ route('dashboard.cs') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard CS</span>
        </a>
        <div class="flex items-center gap-2">
            <span class="text-xs text-slate-500">Nomor Resi Berikutnya:</span>
            <span class="px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-xs font-extrabold text-blue-700 tabular-nums">
                {{ $nextResi }}
            </span>
        </div>
    </div>

    <!-- Booking Form Card -->
    <form action="{{ route('dashboard.cs.booking.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
        @csrf
        {{-- Hidden field: tanggal rencana = hari ini --}}
        <input type="hidden" name="tanggal_rencana" value="{{ date('Y-m-d') }}">

        @if(isset($prefillOrder) && $prefillOrder)
            <input type="hidden" name="customer_order_id" value="{{ $prefillOrder->id }}">
            <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="sparkles" class="w-5 h-5 text-blue-600 shrink-0"></i>
                    <div>
                        <span class="font-bold">Memproses Pengajuan Pelanggan:</span>
                        <span>PO <strong>{{ $prefillOrder->nomor_po }}</strong> dari <strong>{{ $prefillOrder->user->name }}</strong></span>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-600 text-white">Pre-filled Otomatis</span>
            </div>
        @endif

        {{-- Tampilkan Error Validasi --}}
        @if (isset($errors) && $errors->any())
        <div class="bg-rose-50 border border-rose-300 rounded-xl p-4 flex gap-3">
            <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-sm font-bold text-rose-700 mb-1">Form belum lengkap atau ada kesalahan:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li class="text-xs text-rose-600">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif

        {{-- Tampilkan Error Server (gagal simpan) --}}
        @if (session('error'))
        <div class="bg-rose-50 border border-rose-300 rounded-xl p-4 flex gap-3">
            <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
            <p class="text-xs font-semibold text-rose-700">{{ session('error') }}</p>
        </div>
        @endif

        {{-- Section 1: Shipper & Consignee --}}
        @include('cs.input-booking.partials.section-shipper-consignee')

        {{-- Section 2: Layanan Freight & Spesifikasi Kontainer --}}
        @include('cs.input-booking.partials.section-freight-rute')

        {{-- Section 3: Rincian Barang Muatan --}}
        @include('cs.input-booking.partials.section-items')

        {{-- Section 4: Perhitungan Tarif & Pajak FTZ Batam --}}
        @include('cs.input-booking.partials.section-pricing')

        <!-- Tombol Aksi Bawah Form -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('dashboard.cs') }}" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-800 bg-white border border-slate-300 rounded-xl shadow-2xs hover:bg-slate-50 transition-colors">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md hover:shadow-lg transition-all flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span>Simpan & Terbitkan Resi / Invoice B2B</span>
            </button>
        </div>
    </form>
</div>

{{-- Data JSON Konfigurasi untuk JS Terpisah --}}
<script type="application/json" id="cs-input-booking-config">
    {!! json_encode([
        'batamZonesConfig' => \App\Models\Shipment::BATAM_FCL_ZONES,
        'provincesList' => $provincesList ?? config('wilayah.provinces', []),
        'prefillReceiver' => (isset($prefillOrder) && $prefillOrder) ? [
            'alamat' => $prefillOrder->penerima_alamat,
            'provinsi' => $prefillOrder->penerima_provinsi,
            'kota' => $prefillOrder->penerima_kota,
            'kecamatan' => $prefillOrder->penerima_kecamatan,
            'kelurahan' => $prefillOrder->penerima_kelurahan,
            'kode_pos' => $prefillOrder->penerima_kode_pos,
            'lat' => $prefillOrder->penerima_lat ? number_format((float)$prefillOrder->penerima_lat, 7, '.', '') : null,
            'lng' => $prefillOrder->penerima_lng ? number_format((float)$prefillOrder->penerima_lng, 7, '.', '') : null,
        ] : null,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
</script>
@endsection

@push('scripts')
    @vite('resources/js/cs/input-booking/input-booking.js')
@endpush
