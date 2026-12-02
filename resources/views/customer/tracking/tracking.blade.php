@extends('layouts.dashboard')

@section('title', 'Lacak Barang & Status Kargo - Portal Pelanggan')

@push('styles')
    @vite('resources/css/cs/lacak-resi/lacak-resi.css')
@endpush

@section('content')
<div class="space-y-6" x-data="{
    showPhotoModal: false,
    photoModalTitle: '',
    photoModalUrl: '',
    openPhoto(url, title) {
        this.photoModalUrl = url;
        this.photoModalTitle = title;
        this.showPhotoModal = true;
    }
}">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('dashboard.customer') }}" class="hover:text-blue-600">Dashboard Pesanan</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Lacak Barang</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pusat Pelacakan Kargo Mitra</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pantau visual pergerakan rute multimodal, tahapan checkpoint, serta foto bukti muat &amp; serah terima secara real-time.
            </p>
        </div>

        <a href="{{ route('dashboard.customer') }}"
           class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    <!-- Pemilih Pengiriman Milik Akun Pelanggan (Tanpa Perlu Ketik Ulang) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
        <label for="resi_select" class="block text-xs font-bold text-slate-800 flex items-center justify-between">
            <span class="flex items-center gap-1.5">
                <i data-lucide="package" class="w-4 h-4 text-blue-600"></i>
                <span>Pilih Pengiriman Kargo Perusahaan Anda:</span>
            </span>
            <span class="text-[11px] font-normal text-slate-400">Total {{ $myOrders->count() }} kargo terdaftar</span>
        </label>

        @if($myOrders->isEmpty())
            <div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center space-y-2">
                <i data-lucide="inbox" class="w-8 h-8 text-slate-400 mx-auto"></i>
                <p class="text-xs font-bold text-slate-700">Belum ada pengiriman dengan nomor resi resmi</p>
                <p class="text-[11px] text-slate-500">Pengajuan pesanan Anda akan muncul di sini setelah CS menerbitkan nomor resi.</p>
                <a href="{{ route('dashboard.customer.orders.create') }}" class="inline-flex items-center gap-1.5 text-xs text-blue-600 hover:underline font-bold mt-2">
                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Buat Pengajuan Baru
                </a>
            </div>
        @else
            <form action="{{ route('dashboard.customer.tracking') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <select id="resi_select" name="resi" onchange="this.form.submit()"
                            class="w-full px-3 py-2.5 text-xs font-bold bg-slate-50 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white cursor-pointer">
                        @foreach($myOrders as $ord)
                            @if($ord->shipment)
                                <option value="{{ $ord->shipment->no_resi }}" {{ $selectedResi === $ord->shipment->no_resi ? 'selected' : '' }}>
                                    Resi: {{ $ord->shipment->no_resi }} | PO: {{ $ord->nomor_po }} &rarr; Penerima: {{ $ord->penerima_nama }} ({{ $ord->shipment->status }})
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                    <i data-lucide="navigation" class="w-4 h-4"></i>
                    <span>Tampilkan Pelacakan</span>
                </button>
            </form>
        @endif
    </div>

    @if($shipmentData)
        <!-- Kartu Ringkasan Status & Aksi Cetak Dokumen Resmi -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 font-mono font-extrabold text-sm border border-blue-200">
                            {{ $shipmentData['resi'] }}
                        </span>
                        <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $shipmentData['status_badge_class'] ?? 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                            {{ $shipmentData['status'] }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        Rute: <strong class="text-slate-800">{{ $shipmentData['origin_city'] ?? $shipmentData['origin'] ?? '-' }} &rarr; {{ $shipmentData['destination_city'] ?? $shipmentData['destination'] ?? '-' }}</strong> | Moda: <strong class="text-slate-800">{{ $shipmentData['service_mode'] ?? '-' }}</strong>
                    </p>
                </div>

                <!-- Tombol Aksi Dokumen Resmi Pelanggan -->
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $matchedCustomerOrder = $myOrders->firstWhere('shipment_id', $shipmentData['id']);
                    @endphp

                    @if($matchedCustomerOrder)
                        <!-- Cetak Resi / Surat Jalan -->
                        <a href="{{ route('dashboard.customer.orders.print.resi', $matchedCustomerOrder->id) }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold rounded-lg transition-colors">
                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                            <span>Cetak Resi &amp; Surat Jalan</span>
                        </a>

                        <!-- Cetak Invoice Tagihan (jika approved) -->
                        @if(($shipmentData['invoice_status'] ?? 'approved') === 'approved')
                            <a href="{{ route('dashboard.customer.orders.print.invoice', $matchedCustomerOrder->id) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold rounded-lg transition-colors">
                                <i data-lucide="file-check" class="w-3.5 h-3.5"></i>
                                <span>Cetak Invoice</span>
                            </a>
                        @else
                            <span class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-400 text-xs flex items-center gap-1" title="Invoice masih dalam antrean verifikasi Finance">
                                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                <span>Invoice Menunggu Rilis</span>
                            </span>
                        @endif

                        <a href="{{ route('public.tracking', ['resi' => $shipmentData['resi']]) }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            <span>Buka Lacak Publik</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Macro Status Progress Stepper (4-5 Tahap Universal) -->
            <div class="py-2">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-center text-xs">
                    @php
                        $macroStages = [
                            'Booking Diterima' => '1. Booking Diterima',
                            'Pick Up / Penjemputan' => '2. Pick Up Kargo',
                            'Dalam Perjalanan & Transit' => '3. Transit & Perjalanan',
                            'Proses Pengantaran Akhir' => '4. Pengantaran Akhir',
                            'Selesai (POD)' => '5. Selesai (POD)',
                        ];
                        $currentMacro = $shipmentData['status'] ?? 'Dalam Perjalanan & Transit';
                        $stageKeys = array_keys($macroStages);
                        $currentIdx = array_search($currentMacro, $stageKeys);
                        if ($currentIdx === false) $currentIdx = 2; // Default transit
                    @endphp

                    @foreach($macroStages as $mKey => $mLabel)
                        @php
                            $loopIdx = array_search($mKey, $stageKeys);
                            $isDone = $loopIdx < $currentIdx || ($loopIdx === 4 && in_array($currentMacro, ['Selesai', 'Terkirim', 'Selesai (POD)']));
                            $isCurrent = $loopIdx === $currentIdx && !$isDone;
                        @endphp
                        <div class="p-2.5 rounded-xl border {{ $isCurrent ? 'bg-blue-50 border-blue-300 text-blue-900 font-bold shadow-2xs' : ($isDone ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-400') }}">
                            <div class="flex items-center justify-center gap-1.5 mb-1">
                                <i data-lucide="{{ $isDone ? 'check-circle' : ($isCurrent ? 'navigation' : 'circle') }}" class="w-4 h-4 {{ $isCurrent ? 'text-blue-600 animate-pulse' : ($isDone ? 'text-emerald-600' : 'text-slate-300') }}"></i>
                            </div>
                            <span class="text-[11px] leading-tight block">{{ $mLabel }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- PETA LEAFLET PELACAKAN MULTIMODAL -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="map" class="w-4 h-4 text-blue-600"></i>
                    <span>Visualisasi Peta Rute &amp; Segmen Multimodal</span>
                </h3>
                <span class="text-[11px] text-slate-400 font-mono">
                    Origin: ({{ number_format((float)$shipmentData['origin_lat'], 4) }}, {{ number_format((float)$shipmentData['origin_lng'], 4) }}) &rarr; Dest: ({{ number_format((float)$shipmentData['dest_lat'], 4) }}, {{ number_format((float)$shipmentData['dest_lng'], 4) }})
                </span>
            </div>

            <!-- Wadah Peta Leaflet Pelacakan (Menggunakan Engine Peta yang Sama dengan CS Lacak Resi) -->
            <div id="routeMap" class="w-full h-80 sm:h-96 rounded-xl border border-slate-200 overflow-hidden relative shadow-inner z-0"></div>

            <!-- Legend Moda -->
            <div class="flex flex-wrap items-center justify-center gap-4 text-xs text-slate-600 pt-2 border-t border-slate-100">
                <span class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-blue-600"></span> Pin A: Pengirim
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-sky-500"></span> Pin T: Transit / Pelabuhan
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-emerald-600"></span> Pin B: Penerima
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-5 h-1 bg-amber-500 rounded"></span> Darat (Truk 🚚)
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-5 h-1 border-b-2 border-dashed border-blue-600"></span> Laut (Kapal 🚢)
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-5 h-1 border-b-2 border-dashed border-purple-600"></span> Udara (Pesawat ✈️)
                </span>
            </div>
        </div>

        <!-- TIMELINE CHECKPOINT DINAMIS & BUKTI FOTO AWAL / AKHIR -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Sisi Kiri: Riwayat Checkpoint Dinamis -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <i data-lucide="activity" class="w-4 h-4 text-blue-600"></i>
                    <span>Riwayat Checkpoint Perjalanan Kargo</span>
                </h3>

                @php
                    $checkpoints = $shipmentData['checkpoints'] ?? [];
                @endphp

                @if(empty($checkpoints))
                    <div class="p-8 text-center text-slate-400">
                        <i data-lucide="clock" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                        <p class="text-xs font-semibold text-slate-600">Belum ada checkpoint riwayat perjalanan</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Pembaruan checkpoint oleh tim kurir/armada akan tercatat di sini.</p>
                    </div>
                @else
                    <div class="relative border-l-2 border-blue-100 ml-4 pl-5 space-y-6">
                        @foreach($checkpoints as $cIdx => $cp)
                            <div class="relative">
                                <!-- Marker Dot -->
                                <div class="absolute -left-[27px] top-0 w-3.5 h-3.5 rounded-full {{ $cIdx === 0 ? 'bg-blue-600 ring-4 ring-blue-100 animate-pulse' : 'bg-slate-300' }}"></div>
                                
                                <div class="space-y-1">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                        <p class="text-xs font-bold text-slate-900">{{ $cp['title'] ?? 'Pembaruan Status' }}</p>
                                        <span class="text-[10px] text-slate-400 font-mono">
                                            {{ !empty($cp['happened_at']) ? \Carbon\Carbon::parse($cp['happened_at'])->format('d M Y, H:i') : '-' }} WIB
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600">{{ $cp['description'] ?? '-' }}</p>
                                    @if(!empty($cp['location_name']))
                                        <p class="text-[11px] text-blue-700 font-semibold flex items-center gap-1">
                                            <i data-lucide="map-pin" class="w-3 h-3"></i>
                                            <span>{{ $cp['location_name'] }}</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Sisi Kanan: Bukti Foto Pengambilan Awal & POD Serah Terima -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Foto Bukti Pengambilan Awal -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                        <i data-lucide="camera" class="w-4 h-4 text-blue-600"></i>
                        <span>Bukti Pengambilan Awal (Pickup)</span>
                    </h4>

                    @if(!empty($shipmentData['pickup_photo']))
                        <div class="space-y-2">
                            <img src="{{ asset('storage/' . $shipmentData['pickup_photo']) }}"
                                 alt="Bukti Pickup"
                                 @click="openPhoto('{{ asset('storage/' . $shipmentData['pickup_photo']) }}', 'Bukti Pengambilan Awal')"
                                 class="w-full h-44 object-cover rounded-xl border border-slate-200 cursor-pointer hover:opacity-95 transition-opacity">
                            <p class="text-[11px] text-slate-400 text-center">Klik foto untuk melihat ukuran penuh</p>
                        </div>
                    @else
                        <div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-slate-400 text-xs">
                            <i data-lucide="image" class="w-6 h-6 mx-auto mb-1 text-slate-300"></i>
                            <span>Foto pickup awal belum diunggah</span>
                        </div>
                    @endif
                </div>

                <!-- Foto Bukti Serah Terima Akhir (POD) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-800 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                        <span>Bukti Serah Terima Akhir (POD)</span>
                    </h4>

                    @if(!empty($shipmentData['pod_photo']))
                        <div class="space-y-2">
                            <img src="{{ asset('storage/' . $shipmentData['pod_photo']) }}"
                                 alt="Bukti POD"
                                 @click="openPhoto('{{ asset('storage/' . $shipmentData['pod_photo']) }}', 'Bukti Serah Terima Akhir (POD)')"
                                 class="w-full h-44 object-cover rounded-xl border border-slate-200 cursor-pointer hover:opacity-95 transition-opacity">
                            <p class="text-[11px] text-slate-400 text-center">Klik foto untuk melihat ukuran penuh</p>
                        </div>
                    @else
                        <div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-slate-400 text-xs">
                            <i data-lucide="shield-check" class="w-6 h-6 mx-auto mb-1 text-slate-300"></i>
                            <span>Foto POD serah terima belum tersedia</span>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    @endif

    <!-- Modal Pratinjau Foto Bukti Ukuran Penuh -->
    <div x-show="showPhotoModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-xs">
        <div @click.outside="showPhotoModal = false"
             class="bg-white rounded-2xl max-w-2xl w-full p-4 shadow-2xl border border-slate-200 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h4 class="text-xs font-bold text-slate-900" x-text="photoModalTitle"></h4>
                <button type="button" @click="showPhotoModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <img :src="photoModalUrl" alt="Pratinjau Foto" class="w-full max-h-[70vh] object-contain rounded-xl bg-slate-50">
        </div>
    </div>

</div>

{{-- Data JSON Rute Shipment untuk Peta Leaflet Pelanggan --}}
@if($shipmentData)
<script type="application/json" id="customer-tracking-data">
    {!! json_encode($shipmentData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
</script>
@endif
@endsection

@push('scripts')
@if($shipmentData)
<script id="cs-lacak-resi-config" type="application/json">
    {!! json_encode([
        'resi' => $shipmentData['resi'] ?? '',
        'origin' => $shipmentData['origin'] ?? 'Batam',
        'destination' => $shipmentData['destination'] ?? 'Jakarta',
        'originLat' => $shipmentData['origin_lat'] ?? ($shipmentData['raw']->origin_lat ?? null),
        'originLng' => $shipmentData['origin_lng'] ?? ($shipmentData['raw']->origin_lng ?? null),
        'destLat' => $shipmentData['dest_lat'] ?? ($shipmentData['raw']->dest_lat ?? null),
        'destLng' => $shipmentData['dest_lng'] ?? ($shipmentData['raw']->dest_lng ?? null),
        'stageNum' => $shipmentData['current_stage_number'] ?? 3,
        'serviceMode' => strtolower($shipmentData['service_mode'] ?? 'laut'),
        'status' => strtolower($shipmentData['status'] ?? ''),
        'statusBadge' => $shipmentData['status_badge'] ?? ($shipmentData['status'] ?? ''),
        'fleetName' => $shipmentData['fleet_name'] ?: 'Armada DTS',
        'legs' => $shipmentData['legs'] ?? [],
        'etdRaw' => $shipmentData['etd_raw'] ?? null,
        'etaRaw' => $shipmentData['eta_raw'] ?? null,
        'cacheRouteUrl' => route('public.tracking.cacheRoute'),
        'csrfToken' => csrf_token(),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
</script>
@vite('resources/js/cs/lacak-resi/lacak-resi.js')
@endif
@endpush
