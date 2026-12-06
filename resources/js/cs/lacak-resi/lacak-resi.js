import {
    calculateBearing,
    createFlightArc,
    createMaritimeRoute,
    resolveCoordinate,
} from './port-coordinates.js';
import { readJsonScript, refreshIcons } from '../../utils/dom.js';

// Event delegation untuk tombol "Lihat Detail" pada stepper alur status
document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-step-detail-btn]');
    if (!btn) return;
    const raw = btn.getAttribute('data-step-detail');
    if (!raw) return;
    try {
        const detail = JSON.parse(raw);
        window.dispatchEvent(new CustomEvent('open-stage-detail', { detail }));
    } catch (e) {
        console.error('Gagal mem-parsing detail tahapan:', e);
    }
});

function escapeHtml(text) {
    return String(text ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/**
 * Komponen Alpine.js untuk halaman pelacakan resi CS (modal checkpoint, foto, & detail tahapan).
 */
export function csTrackingPage(initialMacroStatus = 'Dalam Perjalanan & Transit') {
    return {
        showCheckpointModal: false,
        showPhotoModal: false,
        showStageDetailModal: false,
        selectedStageDetail: null,
        photoModalTitle: '',
        photoModalUrl: '',
        selectedMacroStatus: initialMacroStatus,
        openPhoto(url, title) {
            this.photoModalUrl = url;
            this.photoModalTitle = title;
            this.showPhotoModal = true;
        },
        openStageDetail(detail) {
            this.selectedStageDetail = detail;
            this.showStageDetailModal = true;
        },
    };
}

window.csTrackingPage = csTrackingPage;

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

    const L = window.L || (window.loadLeaflet ? await window.loadLeaflet() : null);
    if (!L) {
        console.warn('Leaflet belum dimuat.');
        return;
    }
    const stageNum = Number(config.stageNum || 3);
    const status = String(config.status || '').toLowerCase();
    const isDelivered = stageNum >= 5 || status.includes('delivered') || status.includes('terkirim') || status.includes('selesai');

    // Multi-layer base maps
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
    }).setView([ -0.7893, 113.9213 ], 5);

    window.routeLeafletMap = map;
    const routeMapEl = document.getElementById('routeMap');
    if (routeMapEl && typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => map.invalidateSize()).observe(routeMapEl);
    }
    setTimeout(() => map.invalidateSize(), 200);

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

    const legs = Array.isArray(config.legs) && config.legs.length > 0 ? config.legs : null;
    const allBounds = L.latLngBounds([]);

    // Multi-Leg Segments Rendering
    if (legs && legs.length > 0) {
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
            // Prioritaskan koordinat pinpoint GPS murni untuk titik awal (Pin A) dan titik tujuan akhir (Pin B)
            let fromCoord = null;
            if (i === 0 && config.originLat != null && config.originLng != null && !isNaN(config.originLat) && !isNaN(config.originLng)) {
                fromCoord = [Number(config.originLat), Number(config.originLng)];
            } else if (Array.isArray(leg.origin) && leg.origin.length === 2 && leg.origin[0] != null && !isNaN(leg.origin[0])) {
                fromCoord = [Number(leg.origin[0]), Number(leg.origin[1])];
            } else {
                fromCoord = await resolveCoordinate(leg.origin_name, [1.1611, 104.0044]);
            }

            let toCoord = null;
            if (i === legs.length - 1 && config.destLat != null && config.destLng != null && !isNaN(config.destLat) && !isNaN(config.destLng)) {
                toCoord = [Number(config.destLat), Number(config.destLng)];
            } else if (Array.isArray(leg.destination) && leg.destination.length === 2 && leg.destination[0] != null && !isNaN(leg.destination[0])) {
                toCoord = [Number(leg.destination[0]), Number(leg.destination[1])];
            } else {
                toCoord = await resolveCoordinate(leg.destination_name, [-6.1025, 106.8833]);
            }

            if (i === 0) firstLegStartCoord = fromCoord;
            if (i === legs.length - 1) lastLegEndCoord = toCoord;

            allBounds.extend(fromCoord);
            allBounds.extend(toCoord);

            // Garis Rute: Seluruh moda (Darat, Laut, Udara) menggunakan garis lurus langsung
            const legRouteCoords = [fromCoord, toCoord];

            // Warna & Style Garis Polyline berdasarkan Status & Moda
            let strokeColor = '#94A3B8'; // default pending: abu-abu
            let dashArray = '4, 6';
            let strokeWidth = 3;
            let strokeOpacity = 0.65;

            const isLegCompleted = isDelivered || leg.status === 'completed';
            const isLegActive = !isDelivered && (leg.status === 'in_transit' || leg.status === 'active');

            if (isLegCompleted) {
                strokeColor = '#10B981'; // hijau selesai
                dashArray = legModa === 'darat' ? null : (legModa === 'udara' ? '6, 6' : '8, 8');
                strokeWidth = 3.5;
                strokeOpacity = 0.9;
            } else if (isLegActive) {
                if (legModa === 'laut') {
                    strokeColor = '#2563EB'; // biru laut
                    dashArray = '8, 8';
                } else if (legModa === 'udara') {
                    strokeColor = '#7C3AED'; // ungu udara
                    dashArray = '6, 6';
                } else {
                    strokeColor = '#D97706'; // amber darat
                    dashArray = null;
                }
                strokeWidth = 4.5;
                strokeOpacity = 1.0;
            } else {
                // Pending
                dashArray = legModa === 'darat' ? '4, 4' : (legModa === 'udara' ? '6, 6' : '8, 8');
            }

            const polyline = L.polyline(legRouteCoords, {
                color: strokeColor,
                weight: strokeWidth,
                dashArray: isLegActive ? '8, 8' : dashArray,
                opacity: strokeOpacity,
                className: isLegActive ? 'animate-dash-flow' : '',
            }).addTo(map);

            const modaLabel = legModa === 'laut' ? 'Laut (Kapal) 🚢' : (legModa === 'udara' ? 'Udara (Pesawat) ✈️' : 'Darat (Truk) 🚚');
            const statusLabel = isLegCompleted ? 'Selesai Ditempuh' : (isLegActive ? 'Sedang Berjalan (Aktif)' : 'Menunggu Jadwal');
            polyline.bindPopup(
                `<b>Segmen ${leg.leg_order}:</b> ${escapeHtml(leg.origin_name)} &rarr; ${escapeHtml(leg.destination_name)}<br>` +
                `<b>Moda:</b> ${modaLabel}<br>` +
                `<b>Armada:</b> ${escapeHtml(leg.armada_name || 'Armada Logistik DTS')}<br>` +
                `<span style="font-weight: bold; color: ${strokeColor};">Status: ${statusLabel}</span>`
            );

            // Tandai titik Asal (Leg 1)
            if (i === 0) {
                const originIcon = L.divIcon({
                    className: 'custom-map-marker',
                    html: '<div style="background-color: #10B981; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">A</div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                });
                L.marker(fromCoord, { icon: originIcon })
                    .addTo(map)
                    .bindPopup(`<b>Titik Keberangkatan Awal (Asal):</b><br>${escapeHtml(leg.origin_name)}`);
            }

            // Tandai titik Transit (Perantara antar segmen)
            if (i < legs.length - 1) {
                const transitIcon = L.divIcon({
                    className: 'custom-map-marker',
                    html: `<div style="background-color: #0284C7; width: 26px; height: 26px; border-radius: 50%; border: 2.5px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 10px; font-weight: bold;">T${i+1}</div>`,
                    iconSize: [26, 26],
                    iconAnchor: [13, 13],
                });
                L.marker(toCoord, { icon: transitIcon })
                    .addTo(map)
                    .bindPopup(`<b>Titik Transit ${i+1}:</b><br>${escapeHtml(leg.destination_name)}`);
            }

            // Tandai titik Tujuan Akhir (Leg Terakhir)
            if (i === legs.length - 1) {
                const destIcon = L.divIcon({
                    className: 'custom-map-marker',
                    html: '<div style="background-color: #4F46E5; width: 28px; height: 28px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;">B</div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                });
                L.marker(toCoord, { icon: destIcon })
                    .addTo(map)
                    .bindPopup(`<b>Titik Tujuan Akhir (Konsinyee):</b><br>${escapeHtml(leg.destination_name)}`);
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

            // Hanya tampilkan 1 ikon armada aktif (fleetMarkerIcon), tidak menumpuk di setiap segmen.

            // Cek jika leg ini adalah leg yang sedang aktif berjalan
            if (isLegActive && !activeLeg) {
                activeLeg = leg;
                // Titik tengah garis lurus segmen aktif
                activeLegMidCoord = legMidCoord;
            }
        }

        if (hasSeaSegment) {
            openSeaMapLayer.addTo(map);
        }

        // Tentukan Posisi & Ikon Armada Aktif
        let fleetCoord = lastLegEndCoord;
        let isUdaraActive = false;
        let isDaratActive = false;
        let activeArmadaName = config.fleetName || 'Armada Logistik DTS';
        let activeSegmentText = 'Tiba di Tujuan Akhir';

        if (isDelivered) {
            fleetCoord = lastLegEndCoord;
            activeSegmentText = 'Kargo telah selesai diserahkan ke konsinyee (POD Sah).';
        } else if (config.activeFleetLat != null && config.activeFleetLng != null) {
            fleetCoord = [Number(config.activeFleetLat), Number(config.activeFleetLng)];
            if (activeLeg) {
                const legModa = String(activeLeg.moda || 'darat').toLowerCase();
                isUdaraActive = legModa === 'udara';
                isDaratActive = legModa === 'darat';
                activeArmadaName = activeLeg.armada_name || activeArmadaName;
                activeSegmentText = `Sedang Berjalan di Segmen ${activeLeg.leg_order}: ${activeLeg.origin_name} &rarr; ${activeLeg.destination_name} (${legModa.toUpperCase()})`;
            } else {
                activeSegmentText = 'Posisi armada terpantau berdasarkan estimasi rute.';
            }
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

        const progressInfo = (config.activeSegmentDurationHours != null && config.segmentProgressPercent != null)
            ? `<br><span style="color: #64748B; font-size: 11px;">Estimasi perjalanan segmen: ${config.activeSegmentDurationHours} jam &bull; Progres rute ~${config.segmentProgressPercent}%</span>`
            : '';

        if (stageNum > 1) {
            const fleetMarkerIcon = L.divIcon({
                className: 'custom-map-marker',
                html: buildFleetMarkerHtml({ isDelivered, isUdara: isUdaraActive, isDarat: isDaratActive }, fleetCoord, lastLegEndCoord || fleetCoord),
                iconSize: [36, 36],
                iconAnchor: [6, 32],
            });

            L.marker(fleetCoord, { icon: fleetMarkerIcon, zIndexOffset: 500 })
                .addTo(map)
                .bindPopup(
                    `<b>Posisi Aktual Armada:</b><br>${escapeHtml(activeArmadaName)}<br>` +
                    `<small style="color: #2563EB; font-weight: 600;">${escapeHtml(activeSegmentText)}</small>` +
                    progressInfo
                );
        }

        map.fitBounds(allBounds, {
            padding: [40, 40],
            maxZoom: 9,
        });
        setTimeout(() => {
            map.invalidateSize();
            map.fitBounds(allBounds, { padding: [40, 40], maxZoom: 9 });
        }, 150);

        return;
    }

    // Fallback: Rute Konvensional Tunggal (Garis lurus langsung tanpa OSRM)
    const originName = config.origin || 'Batam';
    const destName = config.destination || 'Jakarta';
    const moda = String(config.serviceMode || 'laut').toLowerCase();
    const isLaut = moda.includes('laut') || moda.includes('sea') || moda.includes('fcl') || moda.includes('lcl') || moda.includes('kapal');
    const isUdara = moda.includes('udara') || moda.includes('air') || moda.includes('pesawat');
    const isDarat = !isLaut && !isUdara;

    const originCoord = (config.originLat != null && config.originLng != null && !isNaN(config.originLat) && !isNaN(config.originLng))
        ? [Number(config.originLat), Number(config.originLng)]
        : await resolveCoordinate(originName, [1.1611, 104.0044]);

    const destCoord = (config.destLat != null && config.destLng != null && !isNaN(config.destLat) && !isNaN(config.destLng))
        ? [Number(config.destLat), Number(config.destLng)]
        : await resolveCoordinate(destName, [-6.1025, 106.8833]);

    allBounds.extend(originCoord);
    allBounds.extend(destCoord);

    const routeCoords = [originCoord, destCoord];

    let strokeColor = isDelivered ? '#10B981' : (isDarat ? '#D97706' : (isUdara ? '#7C3AED' : '#2563EB'));
    let dashArray = isDarat ? null : (isUdara ? '6, 6' : '8, 8');

    const polyline = L.polyline(routeCoords, {
        color: strokeColor,
        weight: 3.5,
        dashArray: dashArray,
        opacity: 0.85,
    }).addTo(map);

    map.fitBounds(allBounds, { padding: [40, 40], maxZoom: 9 });
    setTimeout(() => {
        map.invalidateSize();
        map.fitBounds(allBounds, { padding: [40, 40], maxZoom: 9 });
    }, 150);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initCsTrackingMap();
    });
} else {
    initCsTrackingMap();
}
