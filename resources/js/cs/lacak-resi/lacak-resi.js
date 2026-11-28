import {
    calculateBearing,
    createFlightArc,
    createMaritimeRoute,
    downsampleRouteCoords,
    resolveCoordinate,
} from './port-coordinates.js';
import { readJsonScript, refreshIcons } from '../../utils/dom.js';

function escapeHtml(text) {
    return String(text ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/**
 * Komponen Alpine.js untuk toggle layar penuh kartu peta Leaflet.
 */
export function csRouteMapCard() {
    return {
        isFullscreen: false,
        toggleFullscreen() {
            this.isFullscreen = !this.isFullscreen;
            this.$nextTick(() => {
                if (window.routeLeafletMap) {
                    window.routeLeafletMap.invalidateSize();
                }
                refreshIcons();
            });
        },
    };
}

window.csRouteMapCard = csRouteMapCard;

function computeProgress(config) {
    if (config.isDelivered) {
        return {
            progressRatio: 1.0,
            etaProgressDetail: 'Kargo telah tiba dan selesai diserahterimakan di tujuan.',
        };
    }

    if (config.stageNum <= 2) {
        return {
            progressRatio: 0.05,
            etaProgressDetail: 'Kargo dalam persiapan di hub/gudang asal.',
        };
    }

    if (config.etdRaw && config.etaRaw) {
        const startTime = new Date(config.etdRaw).getTime();
        const endTime = new Date(config.etaRaw).getTime();
        const nowTime = Date.now();

        if (endTime > startTime) {
            const totalDuration = endTime - startTime;
            const elapsed = Math.max(0, nowTime - startTime);
            const progressRatio = Math.min(Math.max(elapsed / totalDuration, 0.15), 0.95);
            const totalDays = Math.max(1, Math.round(totalDuration / (1000 * 60 * 60 * 24)));
            const elapsedDays = Math.min(totalDays, Math.max(1, Math.round(elapsed / (1000 * 60 * 60 * 24))));
            return {
                progressRatio,
                etaProgressDetail: `Perjalanan hari ke-${elapsedDays} dari estimasi ${totalDays} hari (${Math.round(progressRatio * 100)}% rute).`,
            };
        }
    }

    return {
        progressRatio: (config.stageNum - 2) / 6,
        etaProgressDetail: '',
    };
}

function buildFleetMarkerHtml({ isDelivered, isUdara, isDarat }, currentCoord, destCoord) {
    if (isDelivered) {
        return '<div class="fleet-pulse-emerald" style="background-color: #10B981; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(16,185,129,0.5); display: flex; align-items: center; justify-content: center; font-size: 16px; color: white; font-weight: bold;">✓</div>';
    }
    if (isUdara) {
        const bearing = Math.round(calculateBearing(currentCoord[0], currentCoord[1], destCoord[0], destCoord[1]));
        return `<div class="fleet-pulse-purple" style="background-color: #7C3AED; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(124,58,237,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px; transform: rotate(${bearing}deg);">✈️</div>`;
    }
    if (isDarat) {
        return '<div class="fleet-pulse-amber" style="background-color: #D97706; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(217,119,6,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px;">🚚</div>';
    }
    return '<div class="fleet-pulse-blue" style="background-color: #1E40AF; width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(30,64,175,0.5); display: flex; align-items: center; justify-content: center; font-size: 18px;">🚢</div>';
}

async function initCsTrackingMap() {
    const mapEl = document.getElementById('routeMap');
    const config = readJsonScript('cs-lacak-resi-config', null);
    if (!mapEl || !config) return;

    if (typeof window.L === 'undefined') {
        console.warn('Leaflet belum dimuat.');
        return;
    }

    const L = window.L;
    const moda = String(config.serviceMode || 'laut').toLowerCase();
    const status = String(config.status || '').toLowerCase();
    const stageNum = Number(config.stageNum || 3);
    const originName = config.origin || 'Batam';
    const destName = config.destination || 'Jakarta';
    const cachedRouteGeojson = config.cachedRouteGeojson || null;

    // Deteksi Klasifikasi Moda Layanan (Case-Insensitive)
    const isLaut = moda.includes('laut') || moda.includes('sea') || moda.includes('fcl') || moda.includes('lcl') || moda.includes('kapal');
    const isUdara = moda.includes('udara') || moda.includes('air') || moda.includes('pesawat');
    const isDarat = (moda.includes('darat') || moda.includes('truck') || moda.includes('truk') || moda.includes('land') || moda.includes('reguler')) && !isLaut && !isUdara;
    const isDelivered = stageNum >= 8 || status.includes('delivered') || status.includes('terkirim');

    const hasExactOrigin = config.originLat !== null && config.originLat !== undefined && config.originLng !== null && config.originLng !== undefined && !isNaN(Number(config.originLat)) && !isNaN(Number(config.originLng));
    const hasExactDest = config.destLat !== null && config.destLat !== undefined && config.destLng !== null && config.destLng !== undefined && !isNaN(Number(config.destLat)) && !isNaN(Number(config.destLng));

    const exactOriginCoord = hasExactOrigin ? [Number(config.originLat), Number(config.originLng)] : null;
    const exactDestCoord = hasExactDest ? [Number(config.destLat), Number(config.destLng)] : null;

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

    const originCoord = exactOriginCoord || (hasValidCache
        ? cachedRouteGeojson.origin
        : await resolveCoordinate(originName, [1.1611, 104.0044]));
    const destCoord = exactDestCoord || (hasValidCache
        ? cachedRouteGeojson.destination
        : await resolveCoordinate(destName, [-6.1025, 106.8833]));

    const { progressRatio, etaProgressDetail } = computeProgress({
        isDelivered,
        stageNum,
        etdRaw: config.etdRaw,
        etaRaw: config.etaRaw,
    });

    let fullRouteCoords = [];
    let shouldPersistCache = false;

    if (isLaut || isUdara) {
        // Mode Laut & Udara: Garis lurus langsung dari titik asal (Pin A) ke tujuan (Pin B)
        fullRouteCoords = [originCoord, destCoord];
    } else if (hasValidCache) {
        fullRouteCoords = cachedRouteGeojson.coordinates;
    } else if (isDarat) {
        try {
            const osrmUrl = `https://router.project-osrm.org/route/v1/driving/${originCoord[1]},${originCoord[0]};${destCoord[1]},${destCoord[0]}?overview=full&geometries=geojson`;
            const osrmRes = await fetch(osrmUrl);
            const osrmData = await osrmRes.json();
            if (osrmData.code === 'Ok' && osrmData.routes?.length > 0) {
                fullRouteCoords = downsampleRouteCoords(osrmData.routes[0].geometry.coordinates.map((c) => [c[1], c[0]]));
                shouldPersistCache = true;
            }
        } catch (err) {
            console.warn('OSRM request fallback:', err);
        }
        if (fullRouteCoords.length === 0) {
            fullRouteCoords = [originCoord, destCoord];
        }
    } else {
        fullRouteCoords = [originCoord, destCoord];
    }

    let currentFleetCoord;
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

    if (shouldPersistCache && config.shipmentId && config.cacheRouteUrl && fullRouteCoords.length >= 2) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || config.csrfToken || '';
        fetch(config.cacheRouteUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                shipment_id: config.shipmentId,
                route_geojson: {
                    origin: originCoord,
                    destination: destCoord,
                    coordinates: fullRouteCoords,
                    origin_name: originName,
                    destination_name: destName,
                    mode: moda,
                },
            }),
        }).catch((err) => console.warn('Gagal menyimpan cache rute:', err));
    }

    // Multi-layer base maps (Default OpenStreetMap + Esri Satelit + OpenSeaMap Overlay)
    const osmLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    });
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri',
    });
    const openSeaMapLayer = L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="http://www.openseamap.org">OpenSeaMap</a>',
    });

    const map = L.map('routeMap', {
        scrollWheelZoom: false,
        layers: [osmLayer],
    }).setView(currentFleetCoord, 5);

    window.routeLeafletMap = map;

    if (isLaut) {
        openSeaMapLayer.addTo(map);
    }

    L.control.layers(
        {
            'Peta Utama (OpenStreetMap)': osmLayer,
            'Tampilan Satelit (Esri)': satelliteLayer,
        },
        {
            'Rambu Laut (OpenSeaMap)': openSeaMapLayer,
        },
        { position: 'topright' }
    ).addTo(map);

    const originIcon = L.divIcon({
        className: 'custom-map-marker',
        html: '<div style="background-color: #10B981; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">A</div>',
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
    L.marker(originCoord, { icon: originIcon })
        .addTo(map)
        .bindPopup(`<b>Titik Keberangkatan Asal:</b><br>${escapeHtml(originName)}`);

    const destIcon = L.divIcon({
        className: 'custom-map-marker',
        html: '<div style="background-color: #4F46E5; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">B</div>',
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
    L.marker(destCoord, { icon: destIcon })
        .addTo(map)
        .bindPopup(`<b>Titik Tujuan Akhir:</b><br>${escapeHtml(destName)}`);

    let routeLineColor = '#2563EB';
    let routeDashArray = '8, 8';
    if (isUdara) {
        routeLineColor = '#7C3AED';
        routeDashArray = '6, 6';
    } else if (isDarat) {
        routeLineColor = '#D97706';
        routeDashArray = null;
    }

    const routePolyline = L.polyline(fullRouteCoords, {
        color: routeLineColor,
        weight: 3.5,
        dashArray: routeDashArray,
        opacity: 0.85,
    }).addTo(map);

    const fleetMarkerIcon = L.divIcon({
        className: 'custom-map-marker',
        html: buildFleetMarkerHtml({ isDelivered, isUdara, isDarat }, currentFleetCoord, destCoord),
        iconSize: [36, 36],
        iconAnchor: [18, 18],
    });

    const fleetLabel = escapeHtml(config.fleetName || 'Armada DTS');
    const statusLabel = escapeHtml(config.statusBadge || config.status || '-');
    const etaLabel = escapeHtml(etaProgressDetail);

    L.marker(currentFleetCoord, { icon: fleetMarkerIcon })
        .addTo(map)
        .bindPopup(
            `<b>Posisi Aktual Armada:</b><br>${fleetLabel}<br><small>Status: ${statusLabel}</small><br><span style="font-size: 11px; color: #2563EB; font-weight: 600;">${etaLabel}</span>`
        )
        .openPopup();

    map.fitBounds(routePolyline.getBounds(), {
        padding: [30, 30],
        maxZoom: 9,
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCsTrackingMap();
});
