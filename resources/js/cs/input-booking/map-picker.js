/**
 * Modul Map Address Picker menggunakan Leaflet.js & Nominatim OpenStreetMap API.
 * Fitur:
 * - Autocomplete pencarian alamat/lokasi Indonesia (Nominatim OSM search)
 * - Draggable pin marker & klik peta (Nominatim OSM reverse geocoding)
 * - Ekstraksi komponen alamat & pencocokan dengan config/wilayah.php dan kamus wilayah
 */

/**
 * Buat custom pin marker Leaflet (DivIcon) berbentuk tetesan pin modern.
 *
 * @param {'sender'|'receiver'|'vendor'} role
 * @returns {L.DivIcon}
 */
export function createPinIcon(role = 'sender') {
    let bgColor = '#2563EB'; // Blue-600 untuk Origin A
    let label = 'A';

    if (role === 'receiver') {
        bgColor = '#059669'; // Emerald-600 untuk Destination B
        label = 'B';
    } else if (role === 'vendor') {
        bgColor = '#D97706'; // Amber-600 untuk Vendor V
        label = 'V';
    }

    const html = `
        <div style="
            background-color: ${bgColor};
            width: 32px;
            height: 32px;
            border-radius: 50% 50% 50% 0;
            transform: rotate(-45deg);
            border: 2.5px solid #FFFFFF;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: grab;
            transition: transform 0.15s ease;
        ">
            <span style="
                transform: rotate(45deg);
                color: #FFFFFF;
                font-size: 13px;
                font-weight: 800;
                font-family: ui-sans-serif, system-ui, sans-serif;
                user-select: none;
            ">${label}</span>
        </div>
    `;

    return window.L.divIcon({
        className: `custom-pin-marker custom-pin-${role}`,
        html,
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32],
    });
}

/**
 * Buat custom pin marker Leaflet (DivIcon) untuk Titik Transit (T1, T2...).
 *
 * @param {string} label
 * @returns {L.DivIcon}
 */
export function createTransitPinIcon(label = 'T1') {
    const html = `
        <div style="
            background-color: #0284C7;
            width: 30px;
            height: 30px;
            border-radius: 50% 50% 50% 0;
            transform: rotate(-45deg);
            border: 2.5px solid #FFFFFF;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: grab;
            transition: transform 0.15s ease;
        ">
            <span style="
                transform: rotate(45deg);
                color: #FFFFFF;
                font-size: 11px;
                font-weight: 800;
                font-family: ui-sans-serif, system-ui, sans-serif;
                user-select: none;
            ">${label}</span>
        </div>
    `;

    return window.L.divIcon({
        className: 'custom-pin-marker custom-pin-transit',
        html,
        iconSize: [30, 30],
        iconAnchor: [15, 30],
        popupAnchor: [0, -30],
    });
}

/**
 * Panggil endpoint pencarian lokasi gratis Nominatim OpenStreetMap untuk Indonesia.
 *
 * @param {string} query
 * @returns {Promise<Array<Object>>}
 */
export async function searchLocationNominatim(query) {
    const trimmed = String(query || '').trim();
    if (trimmed.length < 3) return [];

    const url = `https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&countrycodes=id&limit=5&q=${encodeURIComponent(trimmed)}`;

    try {
        const response = await fetch(url, {
            headers: {
                Accept: 'application/json',
            },
        });
        if (!response.ok) {
            console.warn(`Nominatim search error: HTTP ${response.status}`);
            return [];
        }
        const data = await response.json();
        return Array.isArray(data) ? data : [];
    } catch (err) {
        console.warn('Gagal memanggil API pencarian Nominatim OSM:', err);
        return [];
    }
}

/**
 * Panggil endpoint Reverse Geocoding gratis Nominatim OpenStreetMap berdasarkan koordinat [lat, lon].
 *
 * @param {number|string} lat
 * @param {number|string} lon
 * @returns {Promise<Object|null>}
 */
export async function reverseGeocodeNominatim(lat, lon) {
    if (!lat || !lon) return null;

    const url = `https://nominatim.openstreetmap.org/reverse?format=json&addressdetails=1&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}`;

    try {
        const response = await fetch(url, {
            headers: {
                Accept: 'application/json',
            },
        });
        if (!response.ok) {
            console.warn(`Nominatim reverse error: HTTP ${response.status}`);
            return null;
        }
        return await response.json();
    } catch (err) {
        console.warn('Gagal memanggil API reverse geocoding Nominatim OSM:', err);
        return null;
    }
}

/**
 * Cocokkan nama provinsi hasil Nominatim dengan daftar resmi config/wilayah.php.
 *
 * @param {string} rawState
 * @param {Array<string>} provincesList
 * @returns {string|null}
 */
export function matchProvince(rawState, provincesList = []) {
    if (!rawState || !Array.isArray(provincesList) || provincesList.length === 0) return null;

    const normalized = rawState
        .toUpperCase()
        .replace(/PROVINSI\s+/g, '')
        .replace(/DAERAH KHUSUS IBUKOTA\s+/g, 'DKI ')
        .replace(/DAERAH ISTIMEWA\s+/g, 'D.I. ')
        .replace(/\bDI\s+/g, 'D.I. ')
        .replace(/KEP\.\s+/g, 'KEPULAUAN ')
        .trim();

    // 1. Pencocokan langsung (exact)
    const exact = provincesList.find((p) => p.toUpperCase() === normalized);
    if (exact) return exact;

    // 2. Pencocokan substring bolak-balik
    const contains = provincesList.find((p) => {
        const pUp = p.toUpperCase();
        return pUp.includes(normalized) || normalized.includes(pUp);
    });
    if (contains) return contains;

    // 3. Pencocokan kata kunci per kata (misal 'RIAU' vs 'KEPULAUAN RIAU')
    const stateWords = normalized.split(/[\s-]+/).filter((w) => w.length > 2);
    const wordMatch = provincesList.find((p) => {
        const pWords = p.toUpperCase().split(/[\s-]+/).filter((w) => w.length > 2);
        return stateWords.every((sw) => pWords.includes(sw)) || pWords.every((pw) => stateWords.includes(pw));
    });

    return wordMatch || null;
}

/**
 * Cocokkan nama kota / kabupaten hasil Nominatim dengan daftar kota pada provinsi yang terpilih.
 *
 * @param {string} rawCity
 * @param {Array<string>} availableCities
 * @returns {string|null}
 */
export function matchCity(rawCity, availableCities = []) {
    if (!rawCity || !Array.isArray(availableCities) || availableCities.length === 0) return null;

    const normalized = rawCity
        .toUpperCase()
        .replace(/KOTA ADMINISTRASI\s+/g, 'KOTA ')
        .replace(/KABUPATEN ADMINISTRASI\s+/g, 'KABUPATEN ')
        .replace(/KAB\.\s+/g, 'KABUPATEN ')
        .trim();

    // 1. Pencocokan langsung (exact)
    const exact = availableCities.find((c) => c.toUpperCase() === normalized);
    if (exact) return exact;

    // 2. Hilangkan prefix KOTA / KABUPATEN dan cocokkan nama intinya
    const coreName = normalized.replace(/^(KOTA|KABUPATEN)\s+/g, '').trim();
    if (coreName.length >= 3) {
        const coreMatch = availableCities.find((c) => {
            const cityCore = c.toUpperCase().replace(/^(KOTA|KABUPATEN)\s+/g, '').trim();
            return cityCore === coreName || cityCore.includes(coreName) || coreName.includes(cityCore);
        });
        if (coreMatch) return coreMatch;
    }

    return null;
}

/**
 * Cocokkan nama kecamatan hasil Nominatim dengan daftar kecamatan kota terkait.
 *
 * @param {string} rawDistrict
 * @param {Array<string>} availableDistricts
 * @returns {string|null}
 */
export function matchDistrict(rawDistrict, availableDistricts = []) {
    if (!rawDistrict || !Array.isArray(availableDistricts) || availableDistricts.length === 0) return null;

    const normalized = rawDistrict
        .toUpperCase()
        .replace(/KECAMATAN\s+/g, '')
        .replace(/KEC\.\s+/g, '')
        .trim();

    // 1. Exact match
    const exact = availableDistricts.find((d) => d.toUpperCase() === normalized);
    if (exact) return exact;

    // 2. Substring match
    const subMatch = availableDistricts.find((d) => {
        const dUp = d.toUpperCase();
        return dUp.includes(normalized) || normalized.includes(dUp);
    });
    if (subMatch) return subMatch;

    return null;
}

/**
 * Ekstrak komponen alamat terperinci dari objek respons Nominatim OSM.
 *
 * @param {Object} nominatimData
 * @returns {{
 *   addressText: string,
 *   rawState: string,
 *   rawCity: string,
 *   rawDistrict: string,
 *   rawVillage: string,
 *   postcode: string
 * }}
 */
export function extractAddressDetails(nominatimData) {
    if (!nominatimData || typeof nominatimData !== 'object') {
        return {
            addressText: '',
            rawState: '',
            rawCity: '',
            rawDistrict: '',
            rawVillage: '',
            postcode: '',
        };
    }

    const addr = nominatimData.address || {};

    // 1. Rangkai Alamat Lengkap: gabungan jalan, pabrik, gedung, kawasan industri, perumahan
    const addressParts = [];
    if (addr.building) addressParts.push(addr.building);
    if (addr.amenity && addr.amenity !== addr.building) addressParts.push(addr.amenity);
    if (addr.industrial) addressParts.push(addr.industrial);
    if (addr.road) addressParts.push(addr.road);
    if (addr.commercial && !addressParts.includes(addr.commercial)) addressParts.push(addr.commercial);
    if (addr.neighbourhood && !addressParts.includes(addr.neighbourhood)) addressParts.push(addr.neighbourhood);
    if (addr.suburb && !addressParts.includes(addr.suburb) && addressParts.length < 2) addressParts.push(addr.suburb);

    let addressText = addressParts.join(', ');
    if (!addressText && nominatimData.display_name) {
        addressText = nominatimData.display_name.split(',').slice(0, 3).map((s) => s.trim()).join(', ');
    }

    // 2. Provinsi
    const rawState = addr.state || addr.province || addr.region || '';

    // 3. Kota / Kabupaten
    const rawCity = addr.city || addr.county || addr.municipality || addr.city_district || addr.town || '';

    // 4. Kecamatan
    const rawDistrict = addr.city_district || addr.suburb || addr.district || addr.township || '';

    // 5. Kelurahan
    const rawVillage = addr.village || addr.neighbourhood || addr.quarter || addr.suburb || '';

    // 6. Kode Pos
    const postcode = addr.postcode || '';

    return {
        addressText,
        rawState,
        rawCity,
        rawDistrict,
        rawVillage,
        postcode,
    };
}
