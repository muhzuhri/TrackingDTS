@extends('layouts.dashboard')

@section('title', 'Lacak Resi & Rute GPS - CS DTS')
@section('page_title', 'Pusat Pelacakan Kargo & Peta Rute')
@section('page_subtitle', 'Pantau posisi armada aktual di peta Leaflet GPS, tahapan status kargo, dan riwayat checkpoint perjalanan')

@push('styles')
    @vite('resources/css/cs/lacak-resi/lacak-resi.css')
@endpush

@section('content')
<div class="space-y-6">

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
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Live Active</span>
                        @if(!empty($shipment['fasilitas_ftz']))
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-800 border border-emerald-300">
                                PPFTZ-03 Fasilitas FTZ (070)
                            </span>
                        @endif
                    </div>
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
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold {{ ($shipment['current_stage_number'] ?? 1) === 8 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }} flex items-center gap-1.5">
                        <i data-lucide="{{ ($shipment['current_stage_number'] ?? 1) === 8 ? 'check-circle' : 'navigation' }}" class="w-3.5 h-3.5"></i>
                        {{ $shipment['status_badge'] ?? ($shipment['status'] ?? 'Active') }}
                    </span>
                    <span class="text-xs font-semibold text-slate-500">
                        Est. Tiba: <strong class="text-slate-900 tabular-nums">{{ $shipment['estimated_arrival'] ?? '-' }}</strong>
                    </span>
                    <a href="{{ route('print.resi', $shipment['raw']->id ?? 1) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg border border-slate-300 flex items-center gap-1">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak Resi
                    </a>
                </div>
            </div>

            <!-- Pipeline Visual 8 Tahap Pengiriman -->
            <div class="py-4 border-b border-slate-200">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block mb-4">
                    Progres 8 Tahap Perjalanan Kargo:
                </span>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
                    @foreach($shipment['stages'] as $stg)
                        <div class="relative flex flex-col items-center text-center p-2.5 rounded-xl border {{ $stg['done'] ? ($stg['current'] ?? false ? 'bg-blue-50 border-blue-400 ring-2 ring-blue-500/20' : 'bg-slate-50 border-slate-200') : 'bg-white border-dashed border-slate-200 opacity-60' }}">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold mb-2 {{ $stg['done'] ? ($stg['current'] ?? false ? 'bg-blue-600 text-white animate-pulse' : 'bg-emerald-600 text-white') : 'bg-slate-200 text-slate-500' }}">
                                @if($stg['done'] && !($stg['current'] ?? false))
                                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                @else
                                    {{ $stg['step'] }}
                                @endif
                            </div>
                            <p class="text-[11px] font-bold text-slate-900 leading-tight">{{ $stg['name'] }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5 leading-tight">{{ $stg['desc'] }}</p>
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
                        <p class="pt-1 text-emerald-700 font-bold flex items-center gap-1">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            {{ $shipment['customs_doc'] }} ({{ $shipment['customs_status'] }})
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2 Kolom: Timeline Riwayat Checkpoints & Peta Rute Interaktif (Leaflet.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Kolom Kiri: Checkpoints Timeline -->
            <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
                <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
                    <h3 class="text-base font-bold text-slate-900">Riwayat Checkpoint Pergerakan Kargo</h3>
                    <span class="text-xs text-slate-500">Urutan Waktu Terkini</span>
                </div>

                <div class="relative pl-6 space-y-6 border-l-2 border-blue-200 ml-2">
                    @forelse($shipment['checkpoints'] as $cp)
                        <div class="relative">
                            <!-- Bullet Marker -->
                            <div class="absolute -left-[31px] top-1 w-3.5 h-3.5 rounded-full {{ $cp['is_current'] ? 'bg-blue-600 ring-4 ring-blue-100' : 'bg-slate-300' }}"></div>
                            
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-1">
                                <h4 class="text-xs font-bold text-slate-900">{{ $cp['title'] }}</h4>
                                <span class="text-[11px] text-slate-400 tabular-nums">{{ $cp['time'] }}</span>
                            </div>

                            <p class="text-xs text-slate-600 leading-relaxed mb-1">{{ $cp['desc'] }}</p>
                            
                            <div class="flex items-center gap-3 text-[11px] text-slate-500">
                                <span class="flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3 text-slate-400"></i> {{ $cp['location'] }}</span>
                                <span>•</span>
                                <span class="text-slate-400">Petugas: {{ $cp['pic'] }}</span>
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

    @else
        <!-- Not Found Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-xs">
            <i data-lucide="search-x" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
            <h3 class="text-lg font-bold text-slate-800">Nomor Resi / Kontainer Tidak Ditemukan</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Pastikan Anda memasukkan nomor resi yang valid atau gunakan salah satu nomor contoh yang tertera di atas.</p>
        </div>
    @endif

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
        'etdRaw' => $shipment['etd_raw'] ?? null,
        'etaRaw' => $shipment['eta_raw'] ?? null,
        'cacheRouteUrl' => route('public.tracking.cacheRoute'),
        'csrfToken' => csrf_token(),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
</script>
@vite('resources/js/cs/lacak-resi/lacak-resi.js')
@endif
@endpush
