@extends('layouts.dashboard')

@section('title', 'Buat Pengajuan Pengiriman Baru')

@section('content')
<div class="space-y-6" x-data="customerOrderForm()">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('dashboard.customer') }}" class="hover:text-blue-600">Dashboard Pesanan</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Pengajuan Baru</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Formulir Pengajuan Pengiriman Kargo B2B</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Lengkapi referensi kesepakatan penawaran & data detail konsinyee/penerima tujuan. Data ini akan diproses langsung oleh tim Customer Service DTS.
            </p>
        </div>

        <a href="{{ route('dashboard.customer') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    <!-- Error Validation Alert -->
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm space-y-1.5 shadow-2xs">
            <div class="flex items-center gap-2 font-bold text-rose-900">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600"></i>
                <span>Terdapat kesalahan pengisian formulir:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 pl-6 text-rose-700 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('dashboard.customer.orders.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- SECTION 1: REFERENSI KESEPAKATAN (PENAWARAN & PO) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs">
                        1
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Referensi Kesepakatan (Penawaran & PO)</h2>
                        <p class="text-[11px] text-slate-500">Nomor kesepakatan tarif resmi antara perusahaan Anda dan PT DTS Batam.</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 text-[11px] font-semibold rounded-md bg-blue-50 text-blue-700 border border-blue-200">
                    Wajib Diisi
                </span>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Nomor Penawaran -->
                <div>
                    <label for="nomor_penawaran" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nomor Surat Penawaran DTS <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="file-badge" class="w-4 h-4"></i>
                        </span>
                        <input type="text" id="nomor_penawaran" name="nomor_penawaran" value="{{ old('nomor_penawaran') }}" required
                               placeholder="Contoh: SPH-DTS/2026/XI/089"
                               class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Nomor surat penawaran harga resmi yang dikirimkan tim DTS via email.</p>
                </div>

                <!-- Nomor PO -->
                <div>
                    <label for="nomor_po" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nomor Purchase Order (PO) Perusahaan <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="shopping-cart" class="w-4 h-4"></i>
                        </span>
                        <input type="text" id="nomor_po" name="nomor_po" value="{{ old('nomor_po') }}" required
                               placeholder="Contoh: PO-MM-2026-0045"
                               class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Nomor PO internal perusahaan Anda untuk pengiriman ini.</p>
                </div>
            </div>
        </div>

        <!-- SECTION 2: DATA PENERIMA / CONSIGNEE & TITIK PETA LOKASI -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                        2
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Data Penerima (Consignee) & Titik Lokasi Peta</h2>
                        <p class="text-[11px] text-slate-500">Tentukan nama pabrik/kantor penerima dan pilih titik lokasi tepat pada peta interaktif.</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 text-[11px] font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Tujuan Pengiriman
                </span>
            </div>

            <div class="p-6 space-y-5">
                
                <!-- Nama & Kontak Penerima -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-1">
                        <label for="penerima_nama" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama Konsinyee / Perusahaan Penerima <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="penerima_nama" name="penerima_nama" value="{{ old('penerima_nama') }}" required
                               placeholder="Contoh: PT Surya Utama Semesta"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label for="penerima_pic" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama PIC Penerima (Opsional)
                        </label>
                        <input type="text" id="penerima_pic" name="penerima_pic" value="{{ old('penerima_pic') }}"
                               placeholder="Contoh: Bpk. Haryanto"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label for="penerima_telepon" class="block text-xs font-bold text-slate-700 mb-1.5">
                            No. WhatsApp / Telepon Penerima <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="penerima_telepon" name="penerima_telepon" value="{{ old('penerima_telepon') }}" required
                               placeholder="Contoh: 081234567890"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>

                <!-- Alamat Textarea & Hidden Coordinates -->
                <div>
                    <label for="penerima_alamat" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Alamat Lengkap Pengiriman (Gedung, Jalan, Kawasan Industri) <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="penerima_alamat" name="penerima_alamat" rows="2" required x-model="penerimaAlamat"
                              placeholder="Alamat akan terisi otomatis saat memilih titik di peta, atau ketik manual..."
                              class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">{{ old('penerima_alamat') }}</textarea>
                </div>

                <!-- Input Tersembunyi Koordinat Peta -->
                <input type="hidden" name="penerima_lat" :value="destLat">
                <input type="hidden" name="penerima_lng" :value="destLng">

                <!-- INTERACTIVE LEAFLET MINI-MAP & SEARCH BAR -->
                <div class="space-y-3 pt-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-700 flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600"></i>
                            <span>Pinpoint Lokasi Penerima (Leaflet & OpenStreetMap)</span>
                        </label>
                        <span class="text-[11px] text-slate-500">
                            Koordinat: <strong class="font-mono text-emerald-700" x-text="destLat ? destLat.toFixed(4) + ', ' + destLng.toFixed(4) : 'Belum dipilih'"></strong>
                        </span>
                    </div>

                    <!-- Autocomplete Search Bar Nominatim -->
                    <div class="relative">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="search" class="w-4 h-4"></i>
                            </span>
                            <input type="text"
                                   x-model="searchQuery"
                                   @input.debounce.500ms="searchLocation()"
                                   @focus="if(searchResults.length > 0) showDropdown = true"
                                   placeholder="Cari nama pabrik, pelabuhan, jalan, atau kawasan tujuan (contoh: Kawasan Industri Cikarang)..."
                                   class="w-full pl-9 pr-10 py-2.5 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                            
                            <span x-show="isSearching" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </span>
                        </div>

                        <!-- Dropdown Hasil Pencarian -->
                        <div x-show="showDropdown && searchResults.length > 0"
                             x-cloak
                             @click.outside="showDropdown = false"
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-300 rounded-xl shadow-lg z-50 max-h-56 overflow-y-auto divide-y divide-slate-100">
                            <template x-for="(res, idx) in searchResults" :key="idx">
                                <div @click="selectLocation(res)"
                                     class="p-2.5 hover:bg-emerald-50/70 cursor-pointer transition-colors text-left">
                                    <p class="text-xs font-bold text-slate-800" x-text="res.display_name.split(',')[0]"></p>
                                    <p class="text-[11px] text-slate-500 truncate" x-text="res.display_name"></p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Wadah Mini-Map Leaflet -->
                    <div class="relative">
                        <div id="customerDestMap" class="w-full h-56 rounded-xl border border-slate-300 relative overflow-hidden bg-slate-100 shadow-2xs z-0"></div>

                        <div class="absolute bottom-2 left-2 z-[400] bg-white/95 backdrop-blur-xs px-2.5 py-1 rounded-lg border border-slate-200 text-[10px] text-slate-700 shadow-xs flex items-center gap-1.5 pointer-events-none">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            <span>Klik pada peta atau geser pin B ke lokasi tujuan gudang/pabrik</span>
                        </div>
                    </div>

                    <!-- Status Geocoding -->
                    <div x-show="mapStatus" x-cloak class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium flex items-center gap-1.5">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span x-text="mapStatus"></span>
                    </div>
                </div>

                <!-- Dropdown Wilayah Bertingkat Tujuan -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Tujuan *</label>
                        <select x-model="destProv" @change="onProvChange()" required
                                class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="">-- Pilih Provinsi --</option>
                            @foreach($provincesList as $prov)
                                <option value="{{ $prov }}">{{ $prov }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="penerima_provinsi" :value="destProv">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                        <select x-model="destCity" @change="onCityChange()" required
                                class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="">-- Pilih Kota/Kab --</option>
                            <template x-for="c in cityOptions" :key="c">
                                <option :value="c" x-text="c" :selected="c === destCity"></option>
                            </template>
                        </select>
                        <input type="hidden" name="penerima_kota" :value="destCity">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan Tujuan *</label>
                        <select x-model="destKec" required
                                class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="">-- Pilih Kecamatan --</option>
                            <template x-for="k in kecOptions" :key="k">
                                <option :value="k" x-text="k" :selected="k === destKec"></option>
                            </template>
                        </select>
                        <input type="hidden" name="penerima_kecamatan" :value="destKec">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan / Desa (Opsional)</label>
                        <input type="text" name="penerima_kelurahan" x-model="destKel"
                               placeholder="Kelurahan"
                               class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos (Opsional)</label>
                        <input type="text" name="penerima_kode_pos" x-model="destPostal"
                               placeholder="Contoh: 17530"
                               class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>

                <!-- Catatan Tambahan -->
                <div class="pt-2 border-t border-slate-100">
                    <label for="catatan" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Catatan Khusus Pengiriman (Opsional)
                    </label>
                    <textarea id="catatan" name="catatan" rows="2"
                              placeholder="Contoh: Bongkar kargo menggunakan forklift, harap konfirmasi PIC 2 jam sebelum tiba di gerbang pabrik..."
                              class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">{{ old('catatan') }}</textarea>
                </div>

            </div>
        </div>

        <!-- Tombol Aksi Submit -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('dashboard.customer') }}"
               class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors">
                Batal
            </a>
            <button type="submit"
                    class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i>
                <span>Kirim Pengajuan Pengiriman</span>
            </button>
        </div>

    </form>
</div>

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
function customerOrderForm() {
    return {
        penerimaAlamat: '{{ old("penerima_alamat", "") }}',
        destLat: {{ old("penerima_lat", -6.2088) }},
        destLng: {{ old("penerima_lng", 106.8456) }},
        destProv: '{{ old("penerima_provinsi", "DKI JAKARTA") }}',
        destCity: '{{ old("penerima_kota", "KOTA JAKARTA PUSAT") }}',
        destKec: '{{ old("penerima_kecamatan", "") }}',
        destKel: '{{ old("penerima_kelurahan", "") }}',
        destPostal: '{{ old("penerima_kode_pos", "") }}',
        
        searchQuery: '',
        searchResults: [],
        showDropdown: false,
        isSearching: false,
        mapStatus: '',
        map: null,
        marker: null,

        cityOptions: [],
        kecOptions: [],

        init() {
            this.$nextTick(() => {
                this.initMap();
                this.loadCities();
            });
        },

        initMap() {
            const container = document.getElementById('customerDestMap');
            if (!container || !window.L) return;

            this.map = L.map(container).setView([this.destLat, this.destLng], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(this.map);

            const icon = L.divIcon({
                className: 'custom-pin-marker',
                html: `
                    <div style="background-color: #059669; width: 32px; height: 32px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); border: 2.5px solid #FFFFFF; box-shadow: 0 3px 8px rgba(0,0,0,0.35); display: flex; align-items: center; justify-content: center; cursor: grab;">
                        <span style="transform: rotate(45deg); color: #FFFFFF; font-size: 13px; font-weight: 800;">B</span>
                    </div>
                `,
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            this.marker = L.marker([this.destLat, this.destLng], {
                draggable: true,
                icon: icon
            }).addTo(this.map);

            this.marker.on('dragend', (e) => {
                const pos = e.target.getLatLng();
                this.updateCoords(pos.lat, pos.lng);
                this.reverseGeocode(pos.lat, pos.lng);
            });

            this.map.on('click', (e) => {
                this.marker.setLatLng(e.latlng);
                this.updateCoords(e.latlng.lat, e.latlng.lng);
                this.reverseGeocode(e.latlng.lat, e.latlng.lng);
            });

            setTimeout(() => this.map.invalidateSize(), 300);
        },

        updateCoords(lat, lng) {
            this.destLat = lat;
            this.destLng = lng;
        },

        async searchLocation() {
            const q = this.searchQuery.trim();
            if (q.length < 3) {
                this.searchResults = [];
                this.showDropdown = false;
                return;
            }

            this.isSearching = true;
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&countrycodes=id&limit=5&q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept-Language': 'id-ID,id;q=0.9' }
                });
                const data = await res.json();
                this.searchResults = data || [];
                this.showDropdown = true;
            } catch (err) {
                console.error(err);
            } finally {
                this.isSearching = false;
            }
        },

        selectLocation(item) {
            this.showDropdown = false;
            const lat = parseFloat(item.lat);
            const lon = parseFloat(item.lon);
            this.updateCoords(lat, lon);
            this.marker.setLatLng([lat, lon]);
            this.map.setView([lat, lon], 15);
            this.parseAddressComponents(item.address, item.display_name);
        },

        async reverseGeocode(lat, lon) {
            this.mapStatus = 'Mengambil alamat dari titik peta...';
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&addressdetails=1&lat=${lat}&lon=${lon}`, {
                    headers: { 'Accept-Language': 'id-ID,id;q=0.9' }
                });
                const data = await res.json();
                if (data && data.address) {
                    this.parseAddressComponents(data.address, data.display_name);
                    this.mapStatus = 'Lokasi dan wilayah berhasil diperbarui!';
                    setTimeout(() => { this.mapStatus = ''; }, 4000);
                }
            } catch (err) {
                console.error(err);
                this.mapStatus = '';
            }
        },

        parseAddressComponents(address, displayName) {
            if (!this.penerimaAlamat || this.penerimaAlamat.trim() === '') {
                const parts = [
                    address.road || address.industrial || address.suburb,
                    address.city_district || address.city,
                ].filter(Boolean);
                this.penerimaAlamat = parts.length > 0 ? parts.join(', ') : (displayName ? displayName.split(',').slice(0, 3).join(', ') : '');
            }

            if (address.postcode) {
                this.destPostal = address.postcode;
            }
            if (address.village || address.neighbourhood) {
                this.destKel = address.village || address.neighbourhood;
            }

            // Normalisasi provinsi
            if (address.state) {
                const stateUpper = address.state.toUpperCase();
                const provOptions = @json($provincesList);
                const matched = provOptions.find(p => stateUpper.includes(p) || p.includes(stateUpper));
                if (matched) {
                    this.destProv = matched;
                    this.loadCities();
                }
            }

            const rawCity = address.city || address.town || address.county || address.municipality || '';
            if (rawCity) {
                setTimeout(() => {
                    const matchedCity = this.cityOptions.find(c => c.toUpperCase().includes(rawCity.toUpperCase()));
                    if (matchedCity) {
                        this.destCity = matchedCity;
                        this.loadKecamatan();
                    } else {
                        this.cityOptions.unshift(rawCity.toUpperCase());
                        this.destCity = rawCity.toUpperCase();
                    }
                }, 100);
            }

            const rawKec = address.city_district || address.suburb || '';
            if (rawKec) {
                setTimeout(() => {
                    if (!this.kecOptions.includes(rawKec)) {
                        this.kecOptions.unshift(rawKec);
                    }
                    this.destKec = rawKec;
                }, 200);
            }
        },

        onProvChange() {
            this.loadCities();
        },

        onCityChange() {
            this.loadKecamatan();
        },

        loadCities() {
            // Default sample cities jika wilayah API lokal tidak ada
            if (this.destProv === 'DKI JAKARTA') {
                this.cityOptions = ['KOTA JAKARTA PUSAT', 'KOTA JAKARTA UTARA', 'KOTA JAKARTA BARAT', 'KOTA JAKARTA SELATAN', 'KOTA JAKARTA TIMUR', 'KABUPATEN KEPULAUAN SERIBU'];
            } else if (this.destProv === 'JAWA BARAT') {
                this.cityOptions = ['KABUPATEN BEKASI', 'KOTA BEKASI', 'KABUPATEN BOGOR', 'KOTA BOGOR', 'KOTA BANDUNG', 'KABUPATEN KARAWANG'];
            } else if (this.destProv === 'KEPULAUAN RIAU') {
                this.cityOptions = ['KOTA BATAM', 'KOTA TANJUNGPINANG', 'KABUPATEN BINTAN', 'KABUPATEN KARIMUN'];
            } else if (this.destProv === 'JAWA TIMUR') {
                this.cityOptions = ['KOTA SURABAYA', 'KABUPATEN SIDOARJO', 'KABUPATEN GRESIK', 'KOTA MALANG'];
            } else {
                this.cityOptions = ['KOTA PUSAT', 'KABUPATEN WILAYAH'];
            }

            if (!this.cityOptions.includes(this.destCity)) {
                this.destCity = this.cityOptions[0] || '';
            }
            this.loadKecamatan();
        },

        loadKecamatan() {
            if (this.destCity === 'KOTA BATAM') {
                this.kecOptions = ['Batu Ampar', 'Sekupang', 'Nongsa', 'Batam Kota', 'Lubuk Baja', 'Batu Aji', 'Sagulung'];
            } else if (this.destCity === 'KABUPATEN BEKASI') {
                this.kecOptions = ['Cikarang Pusat', 'Cikarang Selatan', 'Cikarang Barat', 'Cikarang Utara', 'Tambun Selatan'];
            } else if (this.destCity === 'KOTA JAKARTA UTARA') {
                this.kecOptions = ['Tanjung Priok', 'Penjaringan', 'Pademangan', 'Koja', 'Kelapa Gading'];
            } else {
                this.kecOptions = ['Kecamatan 1', 'Kecamatan 2', 'Kecamatan 3'];
            }

            if (!this.kecOptions.includes(this.destKec)) {
                this.destKec = this.kecOptions[0] || '';
            }
        }
    };
}
</script>
@endpush
@endsection
