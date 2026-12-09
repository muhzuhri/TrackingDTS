import { INDONESIA_CITIES, INDONESIA_DISTRICTS, getDistrictsFor } from './wilayah-indonesia.js';
import { readJsonScript, refreshIcons } from '../../utils/dom.js';
import {
    createPinIcon,
    createTransitPinIcon,
    searchLocationNominatim,
    reverseGeocodeNominatim,
    matchProvince,
    matchCity,
    matchDistrict,
    extractAddressDetails,
} from './map-picker.js';

/**
 * Komponen Alpine.js untuk form Input Booking B2B & FTZ CS dengan Leaflet Address Picker.
 */
export function bookingApp() {
    const config = readJsonScript('cs-input-booking-config', {});
    const prefill = config.prefillReceiver || {};

    return {
        isVendor: false,
        invoiceBillTo: 'pengirim',
        isBatamLocal: false,
        zonaBatam: '',
        batamZonesConfig: config.batamZonesConfig || {},
        provincesList: config.provincesList || [],

        // Moda layanan, pelabuhan & armada
        modaLayanan: 'Darat (Land Freight) - Min. 100 Kg',
        portOfLoading: '',
        portOfDischarge: '',
        jenisDokumen: '',
        namaKapal: '',

        // Multimodal / Multi-Leg Routing (Titik Transit & Live Preview Map)
        transitPoints: [],
        finalLegModa: 'darat',
        finalLegArmada: '',
        previewMapInstance: null,
        previewMarkers: [],
        previewPolylines: [],
        previewDebounceTimer: null,

        // Alamat & Bidang Teks Pengirim, Penerima & Vendor
        senderAlamat: '',
        senderKelurahan: '',
        senderKodepos: '29433',

        receiverAlamat: prefill.alamat || '',
        receiverKelurahan: prefill.kelurahan || '',
        receiverKodepos: prefill.kode_pos || '14350',

        vendorAlamat: '',
        vendorKelurahan: '',
        vendorKodepos: '29433',

        // Koordinat Pinpoint Peta (Leaflet + Nominatim)
        originLat: '1.1611000',
        originLng: '104.0044000',
        destLat: prefill.lat || '-6.1025000',
        destLng: prefill.lng || '106.8833000',
        vendorLat: '',
        vendorLng: '',

        // Kontrol Tampilan Peta
        showSenderMap: true,
        showReceiverMap: true,
        showVendorMap: false,

        // Status Feedback Reverse Geocoding
        senderMapStatus: '',
        receiverMapStatus: '',
        vendorMapStatus: '',
        isReverseGeocodingSender: false,
        isReverseGeocodingReceiver: false,
        isReverseGeocodingVendor: false,

        // Autocomplete Pencarian Alamat Nominatim OSM
        senderSearchQuery: '',
        receiverSearchQuery: '',
        vendorSearchQuery: '',
        senderSearchResults: [],
        receiverSearchResults: [],
        vendorSearchResults: [],
        isSearchingSender: false,
        isSearchingReceiver: false,
        isSearchingVendor: false,
        showSenderSearchDropdown: false,
        showReceiverSearchDropdown: false,
        showVendorSearchDropdown: false,
        senderSearchDebounceTimer: null,
        receiverSearchDebounceTimer: null,
        vendorSearchDebounceTimer: null,

        // Leaflet Map & Marker Instances
        senderMapInstance: null,
        senderMarkerInstance: null,
        receiverMapInstance: null,
        receiverMarkerInstance: null,
        vendorMapInstance: null,
        vendorMarkerInstance: null,

        get isFcl() {
            return this.modaLayanan === 'Laut FCL (Full Container)';
        },
        get isBatamFclAutoPriced() {
            return Boolean(this.isBatamLocal && this.isFcl && this.zonaBatam && this.batamZoneUnitRate > 0);
        },
        get batamZoneUnitRate() {
            if (!this.zonaBatam || !this.batamZonesConfig[this.zonaBatam]) return 0;
            const zone = this.batamZonesConfig[this.zonaBatam];
            const size = String(this.ukuranKontainer || '').toLowerCase();
            if (size.includes('40')) return zone.rate_40;
            if (size.includes('20')) return zone.rate_20;
            return 0;
        },
        get showKapal() {
            return this.modaLayanan.includes('Laut');
        },
        get showMaskapai() {
            return this.modaLayanan.includes('Udara') && !this.modaLayanan.includes('Laut');
        },

        // Kontainer
        withContainer: false,
        ukuranKontainer: 'Container 20 Feet',
        jumlahKontainer: 1,
        containerList: [''],
        bulkPasteInput: '',

        get containerString() {
            return this.containerList.map((s) => s.trim().toUpperCase()).filter((s) => s.length > 0).join(', ');
        },

        syncContainerString() {
            // Memicu reaktivitas getter containerString
        },

        onBatamLocalToggle() {
            if (this.isBatamLocal) {
                this.portOfLoading = 'Pelabuhan Batu Ampar';
                this.kotaAsal = 'BATAM';
                this.kotaTujuan = 'BATAM';
                this.senderProvName = 'KEPULAUAN RIAU';
                this.senderRegName = 'KOTA BATAM';
                this.senderKecName = 'Batu Ampar';

                // Kunci koordinat Pengirim ke Pelabuhan Batu Ampar Batam
                this.originLat = '1.1611000';
                this.originLng = '104.0044000';
                this.senderSearchQuery = 'Pelabuhan Batu Ampar, Batam';

                if (this.senderMarkerInstance) {
                    this.senderMarkerInstance.setLatLng([1.1611, 104.0044]);
                    this.senderMarkerInstance.dragging.disable();
                }
                if (this.senderMapInstance) {
                    this.senderMapInstance.setView([1.1611, 104.0044], 15);
                }

                // Arahkan Peta Penerima ke area Batam agar CS mudah memilih titik tujuan di Batam
                if (this.receiverMapInstance) {
                    this.receiverMapInstance.setView([1.1301, 104.0529], 12);
                }

                this.$nextTick(() => this.populateCities('sender'));
                if (this.isFcl) {
                    this.withContainer = true;
                    this.recalculateBatamFclTariff();
                }
            } else {
                this.zonaBatam = '';
                this.tarifFreight = 0;
                this.portOfDischarge = 'Pelabuhan Tanjung Priok';
                this.kotaTujuan = 'JAKARTA';
                this.senderSearchQuery = '';

                if (this.senderMarkerInstance) {
                    this.senderMarkerInstance.dragging.enable();
                }
            }
            refreshIcons(this);
        },

        recalculateBatamFclTariff() {
            if (!this.isBatamLocal || !this.isFcl) return;
            if (!this.zonaBatam || !this.batamZonesConfig[this.zonaBatam]) {
                this.tarifFreight = 0;
                return;
            }

            const zone = this.batamZonesConfig[this.zonaBatam];
            this.portOfDischarge = zone.port_of_discharge;
            const unitRate = this.batamZoneUnitRate;
            if (unitRate > 0) {
                const qty = Math.max(1, parseInt(this.jumlahKontainer, 10) || 1);
                this.tarifFreight = unitRate * qty;
            } else {
                this.tarifFreight = 0;
            }
        },

        syncContainerCount() {
            let targetCount = parseInt(this.jumlahKontainer, 10) || 1;
            if (targetCount < 1) targetCount = 1;
            this.jumlahKontainer = targetCount;
            while (this.containerList.length < targetCount) {
                this.containerList.push('');
            }
            if (this.containerList.length > targetCount) {
                this.containerList = this.containerList.slice(0, targetCount);
            }
            this.recalculateBatamFclTariff();
        },

        addContainerSlot() {
            this.containerList.push('');
            this.jumlahKontainer = this.containerList.length;
            this.recalculateBatamFclTariff();
            refreshIcons(this);
        },

        removeContainerSlot(index) {
            if (this.containerList.length > 1) {
                this.containerList.splice(index, 1);
                this.jumlahKontainer = this.containerList.length;
                this.recalculateBatamFclTariff();
            }
        },

        applyBulkPaste() {
            if (!this.bulkPasteInput || !this.bulkPasteInput.trim()) return;
            const parts = this.bulkPasteInput
                .split(/[,\n\r\t\s]+/)
                .map((s) => s.trim().toUpperCase())
                .filter((s) => s.length > 0);
            if (parts.length > 0) {
                this.containerList = parts;
                this.jumlahKontainer = parts.length;
                this.bulkPasteInput = '';
                this.recalculateBatamFclTariff();
            }
        },

        addTransitPoint() {
            this.transitPoints.push({
                location_name: '',
                moda: 'laut',
                armada_name: '',
                lat: '',
                lng: '',
                searchResults: [],
                showDropdown: false,
                isSearching: false,
                debounceTimer: null,
            });
            refreshIcons(this);
            this.schedulePreviewMapUpdate();
        },

        removeTransitPoint(index) {
            this.transitPoints.splice(index, 1);
            this.schedulePreviewMapUpdate();
        },

        onTransitSearchInput(index) {
            const tp = this.transitPoints[index];
            if (!tp) return;
            if (tp.debounceTimer) clearTimeout(tp.debounceTimer);

            const query = String(tp.location_name || '').trim();
            if (query.length < 3) {
                tp.searchResults = [];
                tp.showDropdown = false;
                return;
            }

            tp.debounceTimer = setTimeout(async () => {
                tp.isSearching = true;
                const results = await searchLocationNominatim(query);
                tp.searchResults = results;
                tp.isSearching = false;
                tp.showDropdown = results.length > 0;
            }, 400); // Debounce 400ms
        },

        selectTransitSearchResult(index, item) {
            const tp = this.transitPoints[index];
            if (!tp) return;

            const parts = item.display_name.split(',').map((s) => s.trim());
            tp.location_name = parts.slice(0, 3).join(', ');
            tp.lat = Number(item.lat).toFixed(7);
            tp.lng = Number(item.lon).toFixed(7);
            tp.showDropdown = false;
            tp.searchResults = [];

            // Deteksi otomatis saran moda berdasarkan nama lokasi
            const lowerName = item.display_name.toLowerCase();
            if (lowerName.includes('pelabuhan') || lowerName.includes('port') || lowerName.includes('dermaga') || lowerName.includes('harbour') || lowerName.includes('tanjung')) {
                tp.moda = 'laut';
            } else if (lowerName.includes('bandara') || lowerName.includes('airport') || lowerName.includes('udara') || lowerName.includes('aerodrome')) {
                tp.moda = 'udara';
            }

            this.schedulePreviewMapUpdate();
        },

        get transitPointsJson() {
            return JSON.stringify(
                this.transitPoints.map((tp) => ({
                    location_name: tp.location_name,
                    moda: tp.moda,
                    armada_name: tp.armada_name,
                    lat: tp.lat,
                    lng: tp.lng,
                }))
            );
        },

        async initPreviewMap() {
            const L = window.L || (window.loadLeaflet ? await window.loadLeaflet() : null);
            if (!L) return;
            const el = document.getElementById('multimodalPreviewMap');
            if (!el) return;
            if (this.previewMapInstance) {
                this.previewMapInstance.invalidateSize();
                return;
            }

            const initialOrigin = [parseFloat(this.originLat) || 1.1611, parseFloat(this.originLng) || 104.0044];
            const map = L.map(el, {
                scrollWheelZoom: false,
            }).setView(initialOrigin, 5);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(map);

            this.previewMapInstance = map;
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(() => map.invalidateSize()).observe(el);
            }
            this.$nextTick(() => {
                map.invalidateSize();
                this.renderMultimodalPreview();
            });
            setTimeout(() => map.invalidateSize(), 200);
        },

        refreshPreviewMap() {
            if (this.previewMapInstance) {
                this.previewMapInstance.invalidateSize();
            }
            this.renderMultimodalPreview();
            refreshIcons(this);
        },

        schedulePreviewMapUpdate() {
            if (this.previewDebounceTimer) clearTimeout(this.previewDebounceTimer);
            this.previewDebounceTimer = setTimeout(() => {
                this.renderMultimodalPreview();
            }, 350);
        },

        async renderMultimodalPreview() {
            if (!this.previewMapInstance) {
                this.initPreviewMap();
                if (!this.previewMapInstance) return;
            }

            const map = this.previewMapInstance;
            map.invalidateSize();

            this.previewMarkers.forEach((m) => map.removeLayer(m));
            this.previewMarkers = [];
            this.previewPolylines.forEach((p) => map.removeLayer(p));
            this.previewPolylines = [];

            const L = window.L;
            const allBounds = L.latLngBounds([]);

            const originCoord = [parseFloat(this.originLat) || 1.1611, parseFloat(this.originLng) || 104.0044];
            const destCoord = [parseFloat(this.destLat) || -6.1025, parseFloat(this.destLng) || 106.8833];

            allBounds.extend(originCoord);
            allBounds.extend(destCoord);

            // Marker Pin A (Pengirim)
            const markerA = L.marker(originCoord, {
                icon: createPinIcon('sender'),
                draggable: false,
            }).addTo(map).bindPopup(`<b>Titik Pengirim (A):</b><br>${this.senderAlamat || 'Lokasi Asal'}`);
            this.previewMarkers.push(markerA);

            // Marker Pin B (Penerima)
            const markerB = L.marker(destCoord, {
                icon: createPinIcon('receiver'),
                draggable: false,
            }).addTo(map).bindPopup(`<b>Titik Penerima (B):</b><br>${this.receiverAlamat || 'Lokasi Tujuan'}`);
            this.previewMarkers.push(markerB);

            const validTransits = this.transitPoints
                .map((tp, idx) => ({ tp, idx }))
                .filter(({ tp }) => tp.lat && tp.lng && !isNaN(parseFloat(tp.lat)) && !isNaN(parseFloat(tp.lng)));

            const drawSegment = (from, to, rawModa, label) => {
                const m = String(rawModa || 'darat').toLowerCase();
                const isDarat = m.includes('darat') || m.includes('truck') || m.includes('truk') || m.includes('land');
                const isLaut = m.includes('laut') || m.includes('sea') || m.includes('fcl') || m.includes('lcl') || m.includes('kapal');
                const isUdara = m.includes('udara') || m.includes('air') || m.includes('pesawat');

                const coords = [from, to];
                let strokeColor = '#D97706';
                let dashArray = null;
                let vehicleEmoji = '🚚';
                let vehicleName = 'Darat (Truk)';
                let vehicleBg = '#D97706';
                let modaShort = 'Truk';

                if (isLaut) {
                    strokeColor = '#2563EB'; // Biru laut
                    dashArray = '8, 8';
                    vehicleEmoji = '🚢';
                    vehicleName = 'Laut (Kapal)';
                    vehicleBg = '#2563EB';
                    modaShort = 'Kapal';
                } else if (isUdara) {
                    strokeColor = '#7C3AED'; // Ungu udara
                    dashArray = '6, 6';
                    vehicleEmoji = '✈️';
                    vehicleName = 'Udara (Pesawat)';
                    vehicleBg = '#7C3AED';
                    modaShort = 'Pesawat';
                }

                // 1. Gambar Garis Rute Segmen
                const polyline = L.polyline(coords, {
                    color: strokeColor,
                    weight: 4,
                    dashArray: dashArray,
                    opacity: 0.9,
                }).addTo(map).bindPopup(`<b>${label}</b><br>Moda Transportasi: <b>${vehicleName}</b>`);
                this.previewPolylines.push(polyline);

                // 2. Tampilkan Ikon Armada (Truk / Kapal / Pesawat) di tengah segmen garis
                const midCoord = [
                    (from[0] + to[0]) / 2,
                    (from[1] + to[1]) / 2,
                ];

                const vehicleIcon = L.divIcon({
                    className: 'custom-segment-vehicle-marker',
                    html: `
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="
                                background-color: ${vehicleBg};
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                border: 2.5px solid #ffffff;
                                box-shadow: 0 3px 10px rgba(0,0,0,0.35);
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 17px;
                                cursor: pointer;
                            ">
                                ${vehicleEmoji}
                            </div>
                            <div style="
                                background: rgba(15, 23, 42, 0.9);
                                color: #ffffff;
                                font-size: 10px;
                                font-weight: 700;
                                padding: 2px 7px;
                                border-radius: 9999px;
                                white-space: nowrap;
                                margin-top: 3px;
                                text-align: center;
                                box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                                pointer-events: none;
                                border: 1px solid rgba(255,255,255,0.25);
                            ">
                                ${vehicleEmoji} ${modaShort}
                            </div>
                        </div>
                    `,
                    iconSize: [40, 56],
                    iconAnchor: [20, 17],
                });

                const vehicleMarker = L.marker(midCoord, {
                    icon: vehicleIcon,
                    zIndexOffset: 600,
                }).addTo(map).bindPopup(`<b>${label}</b><br>Moda Transportasi: <b>${vehicleName}</b>`);

                this.previewMarkers.push(vehicleMarker);
            };

            if (validTransits.length === 0) {
                await drawSegment(originCoord, destCoord, this.modaLayanan, 'Rute Langsung: Pengirim &rarr; Penerima');
            } else {
                let currentPoint = originCoord;
                for (let i = 0; i < validTransits.length; i++) {
                    const { tp, idx } = validTransits[i];
                    const transitCoord = [parseFloat(tp.lat), parseFloat(tp.lng)];
                    allBounds.extend(transitCoord);

                    const transitMarker = L.marker(transitCoord, {
                        icon: createTransitPinIcon(`T${idx + 1}`),
                        draggable: true,
                    }).addTo(map).bindPopup(`<b>Titik Transit ${idx + 1}:</b><br>${tp.location_name || 'Transit'}<br><small class="text-blue-600 font-semibold">(Geser pin untuk sesuaikan titik)</small>`);

                    transitMarker.on('dragend', (e) => {
                        const newPos = e.target.getLatLng();
                        tp.lat = Number(newPos.lat).toFixed(7);
                        tp.lng = Number(newPos.lng).toFixed(7);
                        this.schedulePreviewMapUpdate();
                    });
                    this.previewMarkers.push(transitMarker);

                    await drawSegment(currentPoint, transitCoord, tp.moda, `Segmen ${i + 1}: Menuju Transit ${idx + 1}`);
                    currentPoint = transitCoord;
                }

                await drawSegment(currentPoint, destCoord, this.finalLegModa, `Segmen Akhir: Transit Terakhir &rarr; Penerima`);
            }

            if (allBounds.isValid()) {
                map.fitBounds(allBounds, { padding: [35, 35], maxZoom: 9 });
            }
        },

        onModaChange() {
            if (this.modaLayanan === 'Laut FCL (Full Container)') {
                this.withContainer = true;
                if (this.isBatamLocal && this.zonaBatam) {
                    this.recalculateBatamFclTariff();
                }
            } else {
                this.withContainer = false;
                this.zonaBatam = '';
                this.tarifFreight = 0;
                if (this.isBatamLocal) {
                    this.isBatamLocal = false;
                    this.onBatamLocalToggle();
                } else {
                    if (this.senderMarkerInstance) {
                        this.senderMarkerInstance.dragging.enable();
                    }
                }
            }
            refreshIcons(this);
        },

        onContainerToggle() {
            refreshIcons(this);
        },

        // Item barang
        items: [
            {
                deskripsi: '',
                jenis_barang: 'Non Dangerous Goods',
                dg_class: '',
                qty: 1,
                panjang: 0,
                lebar: 0,
                tinggi: 0,
                berat: 0,
            },
        ],

        addItem() {
            this.items.push({
                deskripsi: '',
                jenis_barang: 'Non Dangerous Goods',
                dg_class: '',
                qty: 1,
                panjang: 0,
                lebar: 0,
                tinggi: 0,
                berat: 0,
            });
            refreshIcons(this);
        },

        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        get totalQty() {
            return this.items.reduce((sum, it) => sum + (parseInt(it.qty, 10) || 0), 0);
        },

        get totalBeratKargo() {
            return this.items.reduce((sum, it) => sum + (parseFloat(it.berat) || 0), 0);
        },

        get totalBeratAktual() {
            return this.items.reduce((sum, it) => sum + ((parseFloat(it.berat) || 0) * (parseInt(it.qty, 10) || 0)), 0);
        },

        get hasAnyDg() {
            return this.items.some(it => it.jenis_barang === 'Dangerous Goods');
        },

        get isLautLcl() {
            return this.modaLayanan.includes('Laut LCL');
        },

        get isVolumetricMode() {
            return !this.isFcl && !this.isLautLcl;
        },

        volumetricDivisor: 4000,
        tarifDasarPerUnit: 0,

        get totalVolumeCbm() {
            return this.items.reduce((sum, it) => {
                const p = parseFloat(it.panjang) || 0;
                const l = parseFloat(it.lebar) || 0;
                const t = parseFloat(it.tinggi) || 0;
                const q = parseInt(it.qty, 10) || 0;
                return sum + (((p * l * t) / 1000000) * q);
            }, 0);
        },

        get totalVolumeWeight() {
            if (this.isLautLcl) {
                return this.totalVolumeCbm * 1000;
            }
            const div = parseInt(this.volumetricDivisor, 10) || 4000;
            return this.items.reduce((sum, it) => {
                const p = parseFloat(it.panjang) || 0;
                const l = parseFloat(it.lebar) || 0;
                const t = parseFloat(it.tinggi) || 0;
                const q = parseInt(it.qty, 10) || 0;
                return sum + (((p * l * t) / div) * q);
            }, 0);
        },

        get chargeableWeight() {
            return Math.max(this.totalVolumeWeight, this.totalBeratAktual);
        },

        get chargeableUnit() {
            if (this.isLautLcl) {
                return this.chargeableWeight / 1000;
            }
            return this.chargeableWeight;
        },

        recalculateUnitTariff() {
            if (!this.isBatamFclAutoPriced && (parseFloat(this.tarifDasarPerUnit) || 0) > 0) {
                const rawMultiplier = this.isLautLcl ? this.chargeableUnit : Math.round(this.chargeableUnit);
                const multiplier = rawMultiplier > 0 ? rawMultiplier : 1;
                this.tarifFreight = Math.round((parseFloat(this.tarifDasarPerUnit) || 0) * multiplier);
            }
        },

        // Keuangan & pajak kepabeanan
        enablePajakKepabeanan: false,
        hargaBm: 0,
        persenBm: 5,
        hargaPph: 0,
        persenPph: 2.5,
        hargaPpn: 0,
        persenPpn: 11,
        fasilitasFtz: true,
        tarifFreight: 0,
        jasaDokumen: 0,
        jasaDokumenQty: 1,
        biayaBl: 0,
        biayaBlQty: 1,

        syncAllHarga(val) {
            this.hargaBm = val;
            this.hargaPph = val;
            this.hargaPpn = val;
        },

        get calculatedBm() {
            const subtotal = (parseFloat(this.hargaBm) || 0) * this.totalQty;
            return Math.round((subtotal * (parseFloat(this.persenBm) || 0)) / 100);
        },

        get calculatedPph() {
            const subtotal = (parseFloat(this.hargaPph) || 0) * this.totalQty;
            return Math.round((subtotal * (parseFloat(this.persenPph) || 0)) / 100);
        },

        get calculatedPpn() {
            if (this.fasilitasFtz) return 0;
            const subtotal = (parseFloat(this.hargaPpn) || 0) * this.totalQty;
            return Math.round((subtotal * (parseFloat(this.persenPpn) || 0)) / 100);
        },

        get totalPajak() {
            return this.calculatedBm + this.calculatedPph + this.calculatedPpn;
        },

        get totalJasaDokumen() {
            return (parseFloat(this.jasaDokumen) || 0) * (parseInt(this.jasaDokumenQty, 10) || 0);
        },

        get totalBiayaBl() {
            if (!this.isLautLcl && !this.isFcl) return 0;
            return (parseFloat(this.biayaBl) || 0) * (parseInt(this.biayaBlQty, 10) || 0);
        },

        get totalJasa() {
            return (parseFloat(this.tarifFreight) || 0) + this.totalJasaDokumen + this.totalBiayaBl;
        },

        get invoicePpn() {
            return this.fasilitasFtz ? 0 : Math.round(this.totalJasa * 0.11);
        },

        get totalTagihan() {
            return this.totalJasa + this.invoicePpn;
        },

        // Wilayah Indonesia & dropdown berjenjang
        kotaAsal: 'BATAM',
        kotaTujuan: prefill.kota || 'JAKARTA',

        senderProvName: 'KEPULAUAN RIAU',
        senderRegName: 'KOTA BATAM',
        senderKecName: 'Batu Ampar',

        receiverProvName: prefill.provinsi || 'DKI JAKARTA',
        receiverRegName: prefill.kota || 'KOTA JAKARTA UTARA',
        receiverKecName: prefill.kecamatan || 'Tanjung Priok',

        vendorProvName: 'KEPULAUAN RIAU',
        vendorRegName: 'KOTA BATAM',
        vendorKecName: 'Batu Ampar',

        indonesiaData: INDONESIA_CITIES,
        indonesiaDistricts: INDONESIA_DISTRICTS,

        getDistrictsFor,

        populateCities(role) {
            const el = this.$refs[`${role}CitySelect`];
            if (!el) return;

            const provKey = `${role}ProvName`;
            const regKey = `${role}RegName`;
            const provName = this[provKey];
            const cities = this.indonesiaData[provName] || [`${provName} Kota`];

            el.innerHTML = '<option value="">-- Pilih Kota/Kab --</option>';
            cities.forEach((c) => {
                const opt = document.createElement('option');
                opt.value = c;
                opt.textContent = c;
                if (c === this[regKey]) opt.selected = true;
                el.appendChild(opt);
            });

            if (!cities.includes(this[regKey]) && cities.length > 0) {
                this[regKey] = cities[0];
                el.value = cities[0];
            }

            this.populateDistricts(role);
        },

        populateDistricts(role) {
            const el = this.$refs[`${role}DistSelect`];
            if (!el) return;

            const regKey = `${role}RegName`;
            const kecKey = `${role}KecName`;
            const districts = this.getDistrictsFor(this[regKey]);

            el.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
            districts.forEach((d) => {
                const opt = document.createElement('option');
                opt.value = d;
                opt.textContent = d;
                if (d === this[kecKey]) opt.selected = true;
                el.appendChild(opt);
            });

            if (!districts.includes(this[kecKey]) && districts.length > 0) {
                this[kecKey] = districts[0];
                el.value = districts[0];
            }
        },

        populateSenderCities() {
            this.populateCities('sender');
        },
        populateSenderDistricts() {
            this.populateDistricts('sender');
        },
        populateReceiverCities() {
            this.populateCities('receiver');
        },
        populateReceiverDistricts() {
            this.populateDistricts('receiver');
        },
        populateVendorCities() {
            this.populateCities('vendor');
        },
        populateVendorDistricts() {
            this.populateDistricts('vendor');
        },

        onSenderProvChange() {
            this.populateCities('sender');
        },
        onSenderRegChange(val) {
            this.senderRegName = val;
            this.populateDistricts('sender');
        },
        onReceiverProvChange() {
            this.populateCities('receiver');
        },
        onReceiverRegChange(val) {
            this.receiverRegName = val;
            this.populateDistricts('receiver');
        },
        onVendorProvChange() {
            this.populateCities('vendor');
        },
        onVendorRegChange(val) {
            this.vendorRegName = val;
            this.populateDistricts('vendor');
        },

        // =========================================================================
        // MAP PICKER: INISIALISASI & METODE INTERAKTIF
        // =========================================================================

        toggleMap(role) {
            if (role === 'sender') {
                this.showSenderMap = !this.showSenderMap;
                if (this.showSenderMap) {
                    this.$nextTick(() => {
                        if (this.senderMapInstance) {
                            this.senderMapInstance.invalidateSize();
                        } else {
                            this.initSingleMap('sender');
                        }
                    });
                }
            } else if (role === 'receiver') {
                this.showReceiverMap = !this.showReceiverMap;
                if (this.showReceiverMap) {
                    this.$nextTick(() => {
                        if (this.receiverMapInstance) {
                            this.receiverMapInstance.invalidateSize();
                        } else {
                            this.initSingleMap('receiver');
                        }
                    });
                }
            } else if (role === 'vendor') {
                this.showVendorMap = !this.showVendorMap;
                if (this.showVendorMap) {
                    this.$nextTick(() => {
                        if (this.vendorMapInstance) {
                            this.vendorMapInstance.invalidateSize();
                        } else {
                            this.initSingleMap('vendor');
                        }
                    });
                }
            }
            refreshIcons(this);
        },

        async initSingleMap(role) {
            const L = window.L || (window.loadLeaflet ? await window.loadLeaflet() : null);
            if (!L) return;

            const mapContainerId = role === 'sender' ? 'senderMap' : (role === 'receiver' ? 'receiverMap' : 'vendorMap');
            const el = document.getElementById(mapContainerId);
            if (!el) return;

            if (role === 'sender' && this.senderMapInstance) {
                this.senderMapInstance.invalidateSize();
                return;
            }
            if (role === 'receiver' && this.receiverMapInstance) {
                this.receiverMapInstance.invalidateSize();
                return;
            }
            if (role === 'vendor' && this.vendorMapInstance) {
                this.vendorMapInstance.invalidateSize();
                return;
            }

            const initialLat = role === 'sender'
                ? parseFloat(this.originLat) || 1.1611
                : (role === 'receiver' ? parseFloat(this.destLat) || -6.1025 : parseFloat(this.vendorLat) || 1.1301);
            const initialLng = role === 'sender'
                ? parseFloat(this.originLng) || 104.0044
                : (role === 'receiver' ? parseFloat(this.destLng) || 106.8833 : parseFloat(this.vendorLng) || 104.0529);
            const initialZoom = role === 'sender' ? 14 : (role === 'receiver' ? 12 : 13);

            const map = L.map(el, {
                scrollWheelZoom: false,
            }).setView([initialLat, initialLng], initialZoom);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(map);
            setTimeout(() => map.invalidateSize(), 200);

            const isDraggable = role === 'sender' ? !this.isBatamLocal : true;
            const marker = L.marker([initialLat, initialLng], {
                icon: createPinIcon(role),
                draggable: isDraggable,
            }).addTo(map);

            marker.on('dragend', (e) => {
                const latlng = e.target.getLatLng();
                this.handleLocationPick(role, latlng.lat, latlng.lng);
            });

            map.on('click', (e) => {
                if (role === 'sender' && this.isBatamLocal) return;
                marker.setLatLng(e.latlng);
                this.handleLocationPick(role, e.latlng.lat, e.latlng.lng);
            });

            if (role === 'sender') {
                this.senderMapInstance = map;
                this.senderMarkerInstance = marker;
            } else if (role === 'receiver') {
                this.receiverMapInstance = map;
                this.receiverMarkerInstance = marker;
            } else if (role === 'vendor') {
                this.vendorMapInstance = map;
                this.vendorMarkerInstance = marker;
            }

            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(() => map.invalidateSize()).observe(el);
            }
            this.$nextTick(() => {
                map.invalidateSize();
            });
        },

        async initAllMaps() {
            await this.initSingleMap('sender');
            await this.initSingleMap('receiver');
            if (this.isVendor && this.showVendorMap) {
                await this.initSingleMap('vendor');
            }
        },

        onSearchInput(role) {
            const timerProp = role === 'sender' ? 'senderSearchDebounceTimer' : (role === 'receiver' ? 'receiverSearchDebounceTimer' : 'vendorSearchDebounceTimer');
            if (this[timerProp]) clearTimeout(this[timerProp]);

            const query = (role === 'sender' ? this.senderSearchQuery : (role === 'receiver' ? this.receiverSearchQuery : this.vendorSearchQuery)).trim();
            if (query.length < 3) {
                if (role === 'sender') {
                    this.senderSearchResults = [];
                    this.showSenderSearchDropdown = false;
                } else if (role === 'receiver') {
                    this.receiverSearchResults = [];
                    this.showReceiverSearchDropdown = false;
                } else {
                    this.vendorSearchResults = [];
                    this.showVendorSearchDropdown = false;
                }
                return;
            }

            this[timerProp] = setTimeout(async () => {
                if (role === 'sender') this.isSearchingSender = true;
                else if (role === 'receiver') this.isSearchingReceiver = true;
                else this.isSearchingVendor = true;

                const results = await searchLocationNominatim(query);

                if (role === 'sender') {
                    this.senderSearchResults = results;
                    this.isSearchingSender = false;
                    this.showSenderSearchDropdown = true;
                } else if (role === 'receiver') {
                    this.receiverSearchResults = results;
                    this.isSearchingReceiver = false;
                    this.showReceiverSearchDropdown = true;
                } else {
                    this.vendorSearchResults = results;
                    this.isSearchingVendor = false;
                    this.showVendorSearchDropdown = true;
                }
            }, 500); // Debounce 500ms
        },

        selectSearchResult(role, item) {
            const lat = parseFloat(item.lat);
            const lon = parseFloat(item.lon);

            if (role === 'sender') {
                this.showSenderSearchDropdown = false;
                this.senderSearchQuery = item.display_name.split(',').slice(0, 2).map((s) => s.trim()).join(', ');
                if (this.senderMarkerInstance) this.senderMarkerInstance.setLatLng([lat, lon]);
                if (this.senderMapInstance) this.senderMapInstance.setView([lat, lon], 16);
            } else if (role === 'receiver') {
                this.showReceiverSearchDropdown = false;
                this.receiverSearchQuery = item.display_name.split(',').slice(0, 2).map((s) => s.trim()).join(', ');
                if (this.receiverMarkerInstance) this.receiverMarkerInstance.setLatLng([lat, lon]);
                if (this.receiverMapInstance) this.receiverMapInstance.setView([lat, lon], 16);
            } else {
                this.showVendorSearchDropdown = false;
                this.vendorSearchQuery = item.display_name.split(',').slice(0, 2).map((s) => s.trim()).join(', ');
                if (this.vendorMarkerInstance) this.vendorMarkerInstance.setLatLng([lat, lon]);
                if (this.vendorMapInstance) this.vendorMapInstance.setView([lat, lon], 16);
            }

            this.applyExtractedAddress(role, item, lat, lon);
        },

        async handleLocationPick(role, lat, lng) {
            const latFixed = Number(lat).toFixed(7);
            const lngFixed = Number(lng).toFixed(7);

            if (role === 'sender') {
                this.originLat = latFixed;
                this.originLng = lngFixed;
                this.isReverseGeocodingSender = true;
            } else if (role === 'receiver') {
                this.destLat = latFixed;
                this.destLng = lngFixed;
                this.isReverseGeocodingReceiver = true;
            } else {
                this.vendorLat = latFixed;
                this.vendorLng = lngFixed;
                this.isReverseGeocodingVendor = true;
            }

            const reverseData = await reverseGeocodeNominatim(lat, lng);

            if (role === 'sender') this.isReverseGeocodingSender = false;
            else if (role === 'receiver') this.isReverseGeocodingReceiver = false;
            else this.isReverseGeocodingVendor = false;

            if (reverseData) {
                this.applyExtractedAddress(role, reverseData, lat, lng);
            }
        },

        applyExtractedAddress(role, nominatimData, lat, lon) {
            const details = extractAddressDetails(nominatimData);
            const isSender = role === 'sender';
            const isReceiver = role === 'receiver';
            const isVendor = role === 'vendor';

            if (isSender) {
                this.originLat = Number(lat).toFixed(7);
                this.originLng = Number(lon).toFixed(7);
            } else if (isReceiver) {
                this.destLat = Number(lat).toFixed(7);
                this.destLng = Number(lon).toFixed(7);
            } else {
                this.vendorLat = Number(lat).toFixed(7);
                this.vendorLng = Number(lon).toFixed(7);
            }

            // 1. Alamat Lengkap: isi jika kosong atau perbarui
            const alamatProp = isSender ? 'senderAlamat' : (isReceiver ? 'receiverAlamat' : 'vendorAlamat');
            if (details.addressText) {
                if (!this[alamatProp] || this[alamatProp].trim() === '') {
                    this[alamatProp] = details.addressText;
                }
            }

            // 2. Provinsi: langsung gunakan hasil Maps (Nominatim), format rapi
            const rawState = (details.rawState || '').toUpperCase().replace(/^PROVINSI\s+/i, '').trim();
            if (rawState) {
                if (isSender && !this.isBatamLocal) {
                    this.senderProvName = rawState;
                } else if (isReceiver) {
                    this.receiverProvName = rawState;
                } else if (isVendor) {
                    this.vendorProvName = rawState;
                }
            }

            // 3. Kota / Kabupaten: langsung gunakan hasil Maps (Nominatim), format rapi
            let rawCity = (details.rawCity || '').toUpperCase().trim();
            if (rawCity) {
                if (isSender && !this.isBatamLocal) {
                    this.senderRegName = rawCity;
                    this.kotaAsal = rawCity;
                } else if (isReceiver) {
                    this.receiverRegName = rawCity;
                    this.kotaTujuan = rawCity;
                } else if (isVendor) {
                    this.vendorRegName = rawCity;
                }
            }

            // 4. Kecamatan: langsung gunakan hasil Maps (Nominatim), format Title Case
            const rawDistrict = (details.rawDistrict || '').trim();
            if (rawDistrict) {
                if (isSender && !this.isBatamLocal) {
                    this.senderKecName = rawDistrict;
                } else if (isReceiver) {
                    this.receiverKecName = rawDistrict;
                } else if (isVendor) {
                    this.vendorKecName = rawDistrict;
                }
            }

            // 5. Kelurahan
            if (details.rawVillage) {
                const kelProp = isSender ? 'senderKelurahan' : (isReceiver ? 'receiverKelurahan' : 'vendorKelurahan');
                this[kelProp] = details.rawVillage;
            }

            // 6. Kode Pos
            if (details.postcode) {
                const posProp = isSender ? 'senderKodepos' : (isReceiver ? 'receiverKodepos' : 'vendorKodepos');
                this[posProp] = details.postcode;
            }

            // Notifikasi / Flash Status Sinkronisasi
            const locationSummary = details.addressText || details.rawDistrict || details.rawCity || 'Koordinat terpilih';
            const statusMsg = `Lokasi disinkronkan: ${locationSummary} (${Number(lat).toFixed(4)}, ${Number(lon).toFixed(4)})`;

            if (isSender) {
                this.senderMapStatus = statusMsg;
                setTimeout(() => { this.senderMapStatus = ''; }, 4500);
            } else if (isReceiver) {
                this.receiverMapStatus = statusMsg;
                setTimeout(() => { this.receiverMapStatus = ''; }, 4500);
            } else {
                this.vendorMapStatus = statusMsg;
                setTimeout(() => { this.vendorMapStatus = ''; }, 4500);
            }
        },

        init() {
            if (config.prefillBooking) {
                const pb = config.prefillBooking;
                Object.entries(pb).forEach(([k, v]) => {
                    if (v !== undefined && v !== null) {
                        if (k === 'items' && Array.isArray(v) && v.length > 0) {
                            this.items = v;
                        } else if (k !== 'items') {
                            this[k] = v;
                        }
                    }
                });
                this.$nextTick(() => {
                    if (!this.tarifFreight && this.tarifDasarPerUnit > 0 && typeof this.recalculateUnitTariff === 'function') {
                        this.recalculateUnitTariff();
                    }
                });
            }
            this.$nextTick(() => {
                this.initAllMaps();
                this.initPreviewMap();
                if (window.lucide) window.lucide.createIcons();
            });

            this.$watch('isVendor', (val) => {
                if (val) {
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                }
            });

            // Sinkronisasi otomatis Kota Asal & Kota Tujuan dari Pengirim & Penerima (tetap bisa diedit manual)
            this.$watch('senderRegName', (val) => {
                if (val && !this.isBatamLocal) {
                    this.kotaAsal = val.toUpperCase().trim();
                }
            });
            this.$watch('receiverRegName', (val) => {
                if (val) {
                    this.kotaTujuan = val.toUpperCase().trim();
                }
            });

            this.$watch('originLat', () => this.schedulePreviewMapUpdate());
            this.$watch('originLng', () => this.schedulePreviewMapUpdate());
            this.$watch('destLat', () => this.schedulePreviewMapUpdate());
            this.$watch('destLng', () => this.schedulePreviewMapUpdate());
            this.$watch('modaLayanan', () => this.schedulePreviewMapUpdate());
            this.$watch('finalLegModa', () => this.schedulePreviewMapUpdate());
        },
    };
}

window.bookingApp = bookingApp;

(function initBookingAutoDraft() {
    const DRAFT_KEY = 'dts_cs_booking_draft_v1';
    const setup = () => {
        const form = document.querySelector('form[action*="/booking"]');
        if (!form) return;

        // Restore draft if available
        try {
            const raw = localStorage.getItem(DRAFT_KEY);
            if (raw) {
                const draft = JSON.parse(raw);
                Object.entries(draft).forEach(([name, value]) => {
                    const els = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
                    els.forEach((el) => {
                        if (el.type === 'file' || el.type === 'hidden') return;
                        if (el.type === 'radio') {
                            el.checked = (el.value === String(value));
                            if (el.checked) el.dispatchEvent(new Event('change', { bubbles: true }));
                        } else if (el.type === 'checkbox') {
                            el.checked = Boolean(value);
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                        } else if (!el.value) {
                            el.value = value;
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                });
            }
        } catch (e) {}

        // Save draft on input/change
        let timer = null;
        let isSubmitting = false;
        const saveDraft = () => {
            if (isSubmitting) return;
            clearTimeout(timer);
            timer = setTimeout(() => {
                const data = {};
                form.querySelectorAll('input, select, textarea').forEach((el) => {
                    if (!el.name || el.type === 'file' || el.type === 'hidden' || el.name === '_token') return;
                    if (el.type === 'radio') {
                        if (el.checked) data[el.name] = el.value;
                    } else if (el.type === 'checkbox') {
                        data[el.name] = el.checked;
                    } else {
                        data[el.name] = el.value;
                    }
                });
                try {
                    localStorage.setItem(DRAFT_KEY, JSON.stringify(data));
                } catch (e) {}
            }, 300);
        };

        form.addEventListener('input', saveDraft);
        form.addEventListener('change', saveDraft);
        form.addEventListener('submit', () => {
            isSubmitting = true;
            clearTimeout(timer);
            try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
        }, { capture: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setup);
    } else {
        setup();
    }
})();
