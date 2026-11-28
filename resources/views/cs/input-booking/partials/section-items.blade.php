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
            <span>+ Tambah Baris Barang</span>
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                <tr>
                    <th class="py-2.5 px-3 w-10 text-center">No</th>
                    <th class="py-2.5 px-3">Deskripsi Barang *</th>
                    <th class="py-2.5 px-3 w-28 text-center">Jumlah / Qty *</th>
                    {{-- Jika BUKAN Laut FCL: Tampilkan P, L, T, B --}}
                    <template x-if="!isFcl">
                        <th class="py-2.5 px-2 w-20 text-center">P (cm)</th>
                    </template>
                    <template x-if="!isFcl">
                        <th class="py-2.5 px-2 w-20 text-center">L (cm)</th>
                    </template>
                    <template x-if="!isFcl">
                        <th class="py-2.5 px-2 w-20 text-center">T (cm)</th>
                    </template>
                    <th class="py-2.5 px-2 w-24 text-center">Berat (Kg) *</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                <template x-for="(item, idx) in items" :key="idx">
                    <tr class="align-middle">
                        <td class="py-2.5 px-3 text-center font-bold text-slate-400 font-mono" x-text="idx + 1"></td>
                        <td class="py-2.5 px-3">
                            <input type="text" :name="'items[' + idx + '][deskripsi]'" x-model="item.deskripsi" required placeholder="Contoh: Mesin Industri / Komponen Elektronik / Sparepart" class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-medium focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <!-- Hidden backwards compatibility fields -->
                            <input type="hidden" :name="'items[' + idx + '][qty_unit]'" :value="item.qty">
                            <input type="hidden" :name="'items[' + idx + '][qty_pkg]'" :value="item.qty">
                            <input type="hidden" :name="'items[' + idx + '][jenis_kemasan]'" value="KOLI">
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            <input type="number" :name="'items[' + idx + '][qty]'" x-model.number="item.qty" min="1" required class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-bold font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </td>

                        {{-- Dimensi P, L, T jika bukan Laut FCL --}}
                        <template x-if="!isFcl">
                            <td class="py-2.5 px-2 text-center">
                                <input type="number" :name="'items[' + idx + '][panjang]'" x-model.number="item.panjang" min="0" placeholder="0" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </td>
                        </template>
                        <template x-if="!isFcl">
                            <td class="py-2.5 px-2 text-center">
                                <input type="number" :name="'items[' + idx + '][lebar]'" x-model.number="item.lebar" min="0" placeholder="0" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </td>
                        </template>
                        <template x-if="!isFcl">
                            <td class="py-2.5 px-2 text-center">
                                <input type="number" :name="'items[' + idx + '][tinggi]'" x-model.number="item.tinggi" min="0" placeholder="0" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </td>
                        </template>

                        {{-- Berat Kargo --}}
                        <td class="py-2.5 px-2 text-center">
                            <input type="number" step="0.1" :name="'items[' + idx + '][berat]'" x-model.number="item.berat" min="0" placeholder="0" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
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
</div>
