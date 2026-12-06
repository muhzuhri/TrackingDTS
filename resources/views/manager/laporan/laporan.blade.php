@extends('layouts.dashboard')

@section('title', 'Laporan Pengiriman - General Manager DTS')
@section('page_title', 'Laporan Terpusat Pengiriman Logistik')
@section('page_subtitle', 'Filter multikriteria, audit kargo, cetak dokumen resmi, dan ekspor data CSV untuk laporan manajemen')

@section('content')
<div class="space-y-6">

    

    <!-- Panel Filter Interaktif & Tombol Ekspor CSV -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <form method="GET" action="{{ route('dashboard.manager.reports') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <!-- Search -->
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cari Kargo / Pihak</label>
                    <div class="relative">
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="No. Resi, Shipper, Konsinyee, Kota..."
                               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5"></i>
                    </div>
                </div>

                <!-- Moda Layanan -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Moda Layanan</label>
                    <select name="moda" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        <option value="Semua">Semua Moda Layanan</option>
                        <option value="Laut FCL" {{ request('moda') == 'Laut FCL' ? 'selected' : '' }}>Laut FCL (Full Container)</option>
                        <option value="Laut LCL" {{ request('moda') == 'Laut LCL' ? 'selected' : '' }}>Laut LCL (Konsolidasi)</option>
                        <option value="Darat" {{ request('moda') == 'Darat' ? 'selected' : '' }}>Darat (Truk Ro-Ro / Trailer)</option>
                        <option value="Udara" {{ request('moda') == 'Udara' ? 'selected' : '' }}>Udara (Air Cargo Express)</option>
                        <option value="Kombinasi" {{ request('moda') == 'Kombinasi' ? 'selected' : '' }}>Kombinasi Multimoda</option>
                    </select>
                </div>

                <!-- Status Operasional -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Kargo</label>
                    <select name="status" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        <option value="Semua">Semua Status</option>
                        <option value="Booking" {{ request('status') == 'Booking' ? 'selected' : '' }}>Booking</option>
                        <option value="Pick Up" {{ request('status') == 'Pick Up' ? 'selected' : '' }}>Pick Up</option>
                        <option value="On Process" {{ request('status') == 'On Process' ? 'selected' : '' }}>On Process</option>
                        <option value="Customs Clearance" {{ request('status') == 'Customs Clearance' ? 'selected' : '' }}>Customs Clearance</option>
                        <option value="In Transit" {{ request('status') == 'In Transit' ? 'selected' : '' }}>In Transit</option>
                        <option value="Berthing" {{ request('status') == 'Berthing' ? 'selected' : '' }}>Berthing</option>
                        <option value="Delivery" {{ request('status') == 'Delivery' ? 'selected' : '' }}>Delivery</option>
                        <option value="Delivered" {{ request('status') == 'Delivered' ? 'selected' : '' }}>Delivered</option>
                    </select>
                </div>

                <!-- Tombol Action -->
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs flex items-center justify-center gap-1.5 transition-colors">
                        <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                        Filter
                    </button>
                    <a href="{{ route('dashboard.manager.reports') }}" class="px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg transition-colors">
                        Reset
                    </a>
                </div>
            </div>

            <!-- Rentang Tanggal & Tombol Ekspor CSV -->
            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-500 font-semibold">Rentang Tanggal Rencana:</span>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-md text-slate-800">
                    <span class="text-slate-400">s/d</span>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-md text-slate-800">
                </div>

                <a href="{{ route('dashboard.manager.reports.pdf', request()->query()) }}"
                   target="_blank"
                   title="Laporan Terpusat Pengiriman Logistik"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-2xs transition-colors shrink-0">
                    <i data-lucide="file-down" class="w-4 h-4"></i>
                    Download / Cetak PDF
                </a>
            </div>
        </form>
    </div>

    <!-- 3 Kartu Ringkasan Hasil Filter -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Nilai Transaksi</span>
            <p class="text-xl font-extrabold text-slate-900 mt-1 tabular-nums">
                Rp {{ number_format($totalTarifFilter, 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Dari kargo yang terfilter</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Akumulasi Koli</span>
            <p class="text-xl font-extrabold text-slate-900 mt-1 tabular-nums">
                {{ number_format($totalKoliFilter, 0, ',', '.') }} Pcs
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Jumlah koli barang</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Tonase Kargo</span>
            <p class="text-xl font-extrabold text-slate-900 mt-1 tabular-nums">
                {{ number_format($totalBeratFilter / 1000, 2, ',', '.') }} Ton
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Berat kotor: {{ number_format($totalBeratFilter, 0, ',', '.') }} Kg</p>
        </div>
    </div>

    <!-- Tabel Laporan Lengkap -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">Data Laporan Pengiriman</h3>
                <p class="text-xs text-slate-500">Ditemukan {{ $shipments->total() }} kargo sesuai kriteria filter.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">No. Resi & Tgl</th>
                        <th scope="col" class="py-3 px-4">Shipper & Konsinyee</th>
                        <th scope="col" class="py-3 px-4">Rute & Moda</th>
                        <th scope="col" class="py-3 px-4">Kontainer / Koli</th>
                        <th scope="col" class="py-3 px-4">Tarif (Rp)</th>
                        <th scope="col" class="py-3 px-4">Status Kargo</th>
                        <th scope="col" class="py-3 px-4">Bea Cukai</th>
                        <th scope="col" class="py-3 px-4">Bayar</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi Manajerial</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($shipments as $s)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- No. Resi & Tgl -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900 tabular-nums">{{ $s->no_resi }}</span>
                                <span class="block text-[10px] text-slate-400">{{ optional($s->tanggal_rencana)->format('d/m/Y') ?? $s->created_at->format('d/m/Y') }}</span>
                            </td>

                            <!-- Shipper & Konsinyee -->
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800 truncate max-w-[170px]" title="{{ $s->pengirim_nama }}">{{ $s->pengirim_nama }}</p>
                                <p class="text-[11px] text-slate-500 truncate max-w-[170px]" title="{{ $s->penerima_nama }}">&rarr; {{ $s->penerima_nama }}</p>
                            </td>

                            <!-- Rute & Moda -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-semibold text-slate-800">{{ $s->kota_asal }} &rarr; {{ $s->kota_tujuan }}</p>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 mt-0.5">
                                    {{ $s->moda_layanan }}
                                </span>
                            </td>

                            <!-- Kontainer / Koli -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($s->no_kontainer)
                                    <span class="font-mono text-indigo-600 block text-[11px]">{{ $s->no_kontainer }}</span>
                                @endif
                                <span class="text-[10px] text-slate-500">
                                    {{ $s->total_pcs }} Pcs • {{ number_format($s->total_berat, 0) }} Kg
                                </span>
                            </td>

                            <!-- Tarif -->
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono font-bold text-slate-900">
                                Rp {{ number_format($s->total_tarif, 0, ',', '.') }}
                            </td>

                            <!-- Status Operasional -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold
                                    {{ in_array($s->status, ['Delivered', 'Selesai Diterima']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                       (in_array($s->status, ['In Transit', 'Berthing', 'Dalam Perjalanan']) ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700 border border-slate-200') }}">
                                    {{ $s->status }}
                                </span>
                            </td>

                            <!-- Bea Cukai -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @php
                                    $bc = $s->status_bea_cukai ?? 'Pending';
                                @endphp
                                @if(str_contains(strtolower($bc), 'selesai') || str_contains(strtolower($bc), 'cleared') || str_contains(strtolower($bc), 'approved') || str_contains(strtolower($bc), 'hijau'))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Cleared
                                    </span>
                                @elseif(str_contains(strtolower($bc), 'merah') || str_contains(strtolower($bc), 'rejected'))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        Rejected
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        Pending
                                    </span>
                                @endif
                            </td>

                            <!-- Bayar -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if(optional($s->payment)->status_pembayaran === 'Paid')
                                    <span class="text-[11px] font-semibold text-emerald-600 flex items-center gap-1">
                                        <i data-lucide="check" class="w-3 h-3"></i> Paid
                                    </span>
                                @else
                                    <span class="text-[11px] font-semibold text-rose-600 flex items-center gap-1">
                                        <i data-lucide="alert-circle" class="w-3 h-3"></i> Unpaid
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi Manajerial (Ikon Responsif) -->
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <script>window.dtsShipments = window.dtsShipments || {}; window.dtsShipments[{{ $s->id }}] = @json($s);</script>
                                <div class="inline-flex items-center justify-end gap-1 flex-wrap sm:flex-nowrap">
                                    <button type="button"
                                            onclick="window.openDtsModal('detail', window.dtsShipments[{{ $s->id }}])"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 transition-colors"
                                            title="Detail Informasi Lengkap"
                                            aria-label="Detail Informasi">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </button>

                                    @if($s->changeRequests && $s->changeRequests->where('status', 'approved')->count() > 0)
                                        <button type="button"
                                                onclick="window.openDtsModal('revisions', window.dtsShipments[{{ $s->id }}])"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition-colors"
                                                title="Riwayat Revisi & Arsip Dokumen"
                                                aria-label="Riwayat Revisi">
                                            <i data-lucide="files" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif

                                    <button type="button"
                                            onclick="window.openDtsModal('log', window.dtsShipments[{{ $s->id }}])"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 transition-colors"
                                            title="Riwayat Log Audit Lengkap"
                                            aria-label="Riwayat Log">
                                        <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <a href="{{ route('print.resi', $s->id) }}" target="_blank" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 border border-slate-200 transition-colors" title="Cetak Surat Jalan" aria-label="Cetak Surat Jalan">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('print.invoice', $s->id) }}" target="_blank" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 border border-indigo-200 transition-colors" title="Cetak Invoice Pengirim / Penerima" aria-label="Cetak Invoice Pengirim / Penerima">
                                        <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('print.invoice', ['id' => $s->id, 'bill_to' => 'vendor']) }}" target="_blank" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-emerald-700 hover:text-emerald-900 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-colors" title="Cetak Invoice Khusus Vendor" aria-label="Cetak Invoice Khusus Vendor">
                                        <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('print.customs', $s->id) }}" target="_blank" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-amber-700 hover:text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition-colors" title="Cetak Lembar Kepabeanan" aria-label="Cetak Lembar Kepabeanan">
                                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <form action="{{ route('dashboard.manager.reports.destroy', $s->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pengiriman resi {{ $s->no_resi }}? Tindakan ini tidak dapat dibatalkan.');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-rose-600 hover:text-rose-800 hover:bg-rose-50 border border-rose-200 transition-colors" title="Hapus Pengiriman" aria-label="Hapus Pengiriman">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-300"></i>
                                Tidak ditemukan data pengiriman yang cocok dengan filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shipments->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>

    @include('partials.modal-pengiriman')

</div>
@endsection
