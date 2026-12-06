<!-- Detail Header Card -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-200 gap-4">
        <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $shipment['resi'] ?? ($shipment['no_resi'] ?? '') }}</h2>
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                <span>No. B/L: <strong class="text-slate-800 font-mono">{{ $shipment['no_bl'] }}</strong></span>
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
