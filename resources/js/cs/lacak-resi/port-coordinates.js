/**
 * Kamus koordinat pelabuhan/bandara Indonesia dan helper perhitungan geometri rute Leaflet.
 */

export const PORT_COORDS = {
    batam: [1.1611, 104.0044],
    'batu ampar': [1.1611, 104.0044],
    'hang nadim': [1.1211, 104.1186],
    kabil: [1.1182, 104.1432],
    sekupang: [1.1308, 103.9312],
    jakarta: [-6.1025, 106.8833],
    'tanjung priok': [-6.1025, 106.8833],
    'soekarno-hatta': [-6.1256, 106.6558],
    halim: [-6.2656, 106.8906],
    surabaya: [-7.2045, 112.7347],
    'tanjung perak': [-7.2045, 112.7347],
    juanda: [-7.3797, 112.7875],
    medan: [3.7856, 98.6853],
    belawan: [3.7856, 98.6853],
    kualanamu: [3.6422, 98.8853],
    makassar: [-5.1186, 119.4139],
    'sultan hasanuddin': [-5.0617, 119.5540],
    balikpapan: [-1.2654, 116.8312],
    semayang: [-1.2654, 116.8312],
    sepinggan: [-1.2683, 116.8944],
    pekanbaru: [0.5333, 101.4500],
    siak: [0.8142, 102.0494],
    singapura: [1.2644, 103.8222],
    singapore: [1.2644, 103.8222],
    semarang: [-6.9535, 110.4262],
    'tanjung emas': [-6.9535, 110.4262],
    palembang: [-2.9761, 104.7570],
    'boom baru': [-2.9761, 104.7570],
    pontianak: [-0.0263, 109.3425],
    dwikora: [-0.0263, 109.3425],
    banjarmasin: [-3.3194, 114.5908],
    trisakti: [-3.3194, 114.5908],
    lampung: [-5.4500, 105.2667],
    panjang: [-5.4500, 105.2667],
    padang: [-0.9471, 100.4172],
    'teluk bayur': [-0.9471, 100.4172],
    jambi: [-1.6101, 103.6131],
    'talang duku': [-1.5600, 103.6800],
    bandung: [-6.9039, 107.5761],
    bekasi: [-6.2383, 106.9756],
    tangerang: [-6.1783, 106.6319],
};

export function resolveCoordinateFromDictionary(name) {
    if (!name) return null;
    const clean = name.toLowerCase();
    for (const [key, coord] of Object.entries(PORT_COORDS)) {
        if (clean.includes(key)) {
            return coord;
        }
    }
    return null;
}

export async function resolveCoordinate(name, fallbackCoord) {
    const dictCoord = resolveCoordinateFromDictionary(name);
    if (dictCoord) return dictCoord;
    if (!name) return fallbackCoord;

    try {
        const nomUrl = `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(name)}`;
        const nomRes = await fetch(nomUrl, { headers: { Accept: 'application/json' } });
        const nomData = await nomRes.json();
        if (Array.isArray(nomData) && nomData.length > 0 && nomData[0].lat && nomData[0].lon) {
            return [parseFloat(nomData[0].lat), parseFloat(nomData[0].lon)];
        }
    } catch (err) {
        console.warn('Nominatim lookup fallback:', err);
    }

    return fallbackCoord;
}

export function calculateBearing(lat1, lon1, lat2, lon2) {
    const dLon = ((lon2 - lon1) * Math.PI) / 180;
    const y = Math.sin(dLon) * Math.cos((lat2 * Math.PI) / 180);
    const x =
        Math.cos((lat1 * Math.PI) / 180) * Math.sin((lat2 * Math.PI) / 180) -
        Math.sin((lat1 * Math.PI) / 180) * Math.cos((lat2 * Math.PI) / 180) * Math.cos(dLon);
    const brng = (Math.atan2(y, x) * 180) / Math.PI;
    return (brng + 360) % 360;
}

export function createFlightArc(p0, p1, numPoints = 40) {
    const [lat1, lon1] = p0;
    const [lat2, lon2] = p1;
    const midLat = (lat1 + lat2) / 2;
    const midLon = (lon1 + lon2) / 2;
    const dLat = lat2 - lat1;
    const dLon = lon2 - lon1;
    const dist = Math.sqrt(dLat * dLat + dLon * dLon);
    const ctrlLat = midLat + dist * 0.2;
    const ctrlLon = midLon - dLat * 0.15;

    const points = [];
    for (let i = 0; i <= numPoints; i++) {
        const t = i / numPoints;
        const lat = (1 - t) * (1 - t) * lat1 + 2 * (1 - t) * t * ctrlLat + t * t * lat2;
        const lon = (1 - t) * (1 - t) * lon1 + 2 * (1 - t) * t * ctrlLon + t * t * lon2;
        points.push([lat, lon]);
    }
    return points;
}

export function createMaritimeRoute(p0, p1) {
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
            p1,
        ];
    }

    const midLat = (p0[0] + p1[0]) / 2 + 0.2;
    const midLon = (p0[1] + p1[1]) / 2 + 0.3;
    return [p0, [midLat, midLon], p1];
}

export function downsampleRouteCoords(coords, maxPoints = 1200) {
    if (!Array.isArray(coords) || coords.length <= maxPoints) return coords;
    const step = (coords.length - 1) / (maxPoints - 1);
    const sampled = [];
    for (let i = 0; i < maxPoints - 1; i++) {
        sampled.push(coords[Math.round(i * step)]);
    }
    sampled.push(coords[coords.length - 1]);
    return sampled;
}
