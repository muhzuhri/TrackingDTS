<!-- SECTION 1: DATA PIHAK PENGIRIM & PENERIMA + DOKUMEN REFERENSI B2B -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
    <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h3 class="text-base font-bold text-slate-900">1. Data Pihak Shipper & Consignee (B2B)</h3>
            <p class="text-xs text-slate-500">Nama perusahaan, PIC penanggung jawab, alamat, dan wilayah pengiriman asal & tujuan.</p>
        </div>
        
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
                <input type="text" name="pengirim_pic" placeholder="Nama PIC " class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                <input type="text" name="pengirim_telepon" required placeholder="0812-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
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

            <!-- Wilayah Pengirim (Provinsi -> Kota -> Kecamatan berdasarkan Maps) -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Pengirim *</label>
                    <input type="text" name="pengirim_provinsi" x-model="senderProvName" list="indonesiaProvinces" :readonly="isBatamLocal" required
                           placeholder="Contoh: KEPULAUAN RIAU"
                           :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                           class="w-full px-2.5 py-2 text-xs border rounded-lg font-semibold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                    <input type="text" name="pengirim_kota" x-model="senderRegName" :readonly="isBatamLocal" required
                           placeholder="Contoh: KOTA BATAM"
                           :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                           class="w-full px-2.5 py-2 text-xs border rounded-lg font-semibold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan *</label>
                    <input type="text" name="pengirim_kecamatan" x-model="senderKecName" :readonly="isBatamLocal" required
                           placeholder="Contoh: Batu Ampar"
                           :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                           class="w-full px-2.5 py-2 text-xs border rounded-lg font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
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
                <input type="text" name="penerima_pic" value="{{ $prefillOrder->penerima_pic ?? old('penerima_pic') }}" placeholder="Nama PIC" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                <input type="text" name="penerima_telepon" value="{{ $prefillOrder->penerima_telepon ?? old('penerima_telepon') }}" required placeholder="0813-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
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

            <!-- Wilayah Penerima (Provinsi -> Kota -> Kecamatan berdasarkan Maps) -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Tujuan *</label>
                    <input type="text" name="penerima_provinsi" x-model="receiverProvName" list="indonesiaProvinces" required
                           placeholder="Contoh: DKI JAKARTA"
                           class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                    <input type="text" name="penerima_kota" x-model="receiverRegName" required
                           placeholder="Contoh: KOTA JAKARTA UTARA"
                           class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan *</label>
                    <input type="text" name="penerima_kecamatan" x-model="receiverKecName" required
                           placeholder="Contoh: Tanjung Priok"
                           class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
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

            <div class="p-3.5 bg-white rounded-xl border border-blue-200 flex items-start gap-3 shadow-2xs">
                <input type="checkbox" id="check_is_vendor" x-model="isVendor"
                       @change="if(!isVendor && invoiceBillTo === 'vendor') { invoiceBillTo = 'pengirim'; }"
                       class="w-4 h-4 text-blue-600 rounded border-slate-300 mt-0.5 cursor-pointer focus:ring-blue-500">
                <div class="flex-1">
                    <label for="check_is_vendor" class="block text-xs font-bold text-slate-800 cursor-pointer select-none">
                        Checklist Keterlibatan Vendor / Pihak Ketiga (Opsional)
                    </label>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Centang kotak ini untuk mengaktifkan formulir data profil vendor beserta titik pinpoint peta vendor di bawah. Anda tetap bebas memilih apakah tagihan invoice ditujukan ke Pengirim, Penerima, atau Vendor.
                    </p>
                </div>
                <span x-show="isVendor" class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300 shrink-0">
                    Data Vendor Aktif
                </span>
            </div>

            <p class="text-xs text-slate-600">
                Pilih pihak yang akan menjadi tujuan tagihan resmi (<em>Bill To</em>) pada lembar <strong>Commercial Invoice</strong>:
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <!-- 1. Pengirim -->
                <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-all bg-white"
                       :class="invoiceBillTo === 'pengirim' ? 'border-blue-600 ring-2 ring-blue-500/20 bg-blue-50/40 text-blue-900' : 'border-slate-300 text-slate-700 hover:bg-slate-50'">
                    <input type="radio" name="invoice_bill_to" value="pengirim" x-model="invoiceBillTo" class="w-4 h-4 text-blue-600 mt-0.5">
                    <div>
                        <span class="block text-xs font-bold">1. Pengirim (Shipper)</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Ditagihkan ke perusahaan pengirim kargo asal.</span>
                    </div>
                </label>

                <!-- 2. Penerima -->
                <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-all bg-white"
                       :class="invoiceBillTo === 'penerima' ? 'border-blue-600 ring-2 ring-blue-500/20 bg-blue-50/40 text-blue-900' : 'border-slate-300 text-slate-700 hover:bg-slate-50'">
                    <input type="radio" name="invoice_bill_to" value="penerima" x-model="invoiceBillTo" class="w-4 h-4 text-blue-600 mt-0.5">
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

        {{-- Kotak Form Data Vendor (Muncul saat isVendor dicentang atau Bill To = vendor) --}}
        <div x-show="isVendor || invoiceBillTo === 'vendor'" x-cloak class="bg-slate-50 border border-slate-300 rounded-xl p-5 space-y-4">
            <input type="hidden" name="is_vendor" :value="(isVendor || invoiceBillTo === 'vendor') ? '1' : '0'">
            <div class="border-b border-slate-200 pb-2 flex items-center justify-between">
                <h5 class="text-xs font-bold uppercase tracking-wider text-blue-800 flex items-center gap-1.5">
                    <i data-lucide="building" class="w-4 h-4"></i> Data Vendor / Pihak Ketiga
                </h5>
                <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                    Form Profil Vendor &amp; Peta
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan Vendor *</label>
                    <input type="text" name="vendor_nama" :required="isVendor || invoiceBillTo === 'vendor'" placeholder="Contoh: PT Batam Forwarding Jaya / PT Citra Logistik" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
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
                    <input type="text" name="vendor_telepon" :required="isVendor || invoiceBillTo === 'vendor'" placeholder="0811-xxxx-xxxx / 0778-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Kantor Vendor *</label>
                    <textarea name="vendor_alamat" x-model="vendorAlamat" :required="isVendor || invoiceBillTo === 'vendor'" rows="2" placeholder="Alamat kantor / gudang resmi vendor..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                </div>
            </div>

            <!-- PINPOINT PETA & AUTOCOMPLETE VENDOR (PINPOINT V) -->
            <div class="space-y-2 pt-2 border-t border-slate-200/80">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-amber-600"></i>
                        <span class="text-xs font-bold text-slate-700">Pinpoint Lokasi Kantor Vendor (Peta)</span>
                        <span x-show="vendorLat && vendorLng" class="text-[10px] font-mono px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">
                            <span x-text="Number(vendorLat).toFixed(4) + ', ' + Number(vendorLng).toFixed(4)"></span>
                        </span>
                    </div>
                    <button type="button" @click="toggleMap('vendor')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 transition-colors shadow-2xs">
                        <i data-lucide="map" class="w-3.5 h-3.5 text-amber-600"></i>
                        <span x-text="showVendorMap ? 'Tutup Peta' : 'Pilih Titik di Peta'"></span>
                    </button>
                </div>

                <!-- Input Tersembunyi Koordinat Vendor -->
                <input type="hidden" name="vendor_lat" :value="vendorLat">
                <input type="hidden" name="vendor_lng" :value="vendorLng">

                <!-- Container Peta & Pencarian Vendor -->
                <div x-show="showVendorMap" class="space-y-2">
                    <!-- Autocomplete Search Bar Vendor -->
                    <div class="relative" @click.outside="showVendorSearchDropdown = false">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                            </span>
                            <input type="text"
                                   x-model="vendorSearchQuery"
                                   @input="onSearchInput('vendor')"
                                   placeholder="Cari nama kantor, gedung, atau jalan vendor (contoh: Kompleks Pertokoan Nagoya Batam)..."
                                   class="w-full pl-8.5 pr-8.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-600 placeholder:text-slate-400 font-medium">
                            <span x-show="isSearchingVendor" class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-amber-600">
                                <svg class="animate-spin h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </span>
                        </div>

                        <!-- Dropdown Hasil Pencarian Vendor -->
                        <div x-show="showVendorSearchDropdown && vendorSearchResults.length > 0"
                             x-cloak
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-300 rounded-xl shadow-lg z-50 max-h-56 overflow-y-auto divide-y divide-slate-100">
                            <template x-for="(res, idx) in vendorSearchResults" :key="idx">
                                <div @click="selectSearchResult('vendor', res)"
                                     class="p-2.5 hover:bg-amber-50/70 cursor-pointer transition-colors text-left">
                                    <p class="text-xs font-bold text-slate-800" x-text="res.display_name.split(',')[0]"></p>
                                    <p class="text-[11px] text-slate-500 truncate" x-text="res.display_name"></p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Wadah Mini-Map Leaflet Vendor -->
                    <div class="relative">
                        <div id="vendorMap" class="w-full h-52 rounded-xl border border-slate-300 relative overflow-hidden bg-slate-100 shadow-2xs z-0"></div>

                        <!-- Floating Badge Vendor -->
                        <div class="absolute bottom-2 left-2 z-[400] bg-white/95 backdrop-blur-xs px-2.5 py-1 rounded-lg border border-slate-200 text-[10px] text-slate-700 shadow-xs flex items-center gap-1.5 pointer-events-none">
                            <span class="w-2 h-2 rounded-full bg-amber-600 animate-pulse"></span>
                            <span>Klik peta atau geser pin V ke lokasi kantor vendor</span>
                        </div>
                    </div>

                    <!-- Alert Notifikasi Hasil Reverse Geocoding Vendor -->
                    <div x-show="vendorMapStatus" x-cloak class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium flex items-center gap-1.5">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span x-text="vendorMapStatus"></span>
                    </div>
                </div>
            </div>

            <!-- Wilayah Vendor (Provinsi -> Kota -> Kecamatan berdasarkan Maps) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Vendor</label>
                    <input type="text" name="vendor_provinsi" x-model="vendorProvName" list="indonesiaProvinces"
                           placeholder="Contoh: KEPULAUAN RIAU"
                           class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten Vendor</label>
                    <input type="text" name="vendor_kota" x-model="vendorRegName"
                           placeholder="Contoh: KOTA BATAM"
                           class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan Vendor</label>
                    <input type="text" name="vendor_kecamatan" x-model="vendorKecName"
                           placeholder="Contoh: Batu Ampar"
                           class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                    <input type="text" name="vendor_kelurahan" x-model="vendorKelurahan" placeholder="Contoh: Baloi Indah" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                    <input type="text" name="vendor_kodepos" x-model="vendorKodepos" placeholder="29432" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                </div>
            </div>

            <p class="text-[11px] text-slate-500 italic bg-white p-2.5 rounded-lg border border-slate-200">
                <span class="font-bold text-slate-700">Catatan:</span> Data Vendor ini digunakan sebagai referensi penagihan atau pihak perantara logistik.
            </p>
        </div>
    </div>

    <!-- DOKUMEN ACUAN KESEPAKATAN & PO B2B -->
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
        <div class="flex items-center justify-between border-b border-slate-200 pb-2">
            <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="file-text" class="w-4 h-4 text-blue-600"></i>
                <span>Dokumen Acuan Kesepakatan &amp; PO B2B</span>
            </h3>
            <span class="text-[11px] text-slate-400">Lampiran Berkas Penawaran &amp; PO</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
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

    {{-- Datalist Provinsi Indonesia untuk autocomplete bebas tanpa mengunci pilihan --}}
    <datalist id="indonesiaProvinces">
        @foreach(config('wilayah.provinces', []) as $prov)
            <option value="{{ $prov }}"></option>
        @endforeach
    </datalist>
</div>
