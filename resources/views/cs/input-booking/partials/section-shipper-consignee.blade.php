<!-- SECTION 1: DATA PIHAK PENGIRIM & PENERIMA + DOKUMEN REFERENSI B2B -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
    <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h3 class="text-base font-bold text-slate-900">1. Data Pihak Shipper & Consignee (B2B)</h3>
            <p class="text-xs text-slate-500">Nama perusahaan, PIC penanggung jawab, alamat, dan wilayah pengiriman asal & tujuan.</p>
        </div>
        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Validasi Pajak FTZ
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- SISI KIRI: PENGIRIM (BATAM FTZ) -->
        <div class="bg-slate-50/80 p-5 rounded-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                <h4 class="text-xs font-bold uppercase tracking-wider text-blue-700 flex items-center gap-1.5">
                    <i data-lucide="building-2" class="w-4 h-4"></i> Pengirim / Shipper (Batam FTZ)
                </h4>
                <span class="text-[10px] text-slate-400 font-semibold">Origin</span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Shipper *</label>
                <input type="text" name="pengirim_nama" required placeholder="Contoh: PT Schneider Electric Batam" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Pengirim</label>
                <input type="text" name="pengirim_pic" placeholder="Nama PIC / Bag. Logistik" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                <input type="text" name="pengirim_telepon" required placeholder="0778-xxxx-xxxx / 0812-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Pabrik / Gudang Batam *</label>
                <textarea name="pengirim_alamat" x-model="senderAlamat" rows="2" required placeholder="Jl. Pelabuhan Batu Ampar No. 12, Kawasan Industri..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
            </div>

            <!-- PINPOINT PETA & AUTOCOMPLETE PENGIRIM (ORIGIN A) -->
            <div class="space-y-2 pt-1 border-t border-slate-200/80">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span class="text-xs font-bold text-slate-700">Pinpoint Lokasi Pengirim (Peta)</span>
                        <span x-show="originLat && originLng" class="text-[10px] font-mono px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">
                            <span x-text="Number(originLat).toFixed(4) + ', ' + Number(originLng).toFixed(4)"></span>
                        </span>
                    </div>
                    <button type="button" @click="toggleMap('sender')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 transition-colors shadow-2xs">
                        <i data-lucide="map" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span x-text="showSenderMap ? 'Tutup Peta' : 'Pilih Titik di Peta'"></span>
                    </button>
                </div>

                <!-- Input Tersembunyi Koordinat Pengirim -->
                <input type="hidden" name="origin_lat" :value="originLat">
                <input type="hidden" name="origin_lng" :value="originLng">

                <!-- Container Peta & Pencarian Pengirim -->
                <div x-show="showSenderMap" class="space-y-2">
                    <!-- Autocomplete Search Bar Pengirim -->
                    <div class="relative" @click.outside="showSenderSearchDropdown = false">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                            </span>
                            <input type="text"
                                   x-model="senderSearchQuery"
                                   @input="onSearchInput('sender')"
                                   :disabled="isBatamLocal"
                                   :placeholder="isBatamLocal ? 'Terkunci: Pelabuhan Batu Ampar (Lokal Batam)' : 'Cari nama pabrik, pelabuhan, jalan, atau kawasan (contoh: Pelabuhan Batu Ampar)...'"
                                   :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                                   class="w-full pl-8.5 pr-8.5 py-2 text-xs border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600 placeholder:text-slate-400 font-medium">
                            <span x-show="isSearchingSender" class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-blue-600">
                                <svg class="animate-spin h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </span>
                        </div>

                        <!-- Dropdown Hasil Pencarian Pengirim -->
                        <div x-show="showSenderSearchDropdown && senderSearchResults.length > 0"
                             x-cloak
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-300 rounded-xl shadow-lg z-50 max-h-56 overflow-y-auto divide-y divide-slate-100">
                            <template x-for="(res, idx) in senderSearchResults" :key="idx">
                                <div @click="selectSearchResult('sender', res)"
                                     class="p-2.5 hover:bg-blue-50/70 cursor-pointer transition-colors text-left">
                                    <p class="text-xs font-bold text-slate-800" x-text="res.display_name.split(',')[0]"></p>
                                    <p class="text-[11px] text-slate-500 truncate" x-text="res.display_name"></p>
                                </div>
                            </template>
                        </div>
                        <div x-show="showSenderSearchDropdown && !isSearchingSender && senderSearchResults.length === 0 && senderSearchQuery.trim().length >= 3"
                             x-cloak
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-300 rounded-xl shadow-lg z-50 p-3 text-center text-xs text-slate-500">
                            Lokasi tidak ditemukan. Coba ketik nama jalan, kawasan, atau gedung.
                        </div>
                    </div>

                    <!-- Wadah Mini-Map Leaflet Pengirim -->
                    <div class="relative">
                        <div id="senderMap" class="w-full h-52 rounded-xl border border-slate-300 relative overflow-hidden bg-slate-100 shadow-2xs z-0"></div>

                        <!-- Floating Badge Pengirim -->
                        <div class="absolute bottom-2 left-2 z-[400] bg-white/95 backdrop-blur-xs px-2.5 py-1 rounded-lg border border-slate-200 text-[10px] text-slate-700 shadow-xs flex items-center gap-1.5 pointer-events-none">
                            <span class="w-2 h-2 rounded-full" :class="isBatamLocal ? 'bg-amber-500' : 'bg-blue-600 animate-pulse'"></span>
                            <span x-text="isBatamLocal ? 'Terkunci: Pelabuhan Batu Ampar (Lokal Batam)' : 'Klik peta atau geser pin A ke titik lokasi gudang/pabrik'"></span>
                        </div>
                    </div>

                    <!-- Alert Notifikasi Hasil Reverse Geocoding Pengirim -->
                    <div x-show="senderMapStatus" x-cloak class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium flex items-center gap-1.5">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span x-text="senderMapStatus"></span>
                    </div>
                </div>
            </div>

            <!-- Wilayah Bertingkat Shipper / Pengirim (Provinsi -> Kota -> Kecamatan) -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Pengirim *</label>
                    <select x-model="senderProvName" @change="onSenderProvChange()" :disabled="isBatamLocal" required
                            :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                            class="w-full px-2.5 py-2 text-xs border rounded-lg font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach($provincesList as $prov)
                            <option value="{{ $prov }}" {{ $prov === 'KEPULAUAN RIAU' ? 'selected' : '' }}>{{ $prov }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="pengirim_provinsi" :value="senderProvName">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                    <select x-ref="senderCitySelect" @change="onSenderRegChange($event.target.value)" :disabled="isBatamLocal" required
                            :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                            class="w-full px-2.5 py-2 text-xs border rounded-lg font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Kota/Kab --</option>
                    </select>
                    <input type="hidden" name="pengirim_kota" :value="senderRegName">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan *</label>
                    <select x-ref="senderDistSelect" @change="senderKecName = $event.target.value" :disabled="isBatamLocal"
                            :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                            class="w-full px-2.5 py-2 text-xs border rounded-lg font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Kecamatan --</option>
                    </select>
                    <input type="hidden" name="pengirim_kecamatan" :value="senderKecName">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                    <input type="text" name="pengirim_kelurahan" x-model="senderKelurahan" placeholder="Contoh: Mukakuning" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                    <input type="text" name="pengirim_kodepos" x-model="senderKodepos" placeholder="29433" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                </div>
            </div>
        </div>

        <!-- SISI KANAN: PENERIMA / KONSINYEE -->
        <div class="bg-slate-50/80 p-5 rounded-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                    <i data-lucide="map-pin" class="w-4 h-4"></i> Penerima / Consignee
                </h4>
                <span class="text-[10px] text-slate-400 font-semibold">Destination</span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Konsinyee *</label>
                <input type="text" name="penerima_nama" value="{{ $prefillOrder->penerima_nama ?? old('penerima_nama') }}" required placeholder="Contoh: PT Telekomunikasi Indonesia Tbk" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Penerima</label>
                <input type="text" name="penerima_pic" value="{{ $prefillOrder->penerima_pic ?? old('penerima_pic') }}" placeholder="Nama PIC / Penerima Gudang" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                <input type="text" name="penerima_telepon" value="{{ $prefillOrder->penerima_telepon ?? old('penerima_telepon') }}" required placeholder="021-xxxx-xxxx / 0813-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Pengiriman Tujuan *</label>
                <textarea name="penerima_alamat" x-model="receiverAlamat" rows="2" required placeholder="Jl. Gatot Subroto No. 52, Kawasan Pergudangan..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">{{ $prefillOrder->penerima_alamat ?? old('penerima_alamat') }}</textarea>
            </div>

            <!-- PINPOINT PETA & AUTOCOMPLETE PENERIMA (DESTINATION B) -->
            <div class="space-y-2 pt-1 border-t border-slate-200/80">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span class="text-xs font-bold text-slate-700">Pinpoint Lokasi Penerima (Peta)</span>
                        <span x-show="destLat && destLng" class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span x-text="Number(destLat).toFixed(4) + ', ' + Number(destLng).toFixed(4)"></span>
                        </span>
                    </div>
                    <button type="button" @click="toggleMap('receiver')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 transition-colors shadow-2xs">
                        <i data-lucide="map" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span x-text="showReceiverMap ? 'Tutup Peta' : 'Pilih Titik di Peta'"></span>
                    </button>
                </div>

                <!-- Input Tersembunyi Koordinat Penerima -->
                <input type="hidden" name="dest_lat" :value="destLat">
                <input type="hidden" name="dest_lng" :value="destLng">

                <!-- Container Peta & Pencarian Penerima -->
                <div x-show="showReceiverMap" class="space-y-2">
                    <!-- Autocomplete Search Bar Penerima -->
                    <div class="relative" @click.outside="showReceiverSearchDropdown = false">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                            </span>
                            <input type="text"
                                   x-model="receiverSearchQuery"
                                   @input="onSearchInput('receiver')"
                                   placeholder="Cari nama pabrik, pelabuhan, jalan, atau kawasan (contoh: Kawasan Industri Pulogadung)..."
                                   class="w-full pl-8.5 pr-8.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 placeholder:text-slate-400 font-medium">
                            <span x-show="isSearchingReceiver" class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-emerald-600">
                                <svg class="animate-spin h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </span>
                        </div>

                        <!-- Dropdown Hasil Pencarian Penerima -->
                        <div x-show="showReceiverSearchDropdown && receiverSearchResults.length > 0"
                             x-cloak
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-300 rounded-xl shadow-lg z-50 max-h-56 overflow-y-auto divide-y divide-slate-100">
                            <template x-for="(res, idx) in receiverSearchResults" :key="idx">
                                <div @click="selectSearchResult('receiver', res)"
                                     class="p-2.5 hover:bg-emerald-50/70 cursor-pointer transition-colors text-left">
                                    <p class="text-xs font-bold text-slate-800" x-text="res.display_name.split(',')[0]"></p>
                                    <p class="text-[11px] text-slate-500 truncate" x-text="res.display_name"></p>
                                </div>
                            </template>
                        </div>
                        <div x-show="showReceiverSearchDropdown && !isSearchingReceiver && receiverSearchResults.length === 0 && receiverSearchQuery.trim().length >= 3"
                             x-cloak
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-300 rounded-xl shadow-lg z-50 p-3 text-center text-xs text-slate-500">
                            Lokasi tidak ditemukan. Coba ketik nama jalan, kawasan, atau gedung tujuan.
                        </div>
                    </div>

                    <!-- Wadah Mini-Map Leaflet Penerima -->
                    <div class="relative">
                        <div id="receiverMap" class="w-full h-52 rounded-xl border border-slate-300 relative overflow-hidden bg-slate-100 shadow-2xs z-0"></div>

                        <!-- Floating Badge Penerima -->
                        <div class="absolute bottom-2 left-2 z-[400] bg-white/95 backdrop-blur-xs px-2.5 py-1 rounded-lg border border-slate-200 text-[10px] text-slate-700 shadow-xs flex items-center gap-1.5 pointer-events-none">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            <span>Klik peta atau geser pin B ke lokasi pabrik/gudang tujuan</span>
                        </div>
                    </div>

                    <!-- Alert Notifikasi Hasil Reverse Geocoding Penerima -->
                    <div x-show="receiverMapStatus" x-cloak class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium flex items-center gap-1.5">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span x-text="receiverMapStatus"></span>
                    </div>
                </div>
            </div>

            <!-- Wilayah Bertingkat Penerima (Provinsi -> Kota -> Kecamatan) -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Tujuan *</label>
                    <select x-model="receiverProvName" @change="onReceiverProvChange()" required class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach($provincesList as $prov)
                            <option value="{{ $prov }}" {{ $prov === 'DKI JAKARTA' ? 'selected' : '' }}>{{ $prov }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="penerima_provinsi" :value="receiverProvName">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                    <select x-ref="receiverCitySelect" @change="onReceiverRegChange($event.target.value)" required class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Kota/Kab --</option>
                    </select>
                    <input type="hidden" name="penerima_kota" :value="receiverRegName">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan *</label>
                    <select x-ref="receiverDistSelect" @change="receiverKecName = $event.target.value" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Kecamatan --</option>
                    </select>
                    <input type="hidden" name="penerima_kecamatan" :value="receiverKecName">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                    <input type="text" name="penerima_kelurahan" x-model="receiverKelurahan" placeholder="Contoh: Sunter Agung" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                    <input type="text" name="penerima_kodepos" x-model="receiverKodepos" placeholder="14350" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                </div>
            </div>
        </div>
    </div>

    <!-- OPSI PENAGIHAN COMMERCIAL INVOICE (BILL TO) & VENDOR -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-blue-200/60 pb-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="receipt" class="w-4 h-4 text-blue-600"></i>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-blue-900">
                        Opsi Penagihan Dokumen Invoice (Bill To) *
                    </h4>
                </div>
                <span class="text-[10px] font-semibold text-blue-700 bg-white px-2 py-0.5 rounded border border-blue-200">
                    Komersial & Penagihan
                </span>
            </div>

            <p class="text-xs text-slate-600">
                Pilih pihak yang akan menjadi tujuan tagihan resmi (<em>Bill To</em>) pada lembar <strong>Commercial Invoice</strong>:
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <!-- 1. Pengirim -->
                <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-all bg-white"
                       :class="invoiceBillTo === 'pengirim' ? 'border-blue-600 ring-2 ring-blue-500/20 bg-blue-50/40 text-blue-900' : 'border-slate-300 text-slate-700 hover:bg-slate-50'">
                    <input type="radio" name="invoice_bill_to" value="pengirim" x-model="invoiceBillTo" @change="if(invoiceBillTo !== 'vendor') isVendor = false" class="w-4 h-4 text-blue-600 mt-0.5">
                    <div>
                        <span class="block text-xs font-bold">1. Pengirim (Shipper)</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Ditagihkan ke perusahaan pengirim kargo asal.</span>
                    </div>
                </label>

                <!-- 2. Penerima -->
                <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-all bg-white"
                       :class="invoiceBillTo === 'penerima' ? 'border-blue-600 ring-2 ring-blue-500/20 bg-blue-50/40 text-blue-900' : 'border-slate-300 text-slate-700 hover:bg-slate-50'">
                    <input type="radio" name="invoice_bill_to" value="penerima" x-model="invoiceBillTo" @change="if(invoiceBillTo !== 'vendor') isVendor = false" class="w-4 h-4 text-blue-600 mt-0.5">
                    <div>
                        <span class="block text-xs font-bold">2. Penerima (Consignee)</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Ditagihkan ke perusahaan penerima / pembeli tujuan.</span>
                    </div>
                </label>

                <!-- 3. Vendor (Third Party) -->
                <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-all bg-white"
                       :class="invoiceBillTo === 'vendor' ? 'border-blue-600 ring-2 ring-blue-500/20 bg-blue-50/40 text-blue-900' : 'border-slate-300 text-slate-700 hover:bg-slate-50'">
                    <input type="radio" name="invoice_bill_to" value="vendor" x-model="invoiceBillTo" @change="isVendor = true" class="w-4 h-4 text-blue-600 mt-0.5">
                    <div>
                        <span class="block text-xs font-bold">3. Vendor / Pihak Ketiga</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Ditagihkan ke agen logistik / vendor perantara.</span>
                    </div>
                </label>
            </div>
        </div>

        {{-- Kotak Form Data Vendor (Jika Bill To = vendor) --}}
        <div x-show="invoiceBillTo === 'vendor'" x-cloak class="bg-slate-50 border border-slate-300 rounded-xl p-5 space-y-4">
            <input type="hidden" name="is_vendor" :value="invoiceBillTo === 'vendor' ? '1' : '0'">
            <div class="border-b border-slate-200 pb-2 flex items-center justify-between">
                <h5 class="text-xs font-bold uppercase tracking-wider text-blue-800 flex items-center gap-1.5">
                    <i data-lucide="building" class="w-4 h-4"></i> Data Vendor / Pihak Ketiga (Bill To Invoice)
                </h5>
                <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                    Wajib Diisi Khusus Penagihan Vendor
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan Vendor *</label>
                    <input type="text" name="vendor_nama" :required="isVendor" placeholder="Contoh: PT Batam Forwarding Jaya / PT Citra Logistik" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">NPWP Vendor (Faktur Pajak)</label>
                    <input type="text" name="vendor_npwp" placeholder="00.000.000.0-000.000" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Vendor</label>
                    <input type="text" name="vendor_pic" placeholder="Nama PIC Vendor / Penagihan" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / WA Vendor *</label>
                    <input type="text" name="vendor_telepon" :required="isVendor" placeholder="0811-xxxx-xxxx / 0778-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Vendor *</label>
                    <textarea name="vendor_alamat" :required="isVendor" rows="2" placeholder="Alamat kantor / penagihan resmi vendor..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900"></textarea>
                </div>
            </div>

            <!-- Wilayah Bertingkat Vendor (Provinsi -> Kota -> Kecamatan -> Kelurahan -> Kodepos) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Vendor</label>
                    <select x-model="vendorProvName" @change="onVendorProvChange()" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach($provincesList as $prov)
                            <option value="{{ $prov }}" {{ $prov === 'KEPULAUAN RIAU' ? 'selected' : '' }}>{{ $prov }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="vendor_provinsi" :value="vendorProvName">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten Vendor</label>
                    <select x-ref="vendorCitySelect" @change="onVendorRegChange($event.target.value)" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Kota/Kab --</option>
                    </select>
                    <input type="hidden" name="vendor_kota" :value="vendorRegName">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan Vendor</label>
                    <select x-ref="vendorDistSelect" @change="vendorKecName = $event.target.value" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">-- Pilih Kecamatan --</option>
                    </select>
                    <input type="hidden" name="vendor_kecamatan" :value="vendorKecName">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                    <input type="text" name="vendor_kelurahan" placeholder="Contoh: Baloi Indah" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                    <input type="text" name="vendor_kodepos" placeholder="29432" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                </div>
            </div>

            <p class="text-[11px] text-slate-500 italic bg-white p-2.5 rounded-lg border border-slate-200">
                <span class="font-bold text-slate-700">Catatan:</span> Pada Resi / Surat Jalan fisik tetap tercantum Pengirim & Penerima asli, sedangkan pada Commercial Invoice penagihan (<em>Bill To</em>) akan ditujukan khusus ke Vendor ini.
            </p>
        </div>
    </div>

    <!-- DOKUMEN REFERENSI PELANGGAN B2B -->
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Penawaran DTS</label>
            <input type="text" name="nomor_penawaran" value="{{ $prefillOrder->nomor_penawaran ?? old('nomor_penawaran') }}" placeholder="Contoh: SPH-DTS/2026/XI/089" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
            <span class="text-[10px] text-slate-400">Nomor kesepakatan penawaran harga.</span>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor PO Pelanggan (Purchase Order)</label>
            <input type="text" name="no_po_pelanggan" value="{{ $prefillOrder->nomor_po ?? old('no_po_pelanggan') }}" placeholder="Contoh: P00005-BTM / PO-TLK-2026" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
            <span class="text-[10px] text-slate-400">Nomor PO acuan dari pihak pelanggan.</span>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Status Ketersediaan Invoice / Faktur Klien *</label>
            <select name="status_invoice_pelanggan" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                <option value="Ada">Ada (Invoice Klien Tersedia / Terlampir)</option>
                <option value="Tidak Ada" selected>Tidak Ada (Tanpa Invoice Pelanggan)</option>
            </select>
            <span class="text-[10px] text-slate-400">Informasi kelengkapan berkas faktur klien.</span>
        </div>
    </div>
</div>
