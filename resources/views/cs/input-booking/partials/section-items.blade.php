<!-- SECTION 3: RINCIAN BARANG / KOLI DINAMIS -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3 gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-900"
                x-text="withContainer ? '3. Daftar Isi Barang Dalam Kontainer' : '3. Rincian Barang Kargo'">
                3. Rincian Barang Kargo
            </h3>
            <p class="text-xs text-slate-500">Rincian deskripsi barang muatan dan kuantitas / koli kargo.</p>
        </div>
        <button type="button"
                @click="addItem()"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-2xs transition-colors shrink-0">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Tambah Baris Barang</span>
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                <tr>
                    <th class="py-2.5 px-2.5 w-9 text-center">No</th>
                    <th class="py-2.5 px-3 min-w-[180px]">Deskripsi Barang *</th>
                    <th class="py-2.5 px-2.5 w-40">Jenis Barang *</th>
                    <th x-show="hasAnyDg" x-cloak class="py-2.5 px-2.5 w-48">Kelas Dangerous Goods</th>
                    <th class="py-2.5 px-2.5 w-24 text-center">Qty / Koli *</th>
                    {{-- Jika BUKAN Laut FCL: Tampilkan P, L, T, B --}}
                    <template x-if="!isFcl">
                        <th class="py-2.5 px-2 w-16 text-center">P (cm)</th>
                    </template>
                    <template x-if="!isFcl">
                        <th class="py-2.5 px-2 w-16 text-center">L (cm)</th>
                    </template>
                    <template x-if="!isFcl">
                        <th class="py-2.5 px-2 w-16 text-center">T (cm)</th>
                    </template>
                    <th class="py-2.5 px-2.5 w-24 text-center">Berat (Kg) *</th>
                    <th class="py-2.5 px-2 w-10 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                <template x-for="(item, idx) in items" :key="idx">
                    <tr class="align-middle" :class="item.jenis_barang === 'Dangerous Goods' ? 'bg-amber-50/40' : ''">
                        <td class="py-2.5 px-2.5 text-center font-bold text-slate-400 font-mono" x-text="idx + 1"></td>
                        <td class="py-2.5 px-3">
                            <input type="text" :name="'items[' + idx + '][deskripsi]'" x-model="item.deskripsi" required placeholder="Contoh: Mesin Industri / Komponen Elektronik / Bahan Kimia" class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-medium focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <!-- Hidden backwards compatibility fields -->
                            <input type="hidden" :name="'items[' + idx + '][qty_unit]'" :value="item.qty">
                            <input type="hidden" :name="'items[' + idx + '][qty_pkg]'" :value="item.qty">
                            <input type="hidden" :name="'items[' + idx + '][jenis_kemasan]'" value="KOLI">
                        </td>

                        {{-- Kolom Jenis Barang: Non Dangerous Goods vs Dangerous Goods --}}
                        <td class="py-2.5 px-2.5">
                            <select :name="'items[' + idx + '][jenis_barang]'"
                                    x-model="item.jenis_barang"
                                    @change="if(item.jenis_barang !== 'Dangerous Goods') item.dg_class = ''"
                                    class="w-full px-2.5 py-1.5 text-xs border rounded-lg bg-white font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    :class="item.jenis_barang === 'Dangerous Goods' ? 'border-amber-400 text-amber-800 bg-amber-50/50' : 'border-slate-300 text-slate-800'">
                                <option value="Non Dangerous Goods">Non-DG (General)</option>
                                <option value="Dangerous Goods">Dangerous Goods (DG)</option>
                            </select>
                        </td>

                        {{-- Kolom Tingkatan Kelas Dangerous Goods --}}
                        <td x-show="hasAnyDg" x-cloak class="py-2.5 px-2.5">
                            <template x-if="item.jenis_barang === 'Dangerous Goods'">
                                <div>
                                    <select :name="'items[' + idx + '][dg_class]'"
                                            x-model="item.dg_class"
                                            required
                                            class="w-full px-2 py-1.5 text-[11px] border border-amber-400 rounded-lg bg-white text-amber-900 font-bold focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-2xs">
                                        <option value="">-- Pilih Kelas DG * --</option>
                                        <option value="Class 1 - Explosives">Class 1 - Explosives (Bahan Peledak)</option>
                                        <option value="Class 2 - Gases">Class 2 - Gases (Gas Bertekanan)</option>
                                        <option value="Class 3 - Flammable Liquids">Class 3 - Flammable Liquids (Cairan Mudah Terbakar)</option>
                                        <option value="Class 4 - Flammable Solids">Class 4 - Flammable Solids (Padatan Mudah Terbakar)</option>
                                        <option value="Class 5 - Oxidizing Substances">Class 5 - Oxidizers (Bahan Pengoksidasi)</option>
                                        <option value="Class 6 - Toxic & Infectious">Class 6 - Toxic / Beracun & Menular</option>
                                        <option value="Class 7 - Radioactive Material">Class 7 - Radioactive (Radioaktif)</option>
                                        <option value="Class 8 - Corrosives">Class 8 - Corrosives (Bahan Korosif)</option>
                                        <option value="Class 9 - Miscellaneous DG">Class 9 - Miscellaneous DG (Lainnya)</option>
                                    </select>
                                </div>
                            </template>
                            <template x-if="item.jenis_barang !== 'Dangerous Goods'">
                                <div class="px-2 py-1.5 bg-slate-100 rounded-lg text-slate-400 text-[11px] font-medium border border-slate-200 text-center select-none">
                                    - Non Dangerous Goods -
                                    <input type="hidden" :name="'items[' + idx + '][dg_class]'" value="">
                                </div>
                            </template>
                        </td>

                        <td class="py-2.5 px-2.5 text-center">
                            <input type="number" :name="'items[' + idx + '][qty]'" x-model.number="item.qty" min="1" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-bold font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </td>

                        {{-- Dimensi P, L, T jika bukan Laut FCL --}}
                        <template x-if="!isFcl">
                            <td class="py-2.5 px-2 text-center">
                                <input type="number" :name="'items[' + idx + '][panjang]'" x-model.number="item.panjang" min="0" placeholder="0" class="w-full px-1.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </td>
                        </template>
                        <template x-if="!isFcl">
                            <td class="py-2.5 px-2 text-center">
                                <input type="number" :name="'items[' + idx + '][lebar]'" x-model.number="item.lebar" min="0" placeholder="0" class="w-full px-1.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </td>
                        </template>
                        <template x-if="!isFcl">
                            <td class="py-2.5 px-2 text-center">
                                <input type="number" :name="'items[' + idx + '][tinggi]'" x-model.number="item.tinggi" min="0" placeholder="0" class="w-full px-1.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </td>
                        </template>

                        {{-- Berat Kargo --}}
                        <td class="py-2.5 px-2.5 text-center">
                            <input type="number" step="0.1" :name="'items[' + idx + '][berat]'" x-model.number="item.berat" min="0" placeholder="0" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </td>

                        {{-- Tombol Hapus Baris --}}
                        <td class="py-2.5 px-2 text-center">
                            <button type="button"
                                    @click="removeItem(idx)"
                                    :disabled="items.length <= 1"
                                    :class="items.length <= 1 ? 'opacity-30 cursor-not-allowed text-slate-400' : 'text-rose-600 hover:text-rose-800 hover:bg-rose-50 cursor-pointer'"
                                    class="p-1.5 rounded-lg transition-colors"
                                    title="Hapus baris barang ini">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
            <span class="text-xs text-slate-600 font-medium">Total Macam Barang:</span>
            <span class="text-sm font-extrabold text-slate-800 font-mono" x-text="items.length + ' Item'"></span>
        </div>
        <div class="p-3 bg-blue-50/60 border border-blue-200 rounded-xl flex items-center justify-between">
            <span class="text-xs text-blue-700 font-bold">Total Kuantitas / Qty:</span>
            <span class="text-sm font-black text-blue-800 font-mono" x-text="totalQty + ' Qty / Koli'"></span>
        </div>
        <div class="p-3 bg-emerald-50/60 border border-emerald-200 rounded-xl flex items-center justify-between">
            <span class="text-xs text-emerald-700 font-bold">Total Berat Kargo:</span>
            <span class="text-sm font-black text-emerald-800 font-mono" x-text="totalBeratKargo.toLocaleString('id-ID') + ' Kg'"></span>
        </div>
    </div>

    {{-- Ringkasan Volume, Berat Aktual & Pembagi Volumetrik (Non-FCL) --}}
    <div x-show="!isFcl" x-cloak class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-1">
        <div x-show="isVolumetricMode" class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between gap-2">
            <span class="text-xs text-slate-600 font-semibold">Pembagi:</span>
            <select x-model.number="volumetricDivisor" @change="recalculateUnitTariff()"
                    class="px-2.5 py-1 text-xs font-bold bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600">
                <option value="4000">/ 4000</option>
                <option value="6000">/ 6000</option>
            </select>
        </div>
        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between" :class="!isVolumetricMode ? 'sm:col-span-2' : ''">
            <span class="text-xs text-slate-600 font-medium">Hasil Volume:</span>
            <span class="text-xs font-extrabold text-slate-800 font-mono"
                  x-text="isLautLcl ? (totalVolumeCbm.toFixed(3) + ' m³') : (Math.round(totalVolumeWeight).toLocaleString('id-ID') + ' Kg')"></span>
        </div>
        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
            <span class="text-xs text-slate-600 font-medium">Berat Aktual (× Koli):</span>
            <span class="text-xs font-extrabold text-slate-800 font-mono" x-text="totalBeratAktual.toLocaleString('id-ID') + ' Kg'"></span>
        </div>
        <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between">
            <span class="text-xs text-blue-700 font-bold">Dipakai (Terbesar):</span>
            <span class="text-xs font-black text-blue-900 font-mono"
                  x-text="isLautLcl ? (chargeableUnit.toFixed(3) + ' CBM') : (Math.round(chargeableUnit).toLocaleString('id-ID') + ' Kg')"></span>
        </div>
    </div>
</div>
