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
