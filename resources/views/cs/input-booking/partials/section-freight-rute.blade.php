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
                <option value="Darat + Udara (Kombinasi)">Darat + Udara (Kombinasi)</option>
                <option value="Laut + Udara (Kombinasi)">Laut + Udara (Kombinasi)</option>
            </select>
            <p class="text-[10px] mt-1 font-semibold"
               :class="modaLayanan.includes('FCL') ? 'text-blue-600' : (modaLayanan.includes('Udara') && !modaLayanan.includes('Laut') ? 'text-purple-600' : 'text-slate-400')"
               x-text="modaLayanan.includes('FCL') ? '📦 Kontainer penuh — spesifikasi kontainer wajib diisi.' : (modaLayanan.includes('Udara') && !modaLayanan.includes('Laut') ? '✈️ Muatan udara — armada pesawat kargo.' : '')">
            </p>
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
            <input type="text" name="kota_asal" x-model="kotaAsal" :readonly="isBatamLocal" required placeholder="Contoh: BATAM"
                   :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                   class="w-full px-3 py-2 text-xs border rounded-lg font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400">Pangkalan logistik asal.</span>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Tujuan *</label>
            <input type="text" name="kota_tujuan" x-model="kotaTujuan" :readonly="isBatamLocal" required placeholder="Contoh: JAKARTA"
                   :class="isBatamLocal ? 'bg-slate-100 text-slate-600 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                   class="w-full px-3 py-2 text-xs border rounded-lg font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
            <span class="text-[10px] text-slate-400">Kota / Hub tujuan kargo.</span>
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
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i> + Tambah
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
</div>
