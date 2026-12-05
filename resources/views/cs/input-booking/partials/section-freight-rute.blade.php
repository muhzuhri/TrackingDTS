<!-- SECTION 2: LAYANAN FREIGHT, RUTE & SPESIFIKASI KONTAINER -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
    <div class="border-b border-slate-100 pb-3">
        <h3 class="text-base font-bold text-slate-900">2. Layanan Freight, Rute & Spesifikasi Kontainer</h3>
        <p class="text-xs text-slate-500">Pilih moda layanan — form akan menyesuaikan field Kapal, Kontainer, dan lainnya secara otomatis.</p>
    </div>

    <!-- SECTION KHUSUS: PENGIRIMAN LOKAL BATAM (Hanya untuk Moda Laut FCL) -->
    <div x-show="isFcl" x-cloak class="space-y-4">
        <!-- Toggle Pengiriman Khusus Wilayah Batam (Origin Batu Ampar) -->
        <div class="p-4 rounded-xl border transition-colors flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
             :class="isBatamLocal ? 'bg-blue-50/70 border-blue-200' : 'bg-slate-50 border-slate-200'">
            <div class="flex items-start sm:items-center gap-3">
                <input type="checkbox"
                       id="is_batam_local"
                       name="is_batam_local"
                       value="1"
                       x-model="isBatamLocal"
                       @change="onBatamLocalToggle()"
                       class="w-4 h-4 mt-0.5 sm:mt-0 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
                <div>
                    <label for="is_batam_local" class="text-xs font-bold text-slate-800 cursor-pointer select-none flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-4 h-4 text-blue-600 shrink-0"></i>
                        <span>Pengiriman Khusus Wilayah Batam (Berangkat dari Batu Ampar)</span>
                    </label>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Mengunci titik keberangkatan ke Pelabuhan Batu Ampar (Batam) &amp; mengaktifkan tarif zona otomatis untuk moda Laut FCL.
                    </p>
                </div>
            </div>
            <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg border shrink-0 self-start sm:self-center"
                  :class="isBatamLocal ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-white text-slate-500 border-slate-200'"
                  x-text="isBatamLocal ? 'Lokal Batam Aktif' : 'Reguler / Antar-Pulau'">
            </span>
        </div>

        <!-- Dropdown Zona Tujuan Batam (Hanya muncul saat isBatamLocal == true DAN Moda == Laut FCL) -->
        <div x-show="isBatamLocal" x-cloak
             class="p-4 rounded-xl bg-slate-50 border border-blue-200 space-y-2">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                <label for="zona_batam" class="block text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i data-lucide="navigation" class="w-4 h-4 text-blue-600"></i>
                    <span>Zona Tujuan Batam (Tarif Round Trip FCL) *</span>
                </label>
                <span class="text-[11px] font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded tabular-nums"
                      x-show="zonaBatam && batamZoneUnitRate > 0"
                      x-text="'Tarif Zona: Rp ' + batamZoneUnitRate.toLocaleString('id-ID') + ' / Kontainer'">
                </span>
            </div>
            <select id="zona_batam"
                    name="zona_batam"
                    x-model="zonaBatam"
                    :disabled="!(isBatamLocal && isFcl)"
                    :required="isBatamLocal && isFcl"
                    @change="recalculateBatamFclTariff()"
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                <option value="">-- Pilih Zona Tujuan Batam (Tarif Round Trip FCL) --</option>
                @foreach(\App\Models\Shipment::BATAM_FCL_ZONES as $zoneKey => $zoneMeta)
                    <option value="{{ $zoneKey }}">
                        {{ $zoneMeta['label'] }} — 20FT: Rp {{ number_format($zoneMeta['rate_20'], 0, ',', '.') }} | 40FT/HC: Rp {{ number_format($zoneMeta['rate_40'], 0, ',', '.') }}
                    </option>
                @endforeach
            </select>
            <p class="text-[11px] text-slate-500">
                Otomatis mengisi Port of Discharge &amp; Tarif Dasar / DPP sesuai rumus Tarif Zona &times; Jumlah Kontainer.
            </p>
        </div>
    </div>

    {{-- Baris 1: Moda Layanan, Port of Loading/Discharge, Hub Asal & Hub Tujuan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Moda Layanan *</label>
            <select name="moda_layanan" x-model="modaLayanan" @change="onModaChange()" required
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                <option value="Darat (Land Freight) - Min. 100 Kg">Darat (Land Freight) - Min. 100 Kg</option>
                <option value="Laut LCL (Sea Freight) - Min. 2 CBM">Laut LCL (Sea Freight) - Min. 2 CBM</option>
                <option value="Laut FCL (Full Container)">Laut FCL (Full Container)</option>
                <option value="Udara (Air Freight) - Min. 10 Kg">Udara (Air Freight) - Min. 10 Kg</option>
                <option value="Darat + Laut (Kombinasi)">Darat + Laut (Kombinasi)</option>
            </select>
            <p class="text-[10px] mt-1 font-semibold"
               :class="modaLayanan.includes('FCL') ? 'text-blue-600' : (modaLayanan.includes('Udara') && !modaLayanan.includes('Laut') ? 'text-purple-600' : 'text-slate-400')"
               x-text="modaLayanan.includes('FCL') ? '📦 Kontainer penuh — spesifikasi kontainer wajib diisi.' : (modaLayanan.includes('Udara') && !modaLayanan.includes('Laut') ? '✈️ Muatan udara — armada pesawat kargo.' : '')">
            </p>
        </div>

        <div x-data="{ paymentMethod: '{{ old('sistem_pembayaran', 'Cash / Tunai') }}', dpPercentage: '{{ old('dp_percentage', '30') }}' }">
            <label class="block text-xs font-bold text-slate-700 mb-1">Sistem Pembayaran *</label>
            <div :class="paymentMethod === 'Down Payment' ? 'grid grid-cols-2 gap-2' : ''">
                <select name="sistem_pembayaran" x-model="paymentMethod" required
                        class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <option value="Cash / Tunai" {{ old('sistem_pembayaran') === 'Cash / Tunai' ? 'selected' : '' }}>Cash / Tunai</option>
                    <option value="Down Payment" {{ old('sistem_pembayaran') === 'Down Payment' ? 'selected' : '' }}>Down Payment</option>
                    <option value="Payment Term" {{ old('sistem_pembayaran') === 'Payment Term' ? 'selected' : '' }}>Payment Term</option>
                </select>

                <select x-show="paymentMethod === 'Down Payment'" x-cloak
                        name="dp_percentage" x-model="dpPercentage"
                        :required="paymentMethod === 'Down Payment'"
                        :disabled="paymentMethod !== 'Down Payment'"
                        class="w-full px-3 py-2 text-xs bg-amber-50 border border-amber-300 rounded-lg text-amber-900 font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <option value="30">DP 30%</option>
                    <option value="50">DP 50%</option>
                </select>
            </div>
            <span class="text-[10px] text-slate-400" x-text="paymentMethod === 'Down Payment' ? 'Pilih persentase DP (30% atau 50% dari total tagihan).' : 'Pilih metode / termin pembayaran layanan freight.'"></span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Port of Loading (Pelabuhan Asal) *</label>
            <input type="text" name="port_of_loading" x-model="portOfLoading" :readonly="isBatamLocal" required placeholder="Contoh: Pelabuhan Batu Ampar"
                   :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                   class="w-full px-3 py-2 text-xs border rounded-lg font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400" x-text="isBatamLocal ? 'Terkunci otomatis: Pelabuhan Batu Ampar (Lokal Batam).' : 'Titik muat kargo pelabuhan asal Batam.'"></span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Port of Discharge (Pelabuhan Tujuan) *</label>
            <input type="text" name="port_of_discharge" x-model="portOfDischarge" :readonly="isBatamFclAutoPriced" required placeholder="Contoh: Pelabuhan Tanjung Priok"
                   :class="isBatamFclAutoPriced ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                   class="w-full px-3 py-2 text-xs border rounded-lg font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400" x-text="isBatamFclAutoPriced ? 'Terisi otomatis dari pilihan Zona Tujuan Batam.' : 'Titik bongkar muatan pelabuhan tujuan.'"></span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Asal *</label>
            <input type="text" name="kota_asal" x-model="kotaAsal" required placeholder="Contoh: BATAM"
                   class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400">Otomatis sinkron dengan kota pengirim, dapat diedit manual.</span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Tujuan *</label>
            <input type="text" name="kota_tujuan" x-model="kotaTujuan" required placeholder="Contoh: JAKARTA"
                   class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400">Otomatis sinkron dengan kota penerima, dapat diedit manual.</span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Vessel & Voyage / No. Pelayaran</label>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="nama_kapal" placeholder="Nama Kapal/Vessel" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                <input type="text" name="no_voyage" placeholder="No. Voyage (V.12)" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>
            <span class="text-[10px] text-slate-400">Vessel & nomor voyage pelayaran kargo.</span>
        </div>
    </div>

    {{-- Baris Jadwal: Tgl Berangkat (ETD), Tgl Tiba (ETA), & Tgl Tenggat Pembayaran (Due Date) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Berangkat (ETD)</label>
            <input type="date" name="etd" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400">Jadwal keberangkatan kargo (khusus internal/tracking).</span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Tiba (ETA)</label>
            <input type="date" name="eta" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400">Estimasi tiba di tujuan (khusus internal/tracking).</span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Tenggat Pembayaran (Due Date)</label>
            <input type="date" name="tanggal_jatuh_tempo" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400">Jatuh tempo pembayaran invoice (tercantum di invoice).</span>
        </div>
    </div>

    {{-- Baris 2: Conditional Field Armada (Kapal Laut / Maskapai Udara) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        {{-- Field Kapal: Muncul OTOMATIS jika moda mengandung kata "Laut" --}}
        <div x-show="showKapal" x-cloak class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200 space-y-1">
            <label class="block text-xs font-bold text-blue-900 flex items-center gap-1.5">
                <i data-lucide="ship" class="w-4 h-4 text-blue-600"></i>
                <span>Nama Kapal / Vessel Name</span>
            </label>
            <input type="text" name="nama_kapal" placeholder="Contoh: MV. MERATUS JAYAPURA / KM. KELUD"
                   class="w-full px-3 py-2 text-xs bg-white border border-blue-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-blue-600">Wajib tercantum untuk manifes kapal laut FTZ Batam.</span>
        </div>

        {{-- Field Maskapai: Muncul jika moda mengandung "Udara" murni --}}
        <div x-show="showMaskapai" x-cloak class="p-3.5 rounded-xl bg-purple-50/60 border border-purple-200 space-y-1">
            <label class="block text-xs font-bold text-purple-900 flex items-center gap-1.5">
                <i data-lucide="plane" class="w-4 h-4 text-purple-600"></i>
                <span>Nama Maskapai / Armada Udara</span>
            </label>
            <input type="text" name="nama_kapal" placeholder="Contoh: Garuda Indonesia Cargo / Lion Air Cargo"
                   class="w-full px-3 py-2 text-xs bg-white border border-purple-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-purple-600">
            <span class="text-[10px] text-purple-600">Armada kargo udara bandara Hang Nadim (BTH).</span>
        </div>
    </div>

    {{-- Checkbox Toggle Kontainer (Otomatis checked jika Laut FCL, manual untuk moda lain) --}}
    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <input type="checkbox" id="with_container" x-model="withContainer" @change="onContainerToggle()"
                   class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
            <label for="with_container" class="text-xs font-bold text-slate-800 cursor-pointer select-none">
                Sertakan Spesifikasi & Nomor Kontainer untuk Pengiriman Ini
            </label>
        </div>
        <span class="text-[11px] font-semibold px-2 py-0.5 rounded"
              :class="withContainer ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-500'"
              x-text="withContainer ? 'FCL / Kontainer Aktif' : 'Non-Kontainer'">
        </span>
    </div>

    {{-- PANEL SPESIFIKASI & NOMOR KONTAINER --}}
    <div x-show="withContainer" x-cloak class="mt-4 p-5 rounded-xl bg-slate-50 border border-slate-200 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 pb-2.5 gap-2">
            <div class="flex items-center gap-2">
                <i data-lucide="box" class="w-4 h-4 text-blue-600"></i>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Spesifikasi & Nomor Kontainer</h4>
            </div>
            <span class="text-[10px] text-slate-400 font-medium">*Dapat menginput beberapa nomor kontainer sekaligus sesuai jumlah unit</span>
        </div>

        {{-- Baris 1: Ukuran & Jumlah Kontainer --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ukuran Kontainer *</label>
                <select name="ukuran_kontainer" x-model="ukuranKontainer" @change="recalculateBatamFclTariff()" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <option value="Container 20 Feet">Container 20 Feet</option>
                    <option value="Container 40 Feet">Container 40 Feet</option>
                    <option value="Container 40 Feet HC">Container 40 Feet HC</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Kontainer (Unit) *</label>
                <div class="flex items-center gap-2">
                    <input type="number" name="jumlah_kontainer" x-model.number="jumlahKontainer" @input="syncContainerCount()" min="1" max="50" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <button type="button" @click="addContainerSlot()" class="px-3 py-2 text-xs font-bold text-blue-700 bg-blue-50 border border-blue-200 hover:bg-blue-100 rounded-lg whitespace-nowrap transition-colors flex items-center gap-1">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i> Tambah
                    </button>
                </div>
            </div>
        </div>

        {{-- Baris 2: Daftar Nomor Kontainer Dinamis --}}
        <div class="space-y-2">
            <label class="block text-xs font-bold text-slate-700">Daftar Nomor Kontainer *</label>
            
            <div class="space-y-2">
                <template x-for="(slot, sIdx) in containerList" :key="sIdx">
                    <div class="flex items-center gap-2">
                        <span class="w-24 text-[11px] font-bold text-slate-600 shrink-0" x-text="'Kontainer #' + (sIdx + 1) + ':'"></span>
                        <input type="text" x-model="containerList[sIdx]" @input="syncContainerString()" placeholder="Contoh: SPIL8821904 / TEMU2849102" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <button type="button" @click="removeContainerSlot(sIdx)" x-show="containerList.length > 1" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus Slot Kontainer">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </template>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-1">
                <p class="text-[10px] text-blue-600 font-medium">
                    💡 Tips: Bisa tempel (paste) beberapa nomor sekaligus dipisahkan koma atau spasi pada kotak cepat di bawah.
                </p>
                <button type="button" @click="addContainerSlot()" class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1 self-start sm:self-auto">
                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Tambah Nomor Kontainer
                </button>
            </div>

            {{-- Tempel Cepat Nomor Kontainer --}}
            <div class="pt-2">
                <input type="text" x-model="bulkPasteInput" @keydown.enter.prevent="applyBulkPaste()" placeholder="Tempel banyak nomor kontainer di sini lalu tekan Enter (contoh: SPIL8821904, SPIL8821905)" class="w-full px-3 py-1.5 text-xs bg-slate-100/80 border border-slate-300 rounded-lg text-slate-700 font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            {{-- Hidden input no_kontainer yang dikirim ke backend --}}
            <input type="hidden" name="no_kontainer" :value="containerString">
        </div>

        {{-- Preview badge ringkasan --}}
        <div class="flex items-center gap-2 p-2.5 rounded-lg bg-blue-50 border border-blue-200 text-xs" x-show="jumlahKontainer > 0">
            <i data-lucide="info" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i>
            <span class="text-blue-800 font-semibold" x-text="jumlahKontainer + 'x ' + ukuranKontainer + ' (' + (containerString || 'Nomor kontainer belum diisi') + ')'"></span>
        </div>
    </div>

    {{-- SECTION MULTIMODAL & TITIK TRANSIT (MULTI-LEG TRACKING) --}}
    <div class="mt-6 pt-5 border-t border-slate-200 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-2">
                    <i data-lucide="git-merge" class="w-4 h-4 text-emerald-600"></i>
                    <span>Titik Transit &amp; Rute Multimodal (Opsional)</span>
                </h4>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Tambahkan titik transit / pelabuhan / bandara jika pengiriman melibatkan kombinasi moda (misal: Truk Darat &rarr; Kapal Laut &rarr; Truk Darat). Jika kosong, sistem otomatis membuat 1 rute langsung.
                </p>
            </div>
            <button type="button"
                    @click="addTransitPoint()"
                    class="px-3.5 py-2 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 rounded-xl transition-all flex items-center gap-1.5 self-start sm:self-auto shrink-0 shadow-xs">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Titik Transit</span>
            </button>
        </div>

        {{-- Daftar Titik Transit Dinamis --}}
        <div class="space-y-3" x-show="transitPoints.length > 0">
            <template x-for="(tp, idx) in transitPoints" :key="idx">
                <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 relative space-y-3">
                    <div class="flex items-center justify-between border-b border-emerald-100 pb-2">
                        <span class="text-xs font-bold text-emerald-900 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-black" x-text="idx + 1"></span>
                            <span x-text="'Segmen ' + (idx + 1) + ' Menuju Titik Transit: ' + (tp.location_name || 'Ketik nama lokasi...')"></span>
                        </span>
                        <button type="button"
                                @click="removeTransitPoint(idx)"
                                class="text-xs font-bold text-rose-600 hover:text-rose-800 hover:bg-rose-50 px-2 py-1 rounded-lg transition-colors flex items-center gap-1">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span>Hapus</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        {{-- Autocomplete Pencarian Lokasi Transit (Forward Geocoding) --}}
                        <div class="lg:col-span-2 relative">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Cari Nama Pelabuhan / Bandara / Hub Transit *</span>
                                <span class="text-[10px] text-emerald-600 font-normal" x-show="tp.lat && tp.lng">✓ GPS Terkunci</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                </span>
                                <input type="text"
                                       x-model="tp.location_name"
                                       @input="onTransitSearchInput(idx)"
                                       @focus="if(tp.searchResults && tp.searchResults.length > 0) tp.showDropdown = true"
                                       placeholder="Ketik nama pelabuhan, bandara, atau kota (contoh: Pelabuhan Tanjung Perak)..."
                                       class="w-full pl-8 pr-8 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                <span x-show="tp.isSearching" class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
                                    <svg class="animate-spin h-3.5 w-3.5 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                </span>
                            </div>

                            {{-- Dropdown Hasil Pencarian Autocomplete Nominatim --}}
                            <div x-show="tp.showDropdown && tp.searchResults && tp.searchResults.length > 0"
                                 @click.outside="tp.showDropdown = false"
                                 class="absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-52 overflow-y-auto divide-y divide-slate-100">
                                <template x-for="item in tp.searchResults" :key="item.place_id">
                                    <button type="button"
                                            @click="selectTransitSearchResult(idx, item)"
                                            class="w-full text-left px-3 py-2 text-xs hover:bg-emerald-50 focus:bg-emerald-50 transition-colors flex items-start gap-2">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-emerald-600 mt-0.5 shrink-0"></i>
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-800 block text-[11px] truncate" x-text="item.display_name.split(',')[0]"></span>
                                            <span class="text-[10px] text-slate-500 line-clamp-1" x-text="item.display_name"></span>
                                        </div>
                                    </button>
                                </template>
                            </div>

                            {{-- Badge Koordinat GPS Read-Only --}}
                            <div x-show="tp.lat && tp.lng" class="flex items-center gap-2 pt-1">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <i data-lucide="crosshair" class="w-3 h-3 text-emerald-600"></i>
                                    <span x-text="'GPS: ' + tp.lat + ', ' + tp.lng"></span>
                                </span>
                                <span class="text-[10px] text-slate-400 italic">Dapat disesuaikan dengan menggeser pin T di peta pratinjau</span>
                            </div>

                            {{-- Hidden Inputs Latitude & Longitude --}}
                            <input type="hidden" x-model="tp.lat">
                            <input type="hidden" x-model="tp.lng">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Moda Menuju Titik Ini *</label>
                            <select x-model="tp.moda"
                                    @change="schedulePreviewMapUpdate()"
                                    class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                <option value="darat">Darat (Truk / Truk Box) 🚚</option>
                                <option value="laut">Laut (Kapal Kontainer / Feri) 🚢</option>
                                <option value="udara">Udara (Pesawat Kargo) ✈️</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Armada / No. Pelayaran (Opsional)</label>
                            <input type="text"
                                   x-model="tp.armada_name"
                                   placeholder="Contoh: KM Sinabung / Truk CDD"
                                   class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        </div>
                    </div>
                </div>
            </template>

            {{-- Konfigurasi Segmen Terakhir Menuju Tujuan Penerima --}}
            <div class="p-4 rounded-xl border border-blue-200 bg-blue-50/50 space-y-3">
                <div class="flex items-center gap-2 border-b border-blue-100 pb-2">
                    <span class="w-5 h-5 rounded-full bg-blue-600 text-white flex items-center justify-center text-[10px] font-black" x-text="transitPoints.length + 1"></span>
                    <span class="text-xs font-bold text-blue-900">Segmen Terakhir (Dari Titik Transit Terakhir &rarr; Alamat Penerima)</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Moda Pengantaran Akhir *</label>
                        <select x-model="finalLegModa"
                                @change="schedulePreviewMapUpdate()"
                                class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="darat">Darat (Truk Pengantaran / Kurir) 🚚</option>
                            <option value="laut">Laut (Kapal Lokal / Feri) 🚢</option>
                            <option value="udara">Udara (Penerbangan Lokal) ✈️</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Armada Pengantaran Akhir (Opsional)</label>
                        <input type="text"
                               name="final_leg_armada"
                               x-model="finalLegArmada"
                               placeholder="Contoh: Truk Engkel Box Makassar"
                               class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>
            </div>
        </div>

        {{-- PETA PRATINJAU RUTE GABUNGAN MULTIMODAL (LIVE PREVIEW MAP) --}}
        <div class="mt-4 p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 space-y-3 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600 shrink-0">
                        <i data-lucide="map" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                            <span>Pratinjau Rute Gabungan Multimodal (Live Preview Map)</span>
                            <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-emerald-100 text-emerald-800 uppercase tracking-wider">Interaktif</span>
                        </h5>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Visualisasi otomatis seluruh rangkaian rute. Pin transit (<strong class="text-sky-600">T1, T2</strong>) dapat digeser langsung di peta untuk menyesuaikan koordinat lokasi.
                        </p>
                    </div>
                </div>
                <button type="button"
                        @click="refreshPreviewMap()"
                        class="px-2.5 py-1 text-[11px] font-bold text-blue-700 bg-blue-50 border border-blue-200 hover:bg-blue-100 rounded-lg transition-colors flex items-center gap-1 self-start sm:self-auto shrink-0">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Segarkan Peta</span>
                </button>
            </div>

            <!-- Wadah Peta Leaflet Live Preview -->
            <div id="multimodalPreviewMap" class="w-full h-72 sm:h-80 rounded-xl border border-slate-200 shadow-2xs relative z-0"></div>

            <!-- Legenda Rute & Marker -->
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[10px] text-slate-600 pt-1">
                <span class="flex items-center gap-1.5 font-semibold">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span>
                    <span>Pin A: Pengirim</span>
                </span>
                <span class="flex items-center gap-1.5 font-semibold">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500 inline-block"></span>
                    <span>Pin T1, T2..: Transit (Draggable)</span>
                </span>
                <span class="flex items-center gap-1.5 font-semibold">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block"></span>
                    <span>Pin B: Penerima</span>
                </span>
                <span class="flex items-center gap-1.5 font-semibold text-amber-700">
                    <span class="w-3.5 h-1 bg-amber-600 inline-block rounded-xs"></span>
                    <span>🚚 Darat (Truk)</span>
                </span>
                <span class="flex items-center gap-1.5 font-semibold text-blue-700">
                    <span class="w-3.5 h-1 border-b-2 border-dashed border-blue-600 inline-block"></span>
                    <span>🚢 Laut (Kapal)</span>
                </span>
                <span class="flex items-center gap-1.5 font-semibold text-purple-700">
                    <span class="w-3.5 h-1 border-b-2 border-dashed border-purple-600 inline-block"></span>
                    <span>✈️ Udara (Pesawat)</span>
                </span>
            </div>
        </div>

        {{-- Hidden Fields untuk Dikirim ke Backend --}}
        <input type="hidden" name="transit_points" :value="transitPointsJson">
        <input type="hidden" name="final_leg_moda" :value="finalLegModa">
    </div>
</div>
