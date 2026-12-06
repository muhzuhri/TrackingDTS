<!-- Tabel Rincian Barang Kargo -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-4">
    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
        <i data-lucide="package" class="w-4 h-4 text-blue-600"></i>
        Rincian Barang Kargo (Manifest & Packing List)
    </h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border border-slate-200">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold uppercase text-[10px]">
                <tr>
                    <th class="py-2.5 px-3 border-r border-slate-200 w-12 text-center">No</th>
                    <th class="py-2.5 px-4 border-r border-slate-200">Deskripsi Barang</th>
                    <th class="py-2.5 px-4 w-36 text-center">Jumlah / Kuantitas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($shipment['items'] as $idx => $it)
                    <tr>
                        <td class="py-3 px-3 border-r border-slate-200 text-center tabular-nums font-semibold">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4 border-r border-slate-200 font-semibold text-slate-800">
                            {{ is_object($it) ? $it->deskripsi : ($it['deskripsi'] ?? ($it['name'] ?? '-')) }}
                            @if(is_object($it) && !empty($it->shipping_marks))
                                <span class="block text-[11px] text-slate-400 font-mono mt-0.5">{{ $it->shipping_marks }}</span>
                            @elseif(is_array($it) && !empty($it['desc']))
                                <span class="block text-[11px] text-slate-400 font-mono mt-0.5">{{ $it['desc'] }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center font-bold text-slate-900 tabular-nums">
                            {{ is_object($it) ? ($it->qty ?? ($it->qty_pkg ?? ($it->qty_unit ?? 1))) : ($it['colly'] ?? ($it['qty'] ?? 1)) }} Qty
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="py-4 text-center text-slate-400 italic">Tidak ada rincian item barang khusus.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
