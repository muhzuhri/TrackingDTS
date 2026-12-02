@extends('layouts.public')

@section('title', 'Pelacakan Resi & Kontainer - PT Dinamik Transindo Solusi (DTS Batam)')

@push('styles')
<style>
    .leaflet-container {
        font-family: inherit;
    }
    .custom-map-marker {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    @keyframes mapRadarPulse {
        0% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(30, 64, 175, 0.7); }
        70% { transform: scale(1.06); box-shadow: 0 0 0 14px rgba(30, 64, 175, 0); }
        100% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(30, 64, 175, 0); }
    }
    @keyframes mapAmberPulse {
        0% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.7); }
        70% { transform: scale(1.06); box-shadow: 0 0 0 14px rgba(217, 119, 6, 0); }
        100% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(217, 119, 6, 0); }
    }
    @keyframes mapPurplePulse {
        0% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(124, 58, 237, 0.7); }
        70% { transform: scale(1.06); box-shadow: 0 0 0 14px rgba(124, 58, 237, 0); }
        100% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(124, 58, 237, 0); }
    }
    @keyframes mapEmeraldPulse {
        0% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { transform: scale(1.06); box-shadow: 0 0 0 14px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
</style>
@endpush

@section('content')
<!-- Header Banner with Architectural Grid Lines -->
<section class="relative bg-white py-12 lg:py-16 border-b border-slate-200 overflow-hidden">
    <div class="absolute inset-0 architectural-grid opacity-50 pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-700 mb-3">
                <i data-lucide="crosshair" class="w-3.5 h-3.5"></i>
                Sistem Pelacakan Kargo Real-Time & Peta Rute GPS
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                Lacak Status Resi, Kontainer & B/L Kargo
            </h1>
            <p class="text-sm sm:text-base text-slate-600 mt-2 leading-relaxed">
                Pantau posisi aktual armada laut, udara, atau darat Anda, kelengkapan dokumen pabean PPFTZ-03 Batam, serta estimasi tiba di pelabuhan tujuan secara transparan.
            </p>
        </div>
    </div>
</section>

<!-- Tracking Main Section -->
<section class="py-12 bg-slate-50 border-b border-slate-200" 
         x-data="{ 
             currentResi: '{{ $trackingNumber ?? ($shipment['resi'] ?? '') }}',
             showPhotoModal: false,
             photoModalUrl: '',
             photoModalTitle: '',
             openPhoto(url, title) {
                 this.photoModalUrl = url;
                 this.photoModalTitle = title;
                 this.showPhotoModal = true;
             }
         }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        
        <!-- Search Input Bar (Smart Resi Search) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs">
            <form action="{{ route('public.tracking') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="search" class="w-5 h-5"></i>
                    </span>
                    <input type="text" 
                           name="resi" 
                           x-model="currentResi" 
                           placeholder="Masukkan Nomor Resi (misal: DTS-01112026001), B/L, atau Nomor Kontainer..." 
                           required
                           class="w-full pl-11 pr-4 py-3 text-sm bg-slate-50 border border-slate-300 rounded-xl text-slate-900 font-bold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 tabular-nums">
                </div>
                <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-xs rounded-xl shadow-sm transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span>Lacak Kargo</span>
                </button>
            </form>
            
            <!-- Resi Sampel Aktif dari Database -->
            <div class="flex flex-wrap items-center gap-2 sm:gap-3 mt-3 text-[11px] text-slate-500">
                <span class="font-medium text-slate-400">Sampel resi aktif:</span>
                @foreach($sampleResiList ?? ['DTS-01112026001', 'DTS-01112026002', 'DTS-01112026003'] as $idx => $sResi)
                    <a href="{{ route('public.tracking', ['resi' => $sResi]) }}" class="text-blue-600 font-semibold underline hover:text-blue-800 tabular-nums">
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
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between pb-6 border-b border-slate-200 gap-4">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">No. Resi Logistik</span>
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Live Active</span>
                        @if($shipment['fasilitas_ftz'])
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-800 border border-emerald-300">
                                PPFTZ-03 Fasilitas FTZ (070)
                            </span>
                        @endif
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $shipment['resi'] }}</h2>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                        <span>No. B/L: <strong class="text-slate-800 font-mono">{{ $shipment['no_bl'] }}</strong></span>
                        @if(!empty($shipment['container_spec']) || ($shipment['no_container'] && $shipment['no_container'] !== '-'))
                            <span>• Kontainer: 
                                @if(!empty($shipment['container_spec']))
                                    <strong class="text-indigo-700 font-semibold">{{ $shipment['container_spec'] }}</strong>
                                @endif
                                @if($shipment['no_container'] && $shipment['no_container'] !== '-')
                                    <strong class="text-blue-600 font-mono">({{ $shipment['no_container'] }})</strong>
                                @endif
                            </span>
                        @endif
                        @if(!empty($shipment['no_po']) && $shipment['no_po'] !== '-')
                            <span>• PO: <strong class="text-slate-700 font-mono">{{ $shipment['no_po'] }}</strong></span>
                        @endif
                    </div>
                </div>

                <!-- Status Badge -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold {{ $shipment['current_stage_number'] === 5 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }} flex items-center gap-1.5">
                        <i data-lucide="{{ $shipment['current_stage_number'] === 5 ? 'check-circle' : 'navigation' }}" class="w-3.5 h-3.5"></i>
                        {{ $shipment['status_badge'] }}
                    </span>
                    <span class="text-xs font-semibold text-slate-500">
                        Est. Tiba: <strong class="text-slate-900 tabular-nums">{{ $shipment['estimated_arrival'] }}</strong>
                    </span>
                </div>
            </div>

            <!-- Pipeline Visual 5 Status Utama Perjalanan Kargo (Macro Status) -->
            <div class="py-6 border-b border-slate-200">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block mb-4 flex items-center gap-1.5">
                    <i data-lucide="activity" class="w-4 h-4 text-blue-600"></i>
                    <span>Alur 5 Status Utama Perjalanan Kargo:</span>
                </span>

                <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    @foreach($shipment['stages'] as $stg)
                        <div class="relative flex flex-col items-center text-center p-3 rounded-xl border {{ $stg['done'] ? ($stg['current'] ?? false ? 'bg-blue-50 border-blue-400 ring-2 ring-blue-500/20' : 'bg-emerald-50/60 border-emerald-200') : 'bg-white border-dashed border-slate-200 opacity-60' }}">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold mb-2 {{ $stg['done'] ? ($stg['current'] ?? false ? 'bg-blue-600 text-white shadow-md animate-pulse' : 'bg-emerald-600 text-white') : 'bg-slate-200 text-slate-500' }}">
                                @if($stg['done'] && !($stg['current'] ?? false))
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                @else
                                    {{ $stg['step'] }}
                                @endif
                            </div>
                            <p class="text-xs font-bold text-slate-900 leading-tight">{{ $stg['name'] }}</p>
                            <p class="text-[11px] text-slate-500 mt-1 leading-tight">{{ $stg['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Segmen Rute Multimodal (Multi-Leg Journey) -->
            @if(!empty($shipment['legs']) && count($shipment['legs']) > 0)
                <div class="py-3 border-b border-slate-200">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-2.5 flex items-center gap-1.5">
                        <i data-lucide="git-commit" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span>Segmen Rute Perjalanan Multimodal:</span>
                    </span>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach($shipment['legs'] as $lIdx => $leg)
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-medium {{ $leg['status'] === 'completed' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($leg['status'] === 'in_transit' ? 'bg-blue-50 text-blue-800 border-blue-300 ring-1 ring-blue-400 font-bold' : 'bg-slate-50 text-slate-600 border-slate-200') }}">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold {{ $leg['status'] === 'completed' ? 'bg-emerald-600 text-white' : ($leg['status'] === 'in_transit' ? 'bg-blue-600 text-white' : 'bg-slate-300 text-slate-700') }}">
                                    {{ $leg['leg_order'] }}
                                </span>
                                <span>{{ $leg['origin_name'] }} &rarr; {{ $leg['destination_name'] }}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $leg['moda'] === 'laut' ? 'bg-blue-100 text-blue-700' : ($leg['moda'] === 'udara' ? 'bg-purple-100 text-purple-700' : 'bg-amber-100 text-amber-800') }}">
                                    @if($leg['moda'] === 'laut') 🚢 Laut @elseif($leg['moda'] === 'udara') ✈️ Udara @else 🚚 Darat @endif
                                </span>
                                @if(!empty($leg['armada_name']))
                                    <span class="text-[10px] text-slate-500 font-normal">({{ $leg['armada_name'] }})</span>
                                @endif
                                @if($leg['status'] === 'completed')
                                    <span class="text-[10px] text-emerald-600 font-bold">✓ Selesai</span>
                                @elseif($leg['status'] === 'in_transit')
                                    <span class="text-[10px] text-blue-600 font-bold animate-pulse">● Aktif</span>
                                @else
                                    <span class="text-[10px] text-slate-400">Menunggu</span>
                                @endif
                            </div>
                            @if(!$loop->last)
                                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Data Pengirim, Konsinyee & Rute Pelabuhan B2B -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-6 text-xs">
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
                        <p>• <strong>Volume:</strong> {{ $shipment['volume'] }}</p>
                        @if(!empty($shipment['etd']) || !empty($shipment['eta']))
                            <p class="text-slate-600 font-mono">
                                @if(!empty($shipment['etd'])) ETD: {{ $shipment['etd'] }} @endif
                                @if(!empty($shipment['eta'])) | ETA: {{ $shipment['eta'] }} @endif
                            </p>
                        @endif
                        <p class="pt-1 text-emerald-700 font-bold flex items-center gap-1">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            {{ $shipment['customs_doc'] }} ({{ $shipment['customs_status'] }})
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2 Kolom: Timeline Riwayat Checkpoints & Peta Rute Interaktif + Bukti Serah Terima (POD) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- Kolom Kiri: Checkpoints Timeline ala TikTok Shop -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
                <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600 shrink-0">
                            <i data-lucide="history" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Riwayat Pergerakan Kargo</h3>
                            <p class="text-[11px] text-slate-500">Timeline aktivitas aktual (urutan terkini di atas)</p>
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
                                    @if(!empty($cp['macro_status']))
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $cp['macro_status'] }}
                                        </span>
                                    @endif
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

                            <p class="text-xs text-slate-600 leading-relaxed mb-2">{{ $cp['desc'] }}</p>
                            
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-slate-500">
                                <div class="flex items-center gap-2">
                                    <span class="flex items-center gap-1 font-semibold text-slate-700">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i>
                                        {{ $cp['location'] }}
                                    </span>
                                    @if(!empty($cp['pic']))
                                        <span class="text-slate-300">•</span>
                                        <span class="text-slate-400">Oleh: {{ $cp['pic'] }}</span>
                                    @endif
                                </div>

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
            <div class="lg:col-span-5 space-y-6">
                
                <!-- Peta Rute Interaktif (Leaflet.js + Adaptive Moda + Layar Penuh) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4 transition-all duration-200"
                     x-data="{
                         isFullscreen: false,
                         toggleFullscreen() {
                             this.isFullscreen = !this.isFullscreen;
                             this.$nextTick(() => {
                                 if (window.routeLeafletMap) {
                                     window.routeLeafletMap.invalidateSize();
                                 }
                                 if (window.lucide) lucide.createIcons();
                             });
                         }
                     }"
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

                <!-- Kartu Bukti Tanda Terima (Proof of Delivery / POD) Nyata -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                            <i data-lucide="file-check-2" class="w-4 h-4 text-emerald-600"></i>
                            Bukti Tanda Terima Resmi (POD)
                        </h3>
                        @if($shipment['current_stage_number'] === 8 || $shipment['status'] === 'Delivered' || $shipment['status'] === 'Terkirim')
                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">
                                Selesai Diterima (POD Sah)
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                Dalam Proses Perjalanan
                            </span>
                        @endif
                    </div>

                    @if($shipment['current_stage_number'] === 8 || $shipment['status'] === 'Delivered' || $shipment['status'] === 'Terkirim')
                        <div class="space-y-3">
                            <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Penerima Resmi:</span>
                                    <strong class="text-slate-900">{{ $shipment['pod']['recipient_name'] }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Waktu Serah Terima:</span>
                                    <strong class="text-slate-900">{{ $shipment['pod']['received_time'] }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Status Validasi:</span>
                                    <strong class="text-emerald-700 flex items-center gap-1">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> BAST Ditandatangani
                                    </strong>
                                </div>
                            </div>

                            @if(!empty($shipment['pod_foto']))
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-bold text-slate-700 block">Dokumentasi Serah Terima / Surat Jalan Tanda Tangan:</span>
                                    <div class="relative group rounded-xl overflow-hidden border border-slate-200 shadow-2xs">
                                        <img src="{{ asset('storage/' . $shipment['pod_foto']) }}" 
                                             alt="Foto Surat Jalan Tanda Tangan / BAST" 
                                             class="w-full h-52 object-cover transition-transform duration-300 group-hover:scale-105">
                                        <div class="absolute inset-0 bg-slate-900/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                            <a href="{{ asset('storage/' . $shipment['pod_foto']) }}" target="_blank" class="px-3 py-1.5 bg-white text-slate-900 text-xs font-bold rounded-lg shadow-sm flex items-center gap-1">
                                                <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                                                Lihat Ukuran Penuh
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                            <p class="text-slate-600 leading-relaxed">
                                Surat jalan resmi tanda tangan dan dokumentasi serah-terima fisik kargo akan otomatis tampil di kartu ini begitu armada selesai melakukan pengantaran ke konsinyee.
                            </p>
                            <div class="pt-2 border-t border-slate-200 flex justify-between text-[11px]">
                                <span class="text-slate-400">Estimasi Tiba:</span>
                                <strong class="text-slate-800">{{ $shipment['estimated_arrival'] }}</strong>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Bantuan CS Hotline Email Gmail -->
                <div class="bg-blue-50/70 rounded-2xl border border-blue-200 p-5 text-xs text-blue-900 space-y-2.5">
                    <h4 class="font-bold text-sm text-blue-950 flex items-center gap-1.5">
                        <i data-lucide="help-circle" class="w-4 h-4 text-blue-600"></i>
                        Butuh Informasi Tambahan Kargo Ini?
                    </h4>
                    <p class="text-blue-800 leading-relaxed text-xs">
                        Hubungi tim Customer Support & Sales DTS melalui email resmi kami dengan menyertakan nomor resi <strong class="font-mono text-blue-950">{{ $shipment['resi'] }}</strong>.
                    </p>
                    <a href="https://mail.google.com/mail/?view=cm&fs=1&to=sales@dinamiktransindo.com&su={{ urlencode('Tanya Status Kargo Resi: ' . $shipment['resi']) }}&body={{ urlencode('Halo Tim Sales & Support PT DTS,' . "\n\n" . 'Saya ingin menanyakan status terkini untuk pengiriman kargo dengan Nomor Resi: ' . $shipment['resi'] . '.' . "\n\n" . 'Terima kasih.') }}" 
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-2xs transition-colors">
                        <i data-lucide="mail" class="w-4 h-4"></i>
                        <span>Kirim Email via Gmail</span>
                    </a>
                </div>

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
        <!-- Not Found State -->
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-xs">
            <i data-lucide="search-x" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
            <h3 class="text-lg font-bold text-slate-800">Nomor Resi / Kontainer Tidak Ditemukan</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Nomor resi atau dokumen pengapalan yang Anda cari belum terdaftar dalam sistem. Silakan periksa kembali atau gunakan resi sampel.</p>
        </div>
        @endif

    </div>
</section>
@endsection

@push('scripts')
@if($shipment)
<!-- Leaflet.js Interactive Routing Map Script -->
<script>
document.addEventListener('DOMContentLoaded', async function () {
    if (typeof window.L === 'undefined') {
        console.warn('Leaflet belum dimuat.');
        return;
    }
    // 1. Kamus Koordinat Pelabuhan, Bandara & Hub Logistik Utama Indonesia
    const portCoords = {
        'batam': [1.1611, 104.0044],
        'batu ampar': [1.1611, 104.0044],
        'hang nadim': [1.1211, 104.1186],
        'kabil': [1.1182, 104.1432],
        'sekupang': [1.1308, 103.9312],
        'jakarta': [-6.1025, 106.8833],
        'tanjung priok': [-6.1025, 106.8833],
        'soekarno-hatta': [-6.1256, 106.6558],
        'halim': [-6.2656, 106.8906],
        'surabaya': [-7.2045, 112.7347],
        'tanjung perak': [-7.2045, 112.7347],
        'juanda': [-7.3797, 112.7875],
        'medan': [3.7856, 98.6853],
        'belawan': [3.7856, 98.6853],
        'kualanamu': [3.6422, 98.8853],
        'makassar': [-5.1186, 119.4139],
        'sultan hasanuddin': [-5.0617, 119.5540],
        'balikpapan': [-1.2654, 116.8312],
        'semayang': [-1.2654, 116.8312],
        'sepinggan': [-1.2683, 116.8944],
        'pekanbaru': [0.5333, 101.4500],
        'siak': [0.8142, 102.0494],
        'singapura': [1.2644, 103.8222],
        'singapore': [1.2644, 103.8222],
        'semarang': [-6.9535, 110.4262],
        'tanjung emas': [-6.9535, 110.4262],
        'palembang': [-2.9761, 104.7570],
        'boom baru': [-2.9761, 104.7570],
        'pontianak': [-0.0263, 109.3425],
        'dwikora': [-0.0263, 109.3425],
        'banjarmasin': [-3.3194, 114.5908],
        'trisakti': [-3.3194, 114.5908],
        'lampung': [-5.4500, 105.2667],
        'panjang': [-5.4500, 105.2667],
        'padang': [-0.9471, 100.4172],
        'teluk bayur': [-0.9471, 100.4172],
        'jambi': [-1.6101, 103.6131],
        'talang duku': [-1.5600, 103.6800],
        'bandung': [-6.9039, 107.5761],
        'bekasi': [-6.2383, 106.9756],
        'tangerang': [-6.1783, 106.6319]
    };

    function resolveCoordinateFromDictionary(name) {
        if (!name) return null;
        const clean = name.toLowerCase();
        for (const [key, coord] of Object.entries(portCoords)) {
            if (clean.includes(key)) {
                return coord;
            }
        }
        return null;
    }

    async function resolveCoordinate(name, fallbackCoord) {
        const dictCoord = resolveCoordinateFromDictionary(name);
        if (dictCoord) return dictCoord;

        if (!name) return fallbackCoord;
        try {
            const nomUrl = `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(name)}`;
            const nomRes = await fetch(nomUrl, { headers: { 'Accept': 'application/json' } });
            const nomData = await nomRes.json();
            if (Array.isArray(nomData) && nomData.length > 0 && nomData[0].lat && nomData[0].lon) {
                return [parseFloat(nomData[0].lat), parseFloat(nomData[0].lon)];
            }
        } catch (err) {
            console.warn('Nominatim lookup fallback:', err);
        }
        return fallbackCoord;
    }

    const shipmentId = @json($shipment['id'] ?? null);
    const cachedRouteGeojson = @json($shipment['cached_route_geojson'] ?? null);
    const originName = @json($shipment['origin'] ?? 'Batam');
    const destName = @json($shipment['destination'] ?? 'Jakarta');
    const stageNum = {{ $shipment['current_stage_number'] ?? 3 }};
    const moda = @json(strtolower($shipment['service_mode'] ?? 'laut'));
    const status = @json(strtolower($shipment['status'] ?? ''));
    const etdRaw = @json($shipment['etd_raw'] ?? null);
    const etaRaw = @json($shipment['eta_raw'] ?? null);
    const legs = @json($shipment['legs'] ?? []);

    const originLat = @json($shipment['origin_lat'] ?? ($shipment['raw']->origin_lat ?? null));
    const originLng = @json($shipment['origin_lng'] ?? ($shipment['raw']->origin_lng ?? null));
    const destLat = @json($shipment['dest_lat'] ?? ($shipment['raw']->dest_lat ?? null));
    const destLng = @json($shipment['dest_lng'] ?? ($shipment['raw']->dest_lng ?? null));

    const hasExactOrigin = originLat !== null && originLat !== undefined && originLng !== null && originLng !== undefined && !isNaN(Number(originLat)) && !isNaN(Number(originLng));
    const hasExactDest = destLat !== null && destLat !== undefined && destLng !== null && destLng !== undefined && !isNaN(Number(destLat)) && !isNaN(Number(destLng));

    const exactOriginCoord = hasExactOrigin ? [Number(originLat), Number(originLng)] : null;
    const exactDestCoord = hasExactDest ? [Number(destLat), Number(destLng)] : null;

    const isDelivered = stageNum >= 5 || status.includes('delivered') || status.includes('terkirim') || status.includes('selesai');

    // ── LAYER PETA (MULTI-LAYER SWITCHER) ─────────────────────────
    const osmLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    });

    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri'
    });

    const openSeaMapLayer = L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="http://www.openseamap.org">OpenSeaMap</a>'
    });

    const map = L.map('routeMap', {
        scrollWheelZoom: false,
        layers: [osmLayer]
    }).setView([ -0.7893, 113.9213 ], 5);

    window.routeLeafletMap = map;

    L.control.layers(
        { "Peta Utama (OpenStreetMap)": osmLayer, "Tampilan Satelit (Esri)": satelliteLayer },
        { "Rambu Laut (OpenSeaMap)": openSeaMapLayer },
        { position: 'topright' }
    ).addTo(map);

    const allBounds = L.latLngBounds([]);

    // Multi-Leg Segments Rendering
    if (Array.isArray(legs) && legs.length > 0) {
        let hasSeaSegment = false;
        let activeLeg = null;
        let activeLegMidCoord = null;
        let lastLegEndCoord = null;
        let firstLegStartCoord = null;

        for (let i = 0; i < legs.length; i++) {
            const leg = legs[i];
            const legModa = String(leg.moda || 'darat').toLowerCase();
            if (legModa === 'laut') hasSeaSegment = true;

            // Resolve Origin & Destination Coordinates for this leg
            // Prioritaskan koordinat pinpoint GPS murni
            let fromCoord = null;
            if (i === 0 && hasExactOrigin) {
                fromCoord = exactOriginCoord;
            } else if (Array.isArray(leg.origin) && leg.origin.length === 2 && leg.origin[0] != null && !isNaN(leg.origin[0])) {
                fromCoord = [Number(leg.origin[0]), Number(leg.origin[1])];
            } else {
                fromCoord = await resolveCoordinate(leg.origin_name, [1.1611, 104.0044]);
            }

            let toCoord = null;
            if (i === legs.length - 1 && hasExactDest) {
                toCoord = exactDestCoord;
            } else if (Array.isArray(leg.destination) && leg.destination.length === 2 && leg.destination[0] != null && !isNaN(leg.destination[0])) {
                toCoord = [Number(leg.destination[0]), Number(leg.destination[1])];
            } else {
                toCoord = await resolveCoordinate(leg.destination_name, [-6.1025, 106.8833]);
            }

            if (i === 0) firstLegStartCoord = fromCoord;
            if (i === legs.length - 1) lastLegEndCoord = toCoord;

            allBounds.extend(fromCoord);
            allBounds.extend(toCoord);

            // Seluruh moda (Darat, Laut, Udara) menggunakan garis lurus langsung tanpa OSRM
            const legRouteCoords = [fromCoord, toCoord];

            let strokeColor = '#94A3B8';
            let dashArray = '4, 6';
            let strokeWidth = 3;
            let strokeOpacity = 0.65;

            const isLegCompleted = isDelivered || leg.status === 'completed';
            const isLegActive = !isDelivered && (leg.status === 'in_transit' || leg.status === 'active');

            if (isLegCompleted) {
                strokeColor = '#10B981';
                dashArray = legModa === 'darat' ? null : (legModa === 'udara' ? '6, 6' : '8, 8');
                strokeWidth = 3.5;
                strokeOpacity = 0.9;
            } else if (isLegActive) {
                if (legModa === 'laut') {
                    strokeColor = '#2563EB';
                    dashArray = '8, 8';
                } else if (legModa === 'udara') {
                    strokeColor = '#7C3AED';
                    dashArray = '6, 6';
                } else {
                    strokeColor = '#D97706';
                    dashArray = null;
                }
                strokeWidth = 4.5;
                strokeOpacity = 1.0;
            } else {
                dashArray = legModa === 'darat' ? '4, 4' : (legModa === 'udara' ? '6, 6' : '8, 8');
            }

            const polyline = L.polyline(legRouteCoords, {
                color: strokeColor,
                weight: strokeWidth,
                dashArray: dashArray,
                opacity: strokeOpacity,
            }).addTo(map);

            const modaLabel = legModa === 'laut' ? 'Laut (Kapal) 🚢' : (legModa === 'udara' ? 'Udara (Pesawat) ✈️' : 'Darat (Truk) 🚚');
            const statusLabel = isLegCompleted ? 'Selesai Ditempuh' : (isLegActive ? 'Sedang Berjalan (Aktif)' : 'Menunggu Jadwal');
            polyline.bindPopup(
                `<b>Segmen ${leg.leg_order}:</b> ${leg.origin_name} &rarr; ${leg.destination_name}<br>` +
                `<b>Moda:</b> ${modaLabel}<br>` +
                `<b>Armada:</b> ${leg.armada_name || 'Armada Logistik DTS'}<br>` +
                `<span style="font-weight: bold; color: ${strokeColor};">Status: ${statusLabel}</span>`
            );

            // Titik Asal A
            if (i === 0) {
                const originIcon = L.divIcon({
                    className: 'custom-map-marker',
                    html: '<div style="background-color: #10B981; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">A</div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                });
                L.marker(fromCoord, { icon: originIcon }).addTo(map).bindPopup(`<b>Titik Keberangkatan Asal:</b><br>${leg.origin_name}`);
            }

            // Titik Transit
            if (i < legs.length - 1) {
                const transitIcon = L.divIcon({
                    className: 'custom-map-marker',
                    html: `<div style="background-color: #0284C7; width: 26px; height: 26px; border-radius: 50%; border: 2.5px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 10px; font-weight: bold;">T${i+1}</div>`,
                    iconSize: [26, 26],
                    iconAnchor: [13, 13],
                });
                L.marker(toCoord, { icon: transitIcon }).addTo(map).bindPopup(`<b>Titik Transit ${i+1}:</b><br>${leg.destination_name}`);
            }

            // Titik Tujuan B
            if (i === legs.length - 1) {
                const destIcon = L.divIcon({
                    className: 'custom-map-marker',
                    html: '<div style="background-color: #4F46E5; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">B</div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                });
                L.marker(toCoord, { icon: destIcon }).addTo(map).bindPopup(`<b>Titik Tujuan Akhir (Konsinyee):</b><br>${leg.destination_name}`);
            }

            // Tambahkan Marker Ikon Armada (Truk / Kapal / Pesawat) di tengah segmen garis
            const legMidCoord = [
                (fromCoord[0] + toCoord[0]) / 2,
                (fromCoord[1] + toCoord[1]) / 2,
            ];

            let legVehicleEmoji = '🚚';
            let legVehicleBg = '#D97706';
            let legModaShort = 'Truk';
            if (legModa === 'laut') {
                legVehicleEmoji = '🚢';
                legVehicleBg = '#2563EB';
                legModaShort = 'Kapal';
            } else if (legModa === 'udara') {
                legVehicleEmoji = '✈️';
                legVehicleBg = '#7C3AED';
                legModaShort = 'Pesawat';
            }

            const segmentVehicleIcon = L.divIcon({
                className: 'custom-segment-vehicle-marker',
                html: `
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <div style="
                            background-color: ${isLegCompleted ? '#10B981' : legVehicleBg};
                            width: 32px;
                            height: 32px;
                            border-radius: 50%;
                            border: 2px solid #ffffff;
                            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 16px;
                            cursor: pointer;
                        ">
                            ${legVehicleEmoji}
                        </div>
                        <div style="
                            background: rgba(15, 23, 42, 0.85);
                            color: #ffffff;
                            font-size: 9px;
                            font-weight: 700;
                            padding: 1px 6px;
                            border-radius: 9999px;
                            white-space: nowrap;
                            margin-top: 2px;
                            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
                        ">
                            ${legVehicleEmoji} ${legModaShort}
                        </div>
                    </div>
                `,
                iconSize: [36, 48],
                iconAnchor: [18, 16],
            });

            L.marker(legMidCoord, { icon: segmentVehicleIcon, zIndexOffset: 300 })
                .addTo(map)
                .bindPopup(
                    `<b>Segmen ${leg.leg_order}:</b> ${leg.origin_name} &rarr; ${leg.destination_name}<br>` +
                    `<b>Moda:</b> ${modaLabel}<br>` +
                    `<b>Armada:</b> ${leg.armada_name || 'Armada Logistik DTS'}<br>` +
                    `<span style="font-weight: bold; color: ${strokeColor};">Status: ${statusLabel}</span>`
                );

            if (isLegActive && !activeLeg) {
                activeLeg = leg;
                activeLegMidCoord = legMidCoord;
            }
        }

        if (hasSeaSegment) {
            openSeaMapLayer.addTo(map);
        }

        let fleetCoord = lastLegEndCoord;
        let isUdaraActive = false;
        let isDaratActive = false;
        let activeArmadaName = @json($shipment['fleet_name'] ?: 'Armada DTS');
        let activeSegmentText = 'Tiba di Tujuan Akhir';

        if (isDelivered) {
            fleetCoord = lastLegEndCoord;
            activeSegmentText = 'Kargo telah selesai diserahterimakan ke konsinyee (POD Sah).';
        } else if (activeLeg && activeLegMidCoord) {
            fleetCoord = activeLegMidCoord;
            const legModa = String(activeLeg.moda || 'darat').toLowerCase();
            isUdaraActive = legModa === 'udara';
            isDaratActive = legModa === 'darat';
            activeArmadaName = activeLeg.armada_name || activeArmadaName;
            activeSegmentText = `Sedang Berjalan di Segmen ${activeLeg.leg_order}: ${activeLeg.origin_name} &rarr; ${activeLeg.destination_name} (${legModa.toUpperCase()})`;
        } else {
            fleetCoord = firstLegStartCoord || [1.1611, 104.0044];
            activeSegmentText = 'Kargo dalam persiapan penjemputan di gudang asal.';
        }

        let fleetHtml = '';
        if (isDelivered) {
            fleetHtml = '<div class="fleet-pulse-emerald" style="background-color: #10B981; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(16,185,129,0.5); display: flex; align-items: center; justify-content: center; font-size: 16px; color: white; font-weight: bold;">✓</div>';
        } else if (isUdaraActive) {
            fleetHtml = '<div class="fleet-pulse-purple" style="background-color: #7C3AED; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(124,58,237,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px;">✈️</div>';
        } else if (isDaratActive) {
            fleetHtml = '<div class="fleet-pulse-amber" style="background-color: #D97706; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(217,119,6,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px;">🚚</div>';
        } else {
            fleetHtml = '<div class="fleet-pulse-blue" style="background-color: #1E40AF; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(30,64,175,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px;">🚢</div>';
        }

        const fleetMarkerIcon = L.divIcon({
            className: 'custom-map-marker',
            html: fleetHtml,
            iconSize: [36, 36],
            iconAnchor: [18, 18],
        });

        L.marker(fleetCoord, { icon: fleetMarkerIcon })
            .addTo(map)
            .bindPopup(
                `<b>Posisi Aktual Armada:</b><br>${activeArmadaName}<br>` +
                `<small style="color: #2563EB; font-weight: 600;">${activeSegmentText}</small>`
            )
            .openPopup();

        map.fitBounds(allBounds, { padding: [40, 40], maxZoom: 9 });
        return;
    }

    // Deteksi Klasifikasi Moda Layanan (Case-Insensitive)
    const isLaut = moda.includes('laut') || moda.includes('sea') || moda.includes('fcl') || moda.includes('lcl') || moda.includes('kapal');
    const isUdara = moda.includes('udara') || moda.includes('air') || moda.includes('pesawat');
    const isDarat = (moda.includes('darat') || moda.includes('truck') || moda.includes('truk') || moda.includes('land') || moda.includes('reguler')) && !isLaut && !isUdara;

    const hasValidCache = Boolean(
        cachedRouteGeojson &&
        Array.isArray(cachedRouteGeojson.origin) && cachedRouteGeojson.origin.length === 2 &&
        Array.isArray(cachedRouteGeojson.destination) && cachedRouteGeojson.destination.length === 2 &&
        Array.isArray(cachedRouteGeojson.coordinates) && cachedRouteGeojson.coordinates.length >= 2 &&
        (!exactOriginCoord || (Math.abs(cachedRouteGeojson.origin[0] - exactOriginCoord[0]) < 0.001 && Math.abs(cachedRouteGeojson.origin[1] - exactOriginCoord[1]) < 0.001)) &&
        (!exactDestCoord || (Math.abs(cachedRouteGeojson.destination[0] - exactDestCoord[0]) < 0.001 && Math.abs(cachedRouteGeojson.destination[1] - exactDestCoord[1]) < 0.001)) &&
        (!cachedRouteGeojson.origin_name || cachedRouteGeojson.origin_name === originName) &&
        (!cachedRouteGeojson.destination_name || cachedRouteGeojson.destination_name === destName) &&
        (!cachedRouteGeojson.mode || cachedRouteGeojson.mode === moda)
    );

    // Koordinat Asal & Tujuan (lewat cache jika tersedia untuk hindari rate-limit API eksternal)
    const originCoord = exactOriginCoord || (hasValidCache
        ? cachedRouteGeojson.origin
        : await resolveCoordinate(originName, [1.1611, 104.0044]));
    const destCoord = exactDestCoord || (hasValidCache
        ? cachedRouteGeojson.destination
        : await resolveCoordinate(destName, [-6.1025, 106.8833]));

    // Hitung posisi armada dinamis berdasarkan ETA / Waktu Tempuh Riil atau Tahap Kargo
    let progressRatio = 0;
    let etaProgressDetail = '';

    if (isDelivered) {
        progressRatio = 1.0;
        etaProgressDetail = 'Kargo telah tiba dan selesai diserahterimakan di tujuan.';
    } else if (stageNum <= 2) {
        progressRatio = 0.05;
        etaProgressDetail = 'Kargo dalam persiapan di hub/gudang asal.';
    } else {
        if (etdRaw && etaRaw) {
            const startTime = new Date(etdRaw).getTime();
            const endTime = new Date(etaRaw).getTime();
            const nowTime = new Date().getTime();

            if (endTime > startTime) {
                const totalDuration = endTime - startTime;
                const elapsed = Math.max(0, nowTime - startTime);
                progressRatio = Math.min(Math.max(elapsed / totalDuration, 0.15), 0.95);
                const totalDays = Math.max(1, Math.round(totalDuration / (1000 * 60 * 60 * 24)));
                const elapsedDays = Math.min(totalDays, Math.max(1, Math.round(elapsed / (1000 * 60 * 60 * 24))));
                etaProgressDetail = `Perjalanan hari ke-${elapsedDays} dari estimasi ${totalDays} hari (${Math.round(progressRatio * 100)}% rute).`;
            } else {
                progressRatio = (stageNum - 2) / 6;
            }
        } else {
            progressRatio = (stageNum - 2) / 6;
        }
    }

    // Helper Fungsi Arah/Heading Sudut Pesawat
    function calculateBearing(lat1, lon1, lat2, lon2) {
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const y = Math.sin(dLon) * Math.cos(lat2 * Math.PI / 180);
        const x = Math.cos(lat1 * Math.PI / 180) * Math.sin(lat2 * Math.PI / 180) -
                  Math.sin(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.cos(dLon);
        let brng = Math.atan2(y, x) * 180 / Math.PI;
        return (brng + 360) % 360;
    }

    // Helper Busur Terbang Lengkung Udara (Flight Arc)
    function createFlightArc(p0, p1, numPoints = 40) {
        const lat1 = p0[0], lon1 = p0[1];
        const lat2 = p1[0], lon2 = p1[1];
        const midLat = (lat1 + lat2) / 2;
        const midLon = (lon1 + lon2) / 2;
        const dLat = lat2 - lat1;
        const dLon = lon2 - lon1;
        const dist = Math.sqrt(dLat * dLat + dLon * dLon);
        const ctrlLat = midLat + (dist * 0.20);
        const ctrlLon = midLon - (dLat * 0.15);

        const points = [];
        for (let i = 0; i <= numPoints; i++) {
            const t = i / numPoints;
            const lat = (1 - t) * (1 - t) * lat1 + 2 * (1 - t) * t * ctrlLat + t * t * lat2;
            const lon = (1 - t) * (1 - t) * lon1 + 2 * (1 - t) * t * ctrlLon + t * t * lon2;
            points.push([lat, lon]);
        }
        return points;
    }

    // Helper Rute Maritim Alur Laut (Menghindari daratan Pulau Sumatera)
    function createMaritimeRoute(p0, p1) {
        const isBatamOrigin = Math.abs(p0[0] - 1.16) < 0.6 && Math.abs(p0[1] - 104.0) < 0.6;
        const isJavaDest = p1[0] < -5.0 && p1[1] > 105.0;

        if (isBatamOrigin && isJavaDest) {
            return [
                p0,
                [0.92, 104.32],
                [0.25, 104.60],
                [-0.45, 104.85],
                [-1.75, 105.75],
                [-3.10, 106.60],
                [-4.80, 106.90],
                [-5.85, 106.88],
                p1
            ];
        }
        const midLat = (p0[0] + p1[0]) / 2 + 0.2;
        const midLon = (p0[1] + p1[1]) / 2 + 0.3;
        return [p0, [midLat, midLon], p1];
    }

    // Tentukan Titik Koordinat Posisi Terkini Armada & Garis Rute (Seluruh moda menggunakan garis lurus langsung)
    let currentFleetCoord;
    const fullRouteCoords = [originCoord, destCoord];
    const shouldPersistCache = false;

    if (isDelivered) {
        currentFleetCoord = destCoord;
    } else {
        // Interpolasi posisi linier langsung antara origin dan destCoord sesuai progressRatio
        const curLat = originCoord[0] + (destCoord[0] - originCoord[0]) * progressRatio;
        const curLng = originCoord[1] + (destCoord[1] - originCoord[1]) * progressRatio;
        currentFleetCoord = [curLat, curLng];
    }

    if (isDelivered) {
        currentFleetCoord = destCoord;
    } else if (isLaut || isUdara) {
        // Interpolasi posisi linier langsung antara origin dan destCoord sesuai progressRatio
        const curLat = originCoord[0] + (destCoord[0] - originCoord[0]) * progressRatio;
        const curLng = originCoord[1] + (destCoord[1] - originCoord[1]) * progressRatio;
        currentFleetCoord = [curLat, curLng];
    } else {
        const fleetIdx = Math.min(Math.floor(progressRatio * (fullRouteCoords.length - 1)), fullRouteCoords.length - 1);
        currentFleetCoord = fullRouteCoords[fleetIdx] || originCoord;
    }

    if (shouldPersistCache && shipmentId && fullRouteCoords.length >= 2) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
        fetch(@json(route('public.tracking.cacheRoute')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                shipment_id: shipmentId,
                route_geojson: {
                    origin: originCoord,
                    destination: destCoord,
                    coordinates: fullRouteCoords,
                    origin_name: originName,
                    destination_name: destName,
                    mode: moda
                }
            })
        }).catch(err => console.warn('Gagal menyimpan cache rute:', err));
    }

    // ── LAYER PETA (MULTI-LAYER SWITCHER) ─────────────────────────
    const osmLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    });

    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri'
    });

    const openSeaMapLayer = L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="http://www.openseamap.org">OpenSeaMap</a>'
    });

    // Inisialisasi Peta Leaflet dengan Default OpenStreetMap
    const map = L.map('routeMap', {
        scrollWheelZoom: false,
        layers: [osmLayer]
    }).setView(currentFleetCoord, 5);

    // Simpan instance ke window agar tombol Layar Penuh dapat memanggil map.invalidateSize()
    window.routeLeafletMap = map;

    // Aktifkan Rambu Laut Otomatis jika Moda Laut
    if (isLaut) {
        openSeaMapLayer.addTo(map);
    }

    // Layer Control Multi-Layer di Pojok Kanan Atas
    const baseMaps = {
        "Peta Utama (OpenStreetMap)": osmLayer,
        "Tampilan Satelit (Esri)": satelliteLayer
    };
    const overlayMaps = {
        "Rambu Laut (OpenSeaMap)": openSeaMapLayer
    };
    L.control.layers(baseMaps, overlayMaps, { position: 'topright' }).addTo(map);

    // ── 1. Marker Titik Asal (A) ─────────────────────────────────
    const originIcon = L.divIcon({
        className: 'custom-map-marker',
        html: `<div style="background-color: #10B981; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">A</div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14]
    });
    L.marker(originCoord, { icon: originIcon })
        .addTo(map)
        .bindPopup(`<b>Titik Keberangkatan Asal:</b><br>${originName}`);

    // ── 2. Marker Titik Tujuan (B) ───────────────────────────────
    const destIcon = L.divIcon({
        className: 'custom-map-marker',
        html: `<div style="background-color: #4F46E5; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">B</div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14]
    });
    L.marker(destCoord, { icon: destIcon })
        .addTo(map)
        .bindPopup(`<b>Titik Tujuan Akhir:</b><br>${destName}`);

    // ── 3. Garis Rute (Sesuai Moda) ──────────────────────────────
    let routeLineColor = '#2563EB';
    let routeDashArray = '8, 8';
    if (isUdara) {
        routeLineColor = '#7C3AED';
        routeDashArray = '6, 6';
    } else if (isDarat) {
        routeLineColor = '#D97706';
        routeDashArray = null; // Solid line jalan raya
    }

    const routePolyline = L.polyline(fullRouteCoords, {
        color: routeLineColor,
        weight: 3.5,
        dashArray: routeDashArray,
        opacity: 0.85
    }).addTo(map);

    // ── 4. Marker Posisi Armada Adaptif ─────────────────────────
    let fleetHtml = '';
    if (isDelivered) {
        fleetHtml = `<div class="fleet-pulse-emerald" style="background-color: #10B981; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(16,185,129,0.5); display: flex; align-items: center; justify-content: center; font-size: 16px; color: white; font-weight: bold;">✓</div>`;
    } else if (isUdara) {
        const bearing = Math.round(calculateBearing(currentFleetCoord[0], currentFleetCoord[1], destCoord[0], destCoord[1]));
        fleetHtml = `<div class="fleet-pulse-purple" style="background-color: #7C3AED; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(124,58,237,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px; transform: rotate(${bearing}deg);">✈️</div>`;
    } else if (isDarat) {
        fleetHtml = `<div class="fleet-pulse-amber" style="background-color: #D97706; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(217,119,6,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px;">🚚</div>`;
    } else {
        // Laut
        fleetHtml = `<div class="fleet-pulse-blue" style="background-color: #1E40AF; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(30,64,175,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px;">🚢</div>`;
    }

    const fleetMarkerIcon = L.divIcon({
        className: 'custom-map-marker',
        html: fleetHtml,
        iconSize: [36, 36],
        iconAnchor: [18, 18]
    });

    L.marker(currentFleetCoord, { icon: fleetMarkerIcon })
        .addTo(map)
        .bindPopup(`<b>Posisi Aktual Armada:</b><br>${@json($shipment['fleet_name'] ?: 'Armada DTS')}<br><small>Status: ${@json($shipment['status_badge'] ?? $shipment['status'])}</small><br><span style="font-size: 11px; color: #2563EB; font-weight: 600;">${etaProgressDetail}</span>`)
        .openPopup();

    // Sesuaikan Zoom Peta agar seluruh lintasan terlihat pas
    map.fitBounds(routePolyline.getBounds(), {
        padding: [40, 40],
        maxZoom: 9
    });
});
</script>
@endif
@endpush
