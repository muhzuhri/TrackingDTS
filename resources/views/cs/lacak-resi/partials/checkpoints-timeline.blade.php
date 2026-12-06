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
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $cleanDesc }}</p>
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
