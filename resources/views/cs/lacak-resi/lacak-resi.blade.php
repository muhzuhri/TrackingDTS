@extends('layouts.dashboard')

@section('title', 'Lacak Resi & Rute GPS - CS DTS')
@section('page_title', 'Pusat Pelacakan Kargo & Peta Rute')
@section('page_subtitle', 'Pantau posisi armada aktual di peta Leaflet GPS, tahapan status kargo, dan riwayat checkpoint perjalanan')

@push('styles')
    @vite('resources/css/cs/lacak-resi/lacak-resi.css')
@endpush

@section('content')
<div class="space-y-6" @open-stage-detail.window="openStageDetail($event.detail)" x-data="{
    showCheckpointModal: false,
    showPhotoModal: false,
    showStageDetailModal: false,
    selectedStageDetail: null,
    photoModalTitle: '',
    photoModalUrl: '',
    selectedMacroStatus: '{{ $shipment['status'] ?? 'Dalam Perjalanan & Transit' }}',
    openPhoto(url, title) {
        this.photoModalUrl = url;
        this.photoModalTitle = title;
        this.showPhotoModal = true;
    },
    openStageDetail(detail) {
        this.selectedStageDetail = detail;
        this.showStageDetailModal = true;
    }
}">

    <!-- Search Box Card (Smart Resi Search) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs">
        <form action="{{ route('dashboard.cs.tracking') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </span>
                <input type="text" 
                       name="resi" 
                       value="{{ $search ?? '' }}" 
                       placeholder="Cari berdasarkan Nomor Resi (misal: DTS-01112026001), B/L, atau Nomor Kontainer..." 
                       class="w-full pl-11 pr-4 py-3 text-sm bg-slate-50 border border-slate-300 rounded-xl text-slate-900 font-bold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 tabular-nums">
            </div>
            <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-xs rounded-xl shadow-sm transition-colors flex items-center justify-center gap-2">
                <i data-lucide="search" class="w-4 h-4"></i>
                <span>Cari Status Resi</span>
            </button>
        </form>

        <!-- Sampel Resi Cepat dari Database -->
        <div class="flex flex-wrap items-center gap-2 mt-3 text-xs text-slate-500">
            <span class="text-slate-400">Sampel resi aktif:</span>
            @foreach($sampleResiList ?? ['DTS-01112026001', 'DTS-01112026002', 'DTS-01112026003'] as $idx => $sResi)
                <a href="{{ route('dashboard.cs.tracking', ['resi' => $sResi]) }}" class="text-blue-600 font-semibold underline hover:text-blue-800 tabular-nums">
                    {{ $sResi }}
                </a>
                @if(!$loop->last)
                    <span class="text-slate-300">•</span>
                @endif
            @endforeach
        </div>
    </div>

    @if($shipment)
        <!-- Detail Header Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-200 gap-4">
                <div>
                    
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $shipment['resi'] ?? ($shipment['no_resi'] ?? '') }}</h2>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                        <span>No. B/L: <strong class="text-slate-800 font-mono">{{ $shipment['no_bl'] }}</strong></span>
                        @if(!empty($shipment['container_spec']) || (!empty($shipment['no_container']) && $shipment['no_container'] !== '-'))
                            <span>• Kontainer: 
                                @if(!empty($shipment['container_spec']))
                                    <strong class="text-indigo-700 font-semibold">{{ $shipment['container_spec'] }}</strong>
                                @endif
                                @if(!empty($shipment['no_container']) && $shipment['no_container'] !== '-')
                                    <strong class="text-blue-600 font-mono">({{ $shipment['no_container'] }})</strong>
                                @endif
                            </span>
                        @endif
                        @if(!empty($shipment['no_po']) && $shipment['no_po'] !== '-')
                            <span>• PO: <strong class="text-slate-700 font-mono">{{ $shipment['no_po'] }}</strong></span>
                        @endif
                    </div>
                </div>

                <!-- Status & Action Buttons -->
                <div class="flex flex-wrap items-center gap-2.5">
                   
                    <span class="text-xs font-semibold text-slate-500">
                        Est. Tiba: <strong class="text-slate-900 tabular-nums">{{ $shipment['estimated_arrival'] ?? '-' }}</strong>
                    </span>
                    
                    <a href="{{ route('print.resi', $shipment['raw']->id ?? 1) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg border border-slate-300 flex items-center gap-1">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak Resi
                    </a>
                </div>
            </div>

            <!-- Pipeline Visual Status Perjalanan Kargo (Dinamis sesuai Rute & Transit) -->
            @php
                $dynamicStages = [];
                if (!empty($shipment['legs']) && count($shipment['legs']) > 0) {
                    $asalUtama = $shipment['origin'] ?: 'Asal';
                    $tujuanUtama = $shipment['destination'] ?: 'Tujuan';
                    $rawStatus = $shipment['status'] ?? 'Booking';
                    $hasStartedLegs = collect($shipment['legs'])->contains(fn($l) => in_array($l['status'], ['in_transit', 'completed'], true));

                    $dynamicStages[] = [
                        'step' => 1,
                        'name' => 'Booking / Dikemas',
                        'desc' => 'Di ' . $asalUtama,
                        'done' => true,
                        'current' => ($rawStatus === 'Booking' && !$hasStartedLegs),
                        'origin' => $asalUtama,
                        'destination' => $asalUtama,
                        'mode' => $shipment['service'] ?? 'Gudang Asal',
                        'fleet' => '-',
                        'timestamp' => $shipment['created_at'] ?? '-',
                        'officer' => 'Tim Operasional',
                        'notes' => 'Pencatatan order dan pengemasan kargo di titik asal.',
                    ];
                    $dynamicStages[] = [
                        'step' => 2,
                        'name' => 'Pick Up Kurir',
                        'desc' => 'Di ' . $asalUtama,
                        'done' => ($rawStatus !== 'Booking' || $hasStartedLegs),
                        'current' => ($rawStatus === 'Pick Up' && !$hasStartedLegs),
                        'origin' => $asalUtama,
                        'destination' => $asalUtama,
                        'mode' => 'Armada Pick Up',
                        'fleet' => $shipment['fleet_name'] ?? '-',
                        'timestamp' => $shipment['updated_at'] ?? '-',
                        'officer' => 'Kurir / Driver',
                        'notes' => 'Pengambilan kargo dari lokasi pengirim menuju hub keberangkatan.',
                    ];

                    $shortLoc = fn(?string $loc): string => $loc ? trim(explode(',', $loc)[0]) : '-';
                    $stepNum = 3;
                    $totalLegs = count($shipment['legs']);
                    foreach ($shipment['legs'] as $lIdx => $leg) {
                        $lAsal = $lIdx === 0 ? $asalUtama : ($leg['origin_name'] ?: $asalUtama);
                        $lTujuan = $lIdx === $totalLegs - 1 ? $tujuanUtama : ($leg['destination_name'] ?: $tujuanUtama);
                        $lStatus = $leg['status'] ?? 'pending';
                        $lMode = $leg['transport_mode'] ?? $leg['moda'] ?? $leg['mode'] ?? ($shipment['service'] ?? '-');
                        $lFleet = $leg['fleet_name'] ?? $leg['armada'] ?? $leg['armada_name'] ?? $leg['vehicle_name'] ?? '-';
                        $lTime = $leg['updated_at'] ?? $leg['completed_at'] ?? $leg['started_at'] ?? '-';
                        $lOfficer = $leg['officer'] ?? $leg['pic'] ?? 'Tim Operasional';
                        $lNotes = $leg['notes'] ?? $leg['keterangan'] ?? 'Perjalanan segmen menuju ' . $lTujuan;
                        $lDuration = $leg['estimated_duration_label'] ?? ($leg['estimated_duration_hours'] ?? null ? $leg['estimated_duration_hours'] . ' jam' : '-');

                        $dynamicStages[] = [
                            'step' => $stepNum++,
                            'name' => 'Dikirim ke ' . $shortLoc($lTujuan),
                            'desc' => $shortLoc($lAsal) . ' → ' . $shortLoc($lTujuan),
                            'done' => in_array($lStatus, ['in_transit', 'completed'], true),
                            'current' => ($lStatus === 'in_transit'),
                            'origin' => $lAsal,
                            'destination' => $lTujuan,
                            'mode' => $lMode,
                            'fleet' => $lFleet,
                            'duration' => $lDuration,
                            'timestamp' => $lTime,
                            'officer' => $lOfficer,
                            'notes' => $lNotes,
                        ];
                        $dynamicStages[] = [
                            'step' => $stepNum++,
                            'name' => $lIdx === $totalLegs - 1 ? 'Selesai Diterima' : 'Sampai di Transit',
                            'desc' => $lIdx === $totalLegs - 1 ? ('Di ' . $shortLoc($lTujuan) . ' (BAST)') : ('Diproses di ' . $shortLoc($lTujuan)),
                            'done' => ($lStatus === 'completed'),
                            'current' => ($lStatus === 'completed' && ($lIdx === $totalLegs - 1 || ($shipment['legs'][$lIdx + 1]['status'] ?? 'pending') === 'pending')),
                            'origin' => $lAsal,
                            'destination' => $lTujuan,
                            'mode' => $lMode,
                            'fleet' => $lFleet,
                            'duration' => $lDuration,
                            'timestamp' => $lTime,
                            'officer' => $lOfficer,
                            'notes' => $lIdx === $totalLegs - 1 ? 'Kargo telah tiba dan diserahterimakan di tujuan akhir.' : 'Kargo tiba di hub transit ' . $lTujuan . ' untuk proses lanjutan.',
                        ];
                    }
                } else {
                    $dynamicStages = $shipment['stages'];
                }
            @endphp
            <div class="py-4 border-b border-slate-200">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block mb-4 flex items-center gap-1.5">
                    <i data-lucide="activity" class="w-4 h-4 text-blue-600"></i>
                    <span>{{ (!empty($shipment['legs']) && count($shipment['legs']) > 0) ? 'Alur Status Perjalanan Kargo (Sesuai Rute & Transit):' : 'Alur 5 Status Utama Perjalanan Kargo:' }}</span>
                </span>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach($dynamicStages as $stg)
                        <div class="relative flex flex-col items-center text-center p-3 rounded-xl border {{ $stg['done'] ? ($stg['current'] ?? false ? 'bg-blue-50 border-blue-400 ring-2 ring-blue-500/20' : 'bg-emerald-50/60 border-emerald-200') : 'bg-white border-dashed border-slate-200 opacity-60' }}">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold mb-2 {{ $stg['done'] ? ($stg['current'] ?? false ? 'bg-blue-600 text-white shadow-md animate-pulse' : 'bg-emerald-600 text-white') : 'bg-slate-200 text-slate-500' }}">
                                @if($stg['done'] && !($stg['current'] ?? false))
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                @else
                                    {{ $stg['step'] }}
                                @endif
                            </div>
                            <p class="text-xs font-bold text-slate-900 leading-tight line-clamp-1 truncate w-full" title="{{ $stg['name'] }}">{{ $stg['name'] }}</p>
                            <p class="text-[11px] text-slate-500 mt-1 leading-tight">{{ $stg['desc'] }}</p>
                            
                        </div>
                    @endforeach
                </div>
            </div>


            <!-- Data Pengirim, Konsinyee & Rute Pelabuhan B2B -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2 text-xs">
                <!-- Shipper -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <span class="font-bold text-slate-400 uppercase tracking-wider text-[10px] block">Shipper (Pengirim)</span>
                    <p class="font-bold text-sm text-slate-900">{{ $shipment['sender'] }}</p>
                    <p class="text-slate-600 text-[11px] leading-relaxed">{{ $shipment['sender_address'] }}</p>
                    <p class="text-[11px] text-slate-500">Port of Loading (POL): <strong class="text-slate-800">{{ $shipment['origin'] }}</strong></p>
                </div>

                <!-- Consignee -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <span class="font-bold text-slate-400 uppercase tracking-wider text-[10px] block">Consignee (Penerima)</span>
                    <p class="font-bold text-sm text-slate-900">{{ $shipment['receiver'] }}</p>
                    <p class="text-slate-600 text-[11px] leading-relaxed">{{ $shipment['receiver_address'] }}</p>
                    <p class="text-[11px] text-slate-500">Port of Discharge (POD): <strong class="text-blue-700">{{ $shipment['destination'] }}</strong></p>
                </div>

                <!-- Shipment Specs & Customs -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <span class="font-bold text-slate-400 uppercase tracking-wider text-[10px] block">Spesifikasi Kargo & Jadwal</span>
                    <div class="space-y-1 text-[11px] text-slate-700">
                        <p>• <strong>Moda:</strong> {{ $shipment['service_mode'] }}</p>
                        <p>• <strong>Vessel / Armada:</strong> {{ $shipment['fleet_name'] }}</p>
                        <p>• <strong>Kuantitas:</strong> {{ $shipment['pkg_total'] }} | {{ $shipment['weight'] }}</p>
                        @if(!empty($shipment['etd']) || !empty($shipment['eta']))
                            <p class="text-slate-600 font-mono">
                                @if(!empty($shipment['etd'])) ETD: {{ $shipment['etd'] }} @endif
                                @if(!empty($shipment['eta'])) | ETA: {{ $shipment['eta'] }} @endif
                            </p>
                        @endif
                        
                    </div>
                </div>
            </div>
        </div>

        <!-- 2 Kolom: Timeline Riwayat Checkpoints & Peta Rute Interaktif (Leaflet.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Kolom Kiri: Checkpoints Timeline ala TikTok Shop -->
            <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
                <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600 shrink-0">
                            <i data-lucide="history" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Riwayat Pergerakan Kargo</h3>
                            <p class="text-[11px] text-slate-500">Timeline aktivitas (urutan terkini di atas)</p>
                        </div>
                    </div>
                    
                </div>

                <div class="relative pl-6 space-y-6 border-l-2 border-blue-200 ml-2">
                    @forelse($shipment['checkpoints'] as $cIdx => $cp)
                        <div class="relative">
                            <!-- Bullet Marker (Active pulse on latest) -->
                            <div class="absolute -left-[31px] top-1 w-3.5 h-3.5 rounded-full {{ $cIdx === 0 ? 'bg-blue-600 ring-4 ring-blue-100 animate-pulse' : 'bg-slate-300' }}"></div>
                            
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h4 class="text-xs font-bold text-slate-900">{{ $cp['title'] }}</h4>
                                    
                                    @if(!empty($cp['leg_info']))
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ ($cp['leg_info']['moda'] ?? '') === 'laut' ? 'bg-blue-50 text-blue-700 border border-blue-200' : (($cp['leg_info']['moda'] ?? '') === 'udara' ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-amber-50 text-amber-800 border border-amber-200') }}">
                                            @if(($cp['leg_info']['moda'] ?? '') === 'laut') 🚢 Laut @elseif(($cp['leg_info']['moda'] ?? '') === 'udara') ✈️ Udara @else 🚚 Darat @endif
                                        </span>
                                    @endif
                                    @if($cIdx === 0)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            Status Terkini
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[11px] text-slate-400 font-mono tabular-nums">{{ $cp['time'] }}</span>
                            </div>

                            @php
                                $cleanDesc = trim((string) preg_replace('/\s*\[Bea Cukai:[^\]]*\]/i', '', $cp['desc'] ?? ''));
                                $cleanTitle = trim((string) ($cp['title'] ?? ''));
                            @endphp
                            @if($cleanDesc !== '' && strcasecmp($cleanDesc, $cleanTitle) !== 0)
                                <p class="text-xs text-slate-600 leading-relaxed ">{{ $cleanDesc }}</p>
                            @endif
                            
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-slate-500">
                                

                                {{-- Bukti Foto Awal (Pick Up) / Akhir (POD) --}}
                                @if(!empty($cp['has_pickup_photo']) && !empty($shipment['pickup_photo']))
                                    <button type="button"
                                            @click="openPhoto('{{ $shipment['pickup_photo'] }}', 'Bukti Pengambilan Kargo (Pick Up Awal)')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold transition-colors">
                                        <i data-lucide="camera" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        <span>Lihat Bukti Pengambilan</span>
                                    </button>
                                @endif
                                @if(!empty($cp['has_pod_photo']) && !empty($shipment['pod_photo']))
                                    <button type="button"
                                            @click="openPhoto('{{ $shipment['pod_photo'] }}', 'Bukti Serah Terima Kargo (POD Akhir)')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 text-[11px] font-bold transition-colors">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-blue-600"></i>
                                        <span>Lihat Bukti Penerimaan (POD)</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic">Belum ada riwayat checkpoint tercatat.</p>
                    @endforelse
                </div>
            </div>

            <!-- Kolom Kanan: Peta Rute Interaktif (Leaflet.js) & Bukti Serah Terima (POD) -->
            <div class="lg:col-span-6 space-y-6">
                
                <!-- Peta Rute Interaktif (Leaflet.js + Adaptive Moda + Layar Penuh) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4 transition-all duration-200"
                     x-data="csRouteMapCard()"
                     @keydown.escape.window="if(isFullscreen) { toggleFullscreen(); }"
                     :class="isFullscreen ? 'fixed inset-0 z-[9999] bg-white p-4 sm:p-6 flex flex-col space-y-3 m-0 rounded-none border-none shadow-2xl' : 'relative'">
                    
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600 shrink-0">
                                <i data-lucide="map" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                                    Peta Rute & GPS Kargo
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $shipment['origin'] }} &rarr; {{ $shipment['destination'] }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 text-[10px] font-bold rounded-lg bg-blue-50 text-blue-700 border border-blue-200">
                                {{ $shipment['service_mode'] }}
                            </span>

                            <!-- Tombol Layar Penuh -->
                            <button type="button"
                                    @click="toggleFullscreen()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg border transition-all"
                                    :class="isFullscreen ? 'bg-rose-50 text-rose-700 border-rose-300 hover:bg-rose-100' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-300'">
                                <template x-if="!isFullscreen">
                                    <span class="inline-flex items-center gap-1">
                                        <i data-lucide="maximize" class="w-3.5 h-3.5"></i>
                                        <span>Layar Penuh</span>
                                    </span>
                                </template>
                                <template x-if="isFullscreen">
                                    <span class="inline-flex items-center gap-1">
                                        <i data-lucide="minimize" class="w-3.5 h-3.5"></i>
                                        <span>Tutup Layar Penuh (ESC)</span>
                                    </span>
                                </template>
                            </button>
                        </div>
                    </div>

                    <!-- Wadah Peta Leaflet & Floating HUD -->
                    <div class="relative flex-1 w-full" :class="isFullscreen ? 'h-full min-h-0' : 'h-[360px]'">
                        <div id="routeMap" class="w-full h-full rounded-xl border border-slate-200 shadow-2xs relative z-0"></div>

                        <!-- Floating HUD Card (Saat Layar Penuh) -->
                        <div x-show="isFullscreen" x-transition.opacity.duration.200ms
                             class="absolute bottom-6 left-6 z-[1000] bg-white/95 backdrop-blur-md border border-slate-200 shadow-xl rounded-2xl p-4 max-w-sm space-y-2 pointer-events-auto">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">No. Resi Pengiriman</span>
                                    <span class="text-sm font-extrabold text-blue-700 font-mono tabular-nums">{{ $shipment['resi'] ?? ($shipment['no_resi'] ?? '') }}</span>
                                </div>
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-blue-100 text-blue-800">
                                    {{ $shipment['service_mode'] }}
                                </span>
                            </div>
                            <div class="text-xs space-y-1 text-slate-600">
                                <div class="flex items-center justify-between">
                                    <span>Rute:</span>
                                    <strong class="text-slate-900">{{ $shipment['origin'] }} &rarr; {{ $shipment['destination'] }}</strong>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>Armada:</span>
                                    <strong class="text-slate-900">{{ $shipment['fleet_name'] ?: 'Armada Logistik DTS' }}</strong>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>Status:</span>
                                    <span class="font-bold text-blue-600">{{ $shipment['status_badge'] ?? $shipment['status'] }}</span>
                                </div>
                                @if(!empty($shipment['estimated_arrival']))
                                <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[11px]">
                                    <span class="text-slate-400">Est. Tiba:</span>
                                    <strong class="text-slate-900 tabular-nums">{{ $shipment['estimated_arrival'] }}</strong>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Keterangan Legend Peta -->
                    <div class="grid grid-cols-3 gap-2 pt-1 text-[10px] text-center shrink-0" x-show="!isFullscreen">
                        <div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800">
                            <span class="block font-bold">Titik Asal</span>
                            <span class="truncate block text-[10px] font-semibold">{{ $shipment['origin_city'] ?? $shipment['origin'] }}</span>
                        </div>
                        <div class="p-2 rounded-lg bg-blue-50 border border-blue-200 text-blue-800">
                            <span class="block font-bold">Posisi Armada</span>
                            <span class="truncate block text-[10px] font-semibold">{{ $shipment['status_badge'] }}</span>
                        </div>
                        <div class="p-2 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800">
                            <span class="block font-bold">Tujuan</span>
                            <span class="truncate block text-[10px] font-semibold">{{ $shipment['destination_city'] ?? $shipment['destination'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Proof of Delivery (POD) -->
                @if(($shipment['current_stage_number'] ?? 1) === 8 || !empty($shipment['pod_foto']))
                    <div class="p-5 rounded-2xl bg-emerald-50/80 border border-emerald-200 space-y-3">
                        <div class="flex items-center gap-2 text-emerald-800 font-bold text-xs uppercase tracking-wider">
                            <i data-lucide="check-check" class="w-4 h-4 text-emerald-600"></i>
                            Bukti Pengiriman Berhasil (Proof of Delivery / POD)
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div class="space-y-1">
                                <p class="text-slate-500 text-[11px]">Penerima Sah:</p>
                                <p class="font-bold text-slate-900">{{ $shipment['pod_penerima'] ?: $shipment['receiver'] }}</p>
                                <p class="text-slate-500 text-[11px] pt-1">Tanggal Diterima:</p>
                                <p class="font-bold text-slate-900 font-mono">{{ $shipment['pod_tanggal'] ?: 'Hari ini' }}</p>
                            </div>
                            @if(!empty($shipment['pod_foto']))
                                <div>
                                    <p class="text-slate-500 text-[11px] mb-1">Foto Bukti Serah Terima:</p>
                                    <img src="{{ asset('storage/' . $shipment['pod_foto']) }}" alt="Foto POD" class="w-full h-28 object-cover rounded-lg border border-emerald-300">
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Tabel Rincian Barang Kargo -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="package" class="w-4 h-4 text-blue-600"></i>
                Rincian Barang Kargo (Manifest & Packing List)
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border border-slate-200">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="py-2.5 px-3 border-r border-slate-200 w-12 text-center">No</th>
                            <th class="py-2.5 px-4 border-r border-slate-200">Deskripsi Barang</th>
                            <th class="py-2.5 px-4 w-36 text-center">Jumlah / Kuantitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($shipment['items'] as $idx => $it)
                            <tr>
                                <td class="py-3 px-3 border-r border-slate-200 text-center tabular-nums font-semibold">{{ $idx + 1 }}</td>
                                <td class="py-3 px-4 border-r border-slate-200 font-semibold text-slate-800">
                                    {{ is_object($it) ? $it->deskripsi : ($it['deskripsi'] ?? ($it['name'] ?? '-')) }}
                                    @if(is_object($it) && !empty($it->shipping_marks))
                                        <span class="block text-[11px] text-slate-400 font-mono mt-0.5">{{ $it->shipping_marks }}</span>
                                    @elseif(is_array($it) && !empty($it['desc']))
                                        <span class="block text-[11px] text-slate-400 font-mono mt-0.5">{{ $it['desc'] }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-slate-900 tabular-nums">
                                    {{ is_object($it) ? ($it->qty ?? ($it->qty_pkg ?? ($it->qty_unit ?? 1))) : ($it['colly'] ?? ($it['qty'] ?? 1)) }} Qty
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-slate-400 italic">Tidak ada rincian item barang khusus.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL POPUP: TAMBAH CHECKPOINT / UPDATE STATUS CS -->
        <div x-show="showCheckpointModal" 
             x-cloak 
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
             @keydown.escape.window="showCheckpointModal = false">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg p-6 sm:p-7 space-y-5 my-8"
                 @click.outside="showCheckpointModal = false">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600">
                            <i data-lucide="git-commit" class="w-4 h-4"></i>
                        </div>
                        
                    </div>
                    <button type="button" @click="showCheckpointModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form action="{{ route('dashboard.cs.tracking.checkpoint', $shipment['id']) }}" 
                      method="POST" 
                      enctype="multipart/form-data" 
                      class="space-y-4 text-xs">
                    @csrf

                    <!-- Macro Status Dropdown -->
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Status Utama (Macro Status) *</label>
                        <select name="macro_status" 
                                x-model="selectedMacroStatus"
                                required
                                class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="Booking Diterima">1. Booking Diterima &amp; Terdaftar</option>
                            <option value="Pick Up / Penjemputan">2. Pick Up / Penjemputan Barang (Wajib Foto Awal)</option>
                            <option value="Dalam Perjalanan &amp; Transit">3. Dalam Perjalanan &amp; Transit Pelabuhan/Hub</option>
                            <option value="Proses Pengantaran Akhir">4. Proses Pengantaran Akhir ke Penerima</option>
                            <option value="Selesai (POD)">5. Selesai / Diterima Konsinyee (Wajib Foto POD)</option>
                        </select>
                    </div>

                    <!-- Segmen Aktif (Jika Multimodal) -->
                    @if(!empty($shipment['legs']) && count($shipment['legs']) > 1)
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pilih Segmen Perjalanan yang Sedang Aktif</label>
                        <select name="active_leg_id" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                            @foreach($shipment['legs'] as $l)
                                <option value="{{ $l['id'] }}" {{ $l['status'] === 'in_transit' ? 'selected' : '' }}>
                                    Segmen {{ $l['leg_order'] }}: {{ $l['origin_name'] }} &rarr; {{ $l['destination_name'] }} ({{ $l['moda_label'] ?? $l['moda'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <!-- Judul Checkpoint & Lokasi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Judul Aktivitas Checkpoint *</label>
                            <input type="text" 
                                   name="title" 
                                   required 
                                   placeholder="Contoh: Truk Tiba di Pelabuhan Tanjung Perak" 
                                   class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Lokasi Kejadian Aktual *</label>
                            <input type="text" 
                                   name="location_name" 
                                   required 
                                   placeholder="Contoh: Dermaga Jamrud Utara, Surabaya" 
                                   class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Waktu Kejadian (Opsional)</label>
                            <input type="datetime-local" 
                                   name="happened_at" 
                                   value="{{ now()->format('Y-m-d\TH:i') }}"
                                   class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </div>
                    </div>

                    <!-- Field Khusus: Foto Penjemputan Awal (Hanya untuk Pick Up) -->
                    <div x-show="selectedMacroStatus === 'Pick Up / Penjemputan' || selectedMacroStatus === 'Pick Up'" 
                         x-cloak 
                         class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-300 space-y-2">
                        <label class="block font-bold text-emerald-900 flex items-center gap-1.5">
                            <i data-lucide="camera" class="w-4 h-4 text-emerald-600"></i>
                            <span>Upload Foto Bukti Pengambilan Awal (Pick Up) *</span>
                        </label>
                        <input type="file" 
                               name="pickup_photo" 
                               accept="image/*"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                        <p class="text-[10px] text-emerald-700">Wajibkan foto kargo saat dimuat ke armada awal di gudang pengirim sebagai bukti awal kondisi kargo.</p>
                    </div>

                    <!-- Field Khusus: Foto POD & Nama Penerima (Hanya untuk Selesai / POD) -->
                    <div x-show="selectedMacroStatus === 'Selesai (POD)' || selectedMacroStatus === 'Terkirim'" 
                         x-cloak 
                         class="p-3.5 rounded-xl bg-blue-50 border border-blue-300 space-y-3">
                        <label class="block font-bold text-blue-900 flex items-center gap-1.5">
                            <i data-lucide="check-check" class="w-4 h-4 text-blue-600"></i>
                            <span>Upload Foto Bukti Serah Terima Akhir (POD) *</span>
                        </label>
                        <input type="file" 
                               name="pod_photo" 
                               accept="image/*"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                        
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Penerima / PIC Sah (Konsinyee)</label>
                            <input type="text" 
                                   name="pod_penerima" 
                                   placeholder="Nama staf gudang / PIC penerima" 
                                   class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </div>
                    </div>

                    <!-- Catatan Info untuk Status Transit (Tidak butuh foto) -->
                    <div x-show="selectedMacroStatus !== 'Pick Up / Penjemputan' && selectedMacroStatus !== 'Pick Up' && selectedMacroStatus !== 'Selesai (POD)' && selectedMacroStatus !== 'Terkirim'"
                         class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-500 flex items-center gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-slate-400 shrink-0"></i>
                        <span>Status transit perjalanan tidak mewajibkan upload foto (cukup log lokasi dan waktu aktivitas).</span>
                    </div>

                    <!-- Keterangan Tambahan -->
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Keterangan / Catatan Tambahan</label>
                        <textarea name="description" 
                                  rows="2" 
                                  placeholder="Keterangan singkat kondisi kargo, nomor kontainer, atau nama kapal..."
                                  class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" 
                                @click="showCheckpointModal = false" 
                                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg transition-colors">
                            Batal
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Checkpoint</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL POPUP: LIGHTBOX PRATINJAU FOTO BUKTI -->
        <div x-show="showPhotoModal" 
             x-cloak 
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm"
             @keydown.escape.window="showPhotoModal = false">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-2xl w-full p-5 space-y-4 overflow-hidden"
                 @click.outside="showPhotoModal = false">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2" x-text="photoModalTitle"></h3>
                    <button type="button" @click="showPhotoModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <div class="rounded-xl overflow-hidden bg-slate-100 border border-slate-200 max-h-[70vh] flex items-center justify-center">
                    <img :src="photoModalUrl" alt="Foto Bukti" class="max-w-full max-h-[70vh] object-contain">
                </div>
                <div class="flex justify-between items-center pt-1 text-xs">
                    <a :href="photoModalUrl" target="_blank" class="text-blue-600 hover:underline font-semibold flex items-center gap-1">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Buka Foto Ukuran Asli
                    </a>
                    <button type="button" @click="showPhotoModal = false" class="px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

    @else
        <!-- Not Found Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-xs">
            <i data-lucide="search-x" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
            <h3 class="text-lg font-bold text-slate-800">Nomor Resi / Kontainer Tidak Ditemukan</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Pastikan Anda memasukkan nomor resi yang valid atau gunakan salah satu nomor contoh yang tertera di atas.</p>
        </div>
    @endif

    <!-- Modal Detail Tahapan Perjalanan -->
    <div x-show="showStageDetailModal"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showStageDetailModal = false"
             class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full p-5 space-y-4">
            <div class="flex items-start justify-between border-b border-slate-200 pb-3">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600"
                          x-text="'Tahap ' + (selectedStageDetail ? selectedStageDetail.step : '')"></span>
                    <h3 class="text-sm font-bold text-slate-900 mt-0.5"
                        x-text="selectedStageDetail ? selectedStageDetail.name : ''"></h3>
                </div>
                <button type="button" @click="showStageDetailModal = false" class="text-slate-400 hover:text-slate-600 p-1">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="space-y-2.5 text-xs">
                <div class="grid grid-cols-2 gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Titik Asal</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.origin : '-'"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Titik Tujuan</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.destination : '-'"></span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2.5">
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Moda Transportasi</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.mode : '-'"></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Nama Armada</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.fleet : '-'"></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Estimasi Durasi</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? (selectedStageDetail.duration || '-') : '-'"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Waktu Checkpoint</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.timestamp : '-'"></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Petugas / PIC</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.officer : '-'"></span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-100">
                    <span class="text-[10px] font-semibold text-blue-600 uppercase block mb-1">Catatan Operasional</span>
                    <p class="text-slate-700 leading-relaxed" x-text="selectedStageDetail ? selectedStageDetail.notes : '-'"></p>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex justify-end">
                <button type="button" @click="showStageDetailModal = false"
                        class="px-4 py-1.5 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-lg">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
@if($shipment)
<script type="application/json" id="cs-lacak-resi-config">
    {!! json_encode([
        'shipmentId' => $shipment['id'] ?? null,
        'cachedRouteGeojson' => $shipment['cached_route_geojson'] ?? null,
        'origin' => $shipment['origin'] ?? 'Batam',
        'destination' => $shipment['destination'] ?? 'Jakarta',
        'originLat' => $shipment['origin_lat'] ?? ($shipment['raw']->origin_lat ?? null),
        'originLng' => $shipment['origin_lng'] ?? ($shipment['raw']->origin_lng ?? null),
        'destLat' => $shipment['dest_lat'] ?? ($shipment['raw']->dest_lat ?? null),
        'destLng' => $shipment['dest_lng'] ?? ($shipment['raw']->dest_lng ?? null),
        'stageNum' => $shipment['current_stage_number'] ?? 3,
        'serviceMode' => strtolower($shipment['service_mode'] ?? 'laut'),
        'status' => strtolower($shipment['status'] ?? ''),
        'statusBadge' => $shipment['status_badge'] ?? ($shipment['status'] ?? ''),
        'fleetName' => $shipment['fleet_name'] ?: 'Armada DTS',
        'legs' => $shipment['legs'] ?? [],
        'activeFleetLat' => $shipment['active_fleet_lat'] ?? null,
        'activeFleetLng' => $shipment['active_fleet_lng'] ?? null,
        'segmentProgressPercent' => $shipment['segment_progress_percent'] ?? null,
        'activeSegmentDurationHours' => $shipment['active_segment_duration_hours'] ?? null,
        'etdRaw' => $shipment['etd_raw'] ?? null,
        'etaRaw' => $shipment['eta_raw'] ?? null,
        'cacheRouteUrl' => route('public.tracking.cacheRoute'),
        'csrfToken' => csrf_token(),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
</script>
@vite('resources/js/cs/lacak-resi/lacak-resi.js')
@endif
@endpush
