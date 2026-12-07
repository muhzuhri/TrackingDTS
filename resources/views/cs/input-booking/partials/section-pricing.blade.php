<!-- SECTION 4: PERHITUNGAN TARIF & KETENTUAN PAJAK (BM, PPH, PPN) -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
    <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h3 class="text-base font-bold text-slate-900">4. Perhitungan Tarif & Ketentuan Pajak Kepabeanan (BM, PPH, PPN)</h3>
            <p class="text-xs text-slate-500">Masing-masing komponen pajak memiliki kolom harga barang, persentase tarif, dan perhitungan total.</p>
        </div>
        
    </div>

    <!-- 3 KOLOM MANDIRI: BM, PPH, PPN (SATU PER SATU) -->
    <div class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
        <input type="checkbox" id="enablePajakKepabeanan" x-model="enablePajakKepabeanan"
               @change="if(!enablePajakKepabeanan){ hargaBm = 0; hargaPph = 0; hargaPpn = 0; }"
               class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
        <label for="enablePajakKepabeanan" class="text-xs font-bold text-slate-700 cursor-pointer select-none">
            Aktifkan Perhitungan Pajak Kepabeanan (Bea Masuk, PPH, PPN) — <span class="font-normal text-slate-500">Opsional</span>
        </label>
    </div>

    <div x-show="enablePajakKepabeanan" x-cloak class="p-3.5 rounded-xl bg-blue-50/50 border border-blue-200">
        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Dokumen Kepabeanan *</label>
        <select name="jenis_dokumen"
                x-model="jenisDokumen"
                :required="enablePajakKepabeanan"
                :disabled="!enablePajakKepabeanan"
                class="w-full sm:w-72 px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
            <option value="">-- Pilih Jenis Dokumen --</option>
            <option value="PPFTZ 01" {{ old('jenis_dokumen') === 'PPFTZ 01' ? 'selected' : '' }}>PPFTZ 01</option>
            <option value="PPFTZ 02" {{ old('jenis_dokumen') === 'PPFTZ 02' ? 'selected' : '' }}>PPFTZ 02</option>
            <option value="PPFTZ 03" {{ old('jenis_dokumen') === 'PPFTZ 03' ? 'selected' : '' }}>PPFTZ 03</option>
        </select>
    </div>

    <div x-show="enablePajakKepabeanan" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- 1. KOLOM BEA MASUK (BM) -->
        <div class="bg-amber-50/40 border border-amber-200 rounded-xl p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-amber-200 pb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                    <i data-lucide="anchor" class="w-4 h-4 text-amber-600"></i> Bea Masuk (BM)
                </span>
                <span class="text-[10px] font-semibold text-amber-700 bg-amber-100 px-2 py-0.5 rounded">Pabean</span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan Barang BM (Rp)</label>
                <div class="relative">
                    <span class="absolute left-2.5 top-2 text-xs font-bold text-slate-400">Rp</span>
                    <input type="number" name="harga_bm" x-model.number="hargaBm" @input="if(!hargaPph && !hargaPpn) syncAllHarga(hargaBm)" min="0" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 text-xs bg-white border border-amber-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <span class="text-[10px] text-slate-500" x-text="'Subtotal: Rp ' + (hargaBm * totalQty).toLocaleString('id-ID') + ' (' + totalQty + ' Qty)'"></span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Pajak BM (%)</label>
                <div class="relative">
                    <input type="number" step="0.1" name="persen_bm" x-model.number="persenBm" min="0" max="100" placeholder="5" class="w-full px-2.5 py-1.5 text-xs bg-white border border-amber-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <span class="absolute right-2.5 top-1.5 text-xs font-bold text-amber-600">%</span>
                </div>
                <span class="text-[10px] text-slate-400">Rumus: (Harga &times; Qty) &times; Tarif %</span>
            </div>

            <div class="pt-2 border-t border-amber-200 flex items-center justify-between">
                <span class="text-xs font-bold text-amber-900">Total BM:</span>
                <span class="text-xs font-black text-amber-900 font-mono tabular-nums" x-text="'Rp ' + calculatedBm.toLocaleString('id-ID')">Rp 0</span>
            </div>
        </div>

        <!-- 2. KOLOM PAJAK PENGHASILAN (PPH) -->
        <div class="bg-purple-50/40 border border-purple-200 rounded-xl p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-purple-200 pb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-purple-900 flex items-center gap-1.5">
                    <i data-lucide="percent" class="w-4 h-4 text-purple-600"></i> PPH (Pajak Penghasilan)
                </span>
                <span class="text-[10px] font-semibold text-purple-700 bg-purple-100 px-2 py-0.5 rounded">Pasal 22/23</span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan Barang PPH (Rp)</label>
                <div class="relative">
                    <span class="absolute left-2.5 top-2 text-xs font-bold text-slate-400">Rp</span>
                    <input type="number" name="harga_pph" x-model.number="hargaPph" min="0" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 text-xs bg-white border border-purple-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
                <span class="text-[10px] text-slate-500" x-text="'Subtotal: Rp ' + (hargaPph * totalQty).toLocaleString('id-ID') + ' (' + totalQty + ' Qty)'"></span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Pajak PPH (%)</label>
                <div class="relative">
                    <input type="number" step="0.1" name="persen_pph" x-model.number="persenPph" min="0" max="100" placeholder="2.5" class="w-full px-2.5 py-1.5 text-xs bg-white border border-purple-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <span class="absolute right-2.5 top-1.5 text-xs font-bold text-purple-600">%</span>
                </div>
                <span class="text-[10px] text-slate-400">Rumus: (Harga &times; Qty) &times; Tarif %</span>
            </div>

            <div class="pt-2 border-t border-purple-200 flex items-center justify-between">
                <span class="text-xs font-bold text-purple-900">Total PPH:</span>
                <span class="text-xs font-black text-purple-900 font-mono tabular-nums" x-text="'Rp ' + calculatedPph.toLocaleString('id-ID')">Rp 0</span>
            </div>
        </div>

        <!-- 3. KOLOM PAJAK PERTAMBAHAN NILAI (PPN) -->
        <div class="bg-blue-50/40 border border-blue-200 rounded-xl p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-blue-200 pb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-900 flex items-center gap-1.5">
                    <i data-lucide="receipt" class="w-4 h-4 text-blue-600"></i> PPN (Faktur Pajak)
                </span>
                <span class="text-[10px] font-semibold text-blue-700 bg-blue-100 px-2 py-0.5 rounded">PPN 11%</span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan Barang PPN (Rp)</label>
                <div class="relative">
                    <span class="absolute left-2.5 top-2 text-xs font-bold text-slate-400">Rp</span>
                    <input type="number" name="harga_ppn" x-model.number="hargaPpn" min="0" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 text-xs bg-white border border-blue-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <span class="text-[10px] text-slate-500" x-text="'Subtotal: Rp ' + (hargaPpn * totalQty).toLocaleString('id-ID') + ' (' + totalQty + ' Qty)'"></span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Pajak PPN (%)</label>
                <div class="relative">
                    <input type="number" step="0.1" name="persen_ppn" x-model.number="persenPpn" min="0" max="100" placeholder="11" class="w-full px-2.5 py-1.5 text-xs bg-white border border-blue-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <span class="absolute right-2.5 top-1.5 text-xs font-bold text-blue-600">%</span>
                </div>
                <span class="text-[10px] text-slate-400">Rumus: (Harga &times; Qty) &times; Tarif %</span>
            </div>

            <div class="pt-0.5">
                <label class="flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="fasilitas_ftz" value="1" x-model="fasilitasFtz" class="w-3.5 h-3.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                    <span class="text-[11px] font-bold text-blue-900">Bebas PPN (FTZ Batam PP 41/2021)</span>
                </label>
            </div>

            <div class="pt-2 border-t border-blue-200 flex items-center justify-between">
                <span class="text-xs font-bold text-blue-900">Total PPN:</span>
                <span class="text-xs font-black font-mono tabular-nums"
                      :class="fasilitasFtz ? 'text-emerald-700' : 'text-blue-900'"
                      x-text="fasilitasFtz ? 'Rp 0 (Bebas FTZ)' : 'Rp ' + calculatedPpn.toLocaleString('id-ID')">Rp 0</span>
            </div>
        </div>
    </div>

    <!-- BARIS BAWAH: TARIF FREIGHT, JASA DOKUMEN PPJK & RINGKASAN TAGIHAN -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2 border-t border-slate-200">
        <!-- SISI KIRI: INPUT TARIF FREIGHT & JASA DOKUMEN PPJK -->
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"
                           x-text="!isFcl ? (isLautLcl ? 'Tarif Dasar per CBM / Ton (Rp)' : 'Tarif Dasar per Kg (Rp)') : 'Tarif Dasar / Freight / DPP (Rp)'"></label>
                    <div class="relative">
                        <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                        <template x-if="!isFcl">
                            <input type="number" x-model.number="tarifDasarPerUnit" @input="recalculateUnitTariff()" min="0" placeholder="0"
                                   class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </template>
                        <template x-if="!isFcl">
                            <input type="hidden" name="tarif_freight" :value="tarifFreight">
                        </template>
                        <template x-if="isFcl">
                            <input type="number" name="tarif_freight" x-model.number="tarifFreight" :readonly="isBatamFclAutoPriced" min="0" placeholder="0"
                                   :class="isBatamFclAutoPriced ? 'bg-slate-100 text-slate-700 cursor-not-allowed border-slate-200' : 'bg-white text-slate-900 border-slate-300'"
                                   class="w-full pl-9 pr-3 py-2 text-xs border rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </template>
                    </div>
                    <span x-show="!isFcl" x-cloak class="text-[10px] text-blue-700 font-semibold block mt-1"
                          x-text="'Total Freight: Rp ' + (tarifFreight || 0).toLocaleString('id-ID') + ' (' + (isLautLcl ? chargeableUnit.toFixed(3) + ' CBM' : Math.round(chargeableUnit).toLocaleString('id-ID') + ' Kg') + ')'"></span>
                    <span x-show="isFcl && !isBatamFclAutoPriced" class="text-[10px] text-slate-400 block mt-1">Ongkos angkut fisik pengiriman kargo (input manual).</span>
                    <div x-show="isBatamFclAutoPriced" x-cloak class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-blue-50 border border-blue-200 text-[10px] font-semibold text-blue-700">
                        <i data-lucide="sparkles" class="w-3 h-3 shrink-0"></i>
                        <span>Tarif otomatis FCL Lokal Batam (Round Trip dari Batu Ampar)</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jasa Dokumen <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                            <input type="number" x-model.number="jasaDokumen" min="0" placeholder="0" class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </div>
                        <div class="w-20">
                            <input type="number" x-model.number="jasaDokumenQty" min="0" placeholder="Qty" title="Jumlah (Opsional)" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 text-center font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </div>
                    </div>
                    <input type="hidden" name="jasa_dokumen" :value="totalJasaDokumen">
                    <input type="hidden" name="biaya_bl" :value="totalBiayaBl">
                    <span class="text-[10px] text-slate-500 block mt-1" x-text="'Subtotal Jasa Dokumen: Rp ' + totalJasaDokumen.toLocaleString('id-ID')"></span>
                </div>
            </div>

            {{-- Biaya BL khusus LCL & FCL --}}
            <div x-show="isLautLcl || isFcl" x-cloak class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <label class="block text-xs font-bold text-slate-700 mb-1">Biaya BL (Bill of Lading) (Rp)</label>
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                        <input type="number" x-model.number="biayaBl" min="0" placeholder="0" class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div class="w-24">
                        <input type="number" x-model.number="biayaBlQty" min="1" placeholder="Jumlah" title="Jumlah BL" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 text-center font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>
                <span class="text-[10px] text-slate-500 block mt-1" x-text="'Subtotal Biaya BL: Rp ' + totalBiayaBl.toLocaleString('id-ID')"></span>
            </div>

            <!-- Total Jasa (Freight + Jasa Dokumen) -->
            <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-blue-900 block">Total Jasa Ekspedisi & Dokumen:</span>
                    <span class="text-[10px] text-blue-600">Tarif Freight + Jasa Dokumen (Masuk Invoice Tagihan)</span>
                </div>
                <span class="text-base font-black text-blue-900 font-mono tabular-nums" x-text="'Rp ' + totalJasa.toLocaleString('id-ID')">Rp 0</span>
            </div>

            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-slate-700 block">Total Pajak Pabean (BM + PPH + PPN):</span>
                    <span class="text-[10px] text-slate-400">Khusus Lembar Kepabeanan (Tidak Masuk Invoice)</span>
                </div>
                <span class="text-sm font-extrabold text-slate-800 font-mono tabular-nums" x-text="'Rp ' + totalPajak.toLocaleString('id-ID')">Rp 0</span>
            </div>
        </div>

        <!-- SISI KANAN: RINGKASAN TAGIHAN RESMI (INVOICE SUMMARY) -->
        <div class="bg-slate-50 p-5 rounded-xl border border-slate-200 space-y-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 border-b border-slate-200 pb-2 flex items-center justify-between">
                <span>Rincian Tagihan Ekspedisi (Invoice Summary)</span>
                <span class="text-[10px] font-semibold text-slate-500 lowercase">b2b commercial invoice</span>
            </h4>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between text-slate-600">
                    <span>1. Tarif Jasa Ekspedisi / Freight:</span>
                    <span class="font-bold text-slate-900 font-mono tabular-nums" x-text="'Rp ' + (tarifFreight || 0).toLocaleString('id-ID')">Rp 0</span>
                </div>

                <div class="flex items-center justify-between text-slate-600">
                    <span>2. Jasa Dokumen (PPJK / Handling Fee):</span>
                    <span class="font-bold text-slate-900 font-mono tabular-nums" x-text="'Rp ' + (jasaDokumen || 0).toLocaleString('id-ID')">Rp 0</span>
                </div>

                <div class="flex items-center justify-between text-slate-700 font-semibold bg-slate-100/80 p-1.5 rounded">
                    <span>Total Jasa / DPP (Freight + Dokumen):</span>
                    <span class="font-bold text-slate-900 font-mono tabular-nums" x-text="'Rp ' + totalJasa.toLocaleString('id-ID')">Rp 0</span>
                </div>

                <div class="flex items-center justify-between text-slate-600">
                    <span>3. PPN / Fasilitas FTZ Kode 070:</span>
                    <span class="font-bold font-mono tabular-nums"
                          :class="fasilitasFtz ? 'text-emerald-700' : 'text-slate-900'"
                          x-text="fasilitasFtz ? 'Rp 0 (Bebas PPN FTZ 070)' : 'Rp ' + invoicePpn.toLocaleString('id-ID')">
                    </span>
                </div>

                <div class="pt-2 border-t border-slate-300 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-extrabold uppercase text-slate-800 block">GRAND TOTAL INVOICE (RP):</span>
                        <span class="text-[10px] text-slate-400">Total yang ditagihkan pada Commercial Invoice</span>
                    </div>
                    <span class="text-2xl font-black text-blue-700 font-mono tabular-nums" x-text="'Rp ' + totalTagihan.toLocaleString('id-ID')">
                        Rp 0
                    </span>
                </div>

                <!-- Section Baru: Rincian Pajak Kepabeanan (Khusus PPFTZ 01 / saat Pajak Aktif) -->
                <div x-show="enablePajakKepabeanan && jenisDokumen === 'PPFTZ 01'" x-cloak
                     class="mt-3 pt-3 border-t border-dashed border-amber-300 bg-amber-50/60 p-3 rounded-lg space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] font-bold text-amber-900 uppercase tracking-wider pb-1 border-b border-amber-200">
                        <span>Rincian Pajak Kepabeanan (PPFTZ 01)</span>
                        <span>Lembar Pabean</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-700">
                        <span>Bea Masuk (BM):</span>
                        <span class="font-bold font-mono tabular-nums" x-text="'Rp ' + (totalBm || 0).toLocaleString('id-ID')">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-700">
                        <span>PPH Pasal 22/23:</span>
                        <span class="font-bold font-mono tabular-nums" x-text="'Rp ' + (totalPph || 0).toLocaleString('id-ID')">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-700">
                        <span>PPN Kepabeanan:</span>
                        <span class="font-bold font-mono tabular-nums" x-text="fasilitasFtz ? 'Rp 0 (Bebas FTZ)' : 'Rp ' + (totalPpn || 0).toLocaleString('id-ID')">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-amber-200 font-extrabold text-amber-900">
                        <span>Total Pungutan Kepabeanan:</span>
                        <span class="font-mono tabular-nums" x-text="'Rp ' + ((totalBm || 0) + (totalPph || 0) + (fasilitasFtz ? 0 : (totalPpn || 0))).toLocaleString('id-ID')">Rp 0</span>
                    </div>
                </div>

            </div>

            <!-- Hidden Inputs untuk Submit Backend -->
            <input type="hidden" name="dpp" :value="totalJasa || 0">
            <input type="hidden" name="ppn" :value="invoicePpn">
            <input type="hidden" name="total_tarif" :value="totalTagihan">
            <input type="hidden" name="harga_bm" :value="hargaBm || 0">
            <input type="hidden" name="persen_bm" :value="persenBm || 0">
            <input type="hidden" name="total_bm" :value="calculatedBm || 0">
            <input type="hidden" name="harga_pph" :value="hargaPph || 0">
            <input type="hidden" name="persen_pph" :value="persenPph || 0">
            <input type="hidden" name="total_pph" :value="calculatedPph || 0">
            <input type="hidden" name="harga_ppn" :value="hargaPpn || 0">
            <input type="hidden" name="persen_ppn" :value="persenPpn || 0">
            <input type="hidden" name="total_ppn" :value="calculatedPpn || 0">
        </div>
    </div>
</div>
