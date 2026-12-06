@extends('layouts.dashboard')

@section('title', 'Lacak Resi & Rute GPS - CS DTS')
@section('page_title', 'Pusat Pelacakan Kargo & Peta Rute')

@push('styles')
    @vite('resources/css/cs/lacak-resi/lacak-resi.css')
@endpush

@section('content')
<div class="space-y-6"
     @open-stage-detail.window="openStageDetail($event.detail)"
     x-data="csTrackingPage(@js($shipment['status'] ?? 'Dalam Perjalanan & Transit'))">

    @include('cs.lacak-resi.partials.search-box')

    @if($shipment)
        @include('cs.lacak-resi.partials.shipment-overview')

        <!-- 2 Kolom: Timeline Riwayat Checkpoints & Peta Rute Interaktif (Leaflet.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            @include('cs.lacak-resi.partials.checkpoints-timeline')
            @include('cs.lacak-resi.partials.route-map')
        </div>

        @include('cs.lacak-resi.partials.cargo-items')
    @else
        <!-- Not Found Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-xs">
            <i data-lucide="search-x" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
            <h3 class="text-lg font-bold text-slate-800">Nomor Resi / Kontainer Tidak Ditemukan</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Pastikan Anda memasukkan nomor resi yang valid atau gunakan salah satu nomor contoh yang tertera di atas.</p>
        </div>
    @endif

    @include('cs.lacak-resi.partials.modals')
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
