@extends('layouts.dashboard')

@section('title', 'Laporan Transaksi & Penagihan - General Manager DTS')
@section('page_title', 'Laporan Total Transaksi & Penagihan')
@section('page_subtitle', 'Rekapitulasi menyeluruh nilai transaksi pengiriman, total penagihan invoice, status pelunasan, dan ekspor PDF')

@section('content')
<div class="space-y-6"
     x-data="{
         showPaymentModal: false,
         activePayment: null,
         openPaymentModal(data) {
             this.activePayment = data;
             this.showPaymentModal = true;
         }
     }">

    <!-- Filter & Tombol Download PDF -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <form method="GET" action="{{ route('dashboard.manager.financial-report') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Cari Transaksi</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="No. Resi / Pelanggan..."
                        class="pl-8 pr-3 py-1.5 text-xs rounded-lg border border-slate-200 w-48 sm:w-56 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}"
                    class="px-3 py-1.5 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}"
                    class="px-3 py-1.5 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
            </div>
            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors">
                <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                Filter Periode
            </button>
            @if($startDate || $endDate || !empty($search))
                <a href="{{ route('dashboard.manager.financial-report') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">
                    Reset
                </a>
            @endif
        </form>

        <a href="{{ route('dashboard.manager.financial-report.pdf', ['start_date' => $startDate, 'end_date' => $endDate, 'search' => $search ?? '']) }}"
           target="_blank"
           title="Laporan Total Transaksi & Penagihan"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-2xs transition-colors self-start lg:self-auto">
            <i data-lucide="file-down" class="w-4 h-4"></i>
            Download / Cetak PDF
        </a>
    </div>

    <!-- Ringkasan Total Seluruhnya -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Nilai Transaksi (Tarif)</p>
            <p class="text-xl font-extrabold text-slate-900 mt-2 tabular-nums">Rp {{ number_format($totalTransactionValue, 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-400 mt-1">{{ number_format($totalShipments, 0, ',', '.') }} pengiriman &bull; {{ number_format($totalKoli, 0, ',', '.') }} koli &bull; {{ number_format($totalBerat, 0, ',', '.') }} kg</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-[11px] font-semibold text-sky-600 uppercase tracking-wider">Total Tagihan Invoice</p>
            <p class="text-xl font-extrabold text-slate-900 mt-2 tabular-nums">Rp {{ number_format($totalInvoiceBilled, 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Akumulasi seluruh invoice tercatat</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wider">Total Tagihan Lunas (Paid)</p>
            <p class="text-xl font-extrabold text-emerald-700 mt-2 tabular-nums">Rp {{ number_format($totalPaid, 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Pendapatan bersih sudah diterima</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-[11px] font-semibold text-rose-600 uppercase tracking-wider">Belum Lunas & Selisih</p>
            <p class="text-xl font-extrabold text-rose-600 mt-2 tabular-nums">Rp {{ number_format($totalUnpaid, 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-500 mt-1">Selisih Tarif vs Invoice: <span class="font-semibold text-amber-600">Rp {{ number_format($selisih, 0, ',', '.') }}</span></p>
        </div>
    </div>

    <!-- Tabel Rincian Transaksi & Penagihan -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Rincian Transaksi & Status Penagihan</h3>
                <p class="text-xs text-slate-500">Daftar seluruh pengiriman beserta nilai tarif dan status tagihan invoice.</p>
            </div>
            <span class="text-xs font-semibold text-slate-500">{{ $totalShipments }} Data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">No. Resi</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Pengirim / Pelanggan</th>
                        <th class="py-3 px-4">Moda Layanan</th>
                        <th class="py-3 px-4 text-right">Nilai Transaksi (Tarif)</th>
                        <th class="py-3 px-4 text-right">Tagihan Invoice</th>
                        <th class="py-3 px-4 text-center">Status Bayar</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($shipments as $s)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">{{ $s->no_resi }}</td>
                            <td class="py-3 px-4 whitespace-nowrap text-slate-500">{{ $s->created_at?->format('d M Y') }}</td>
                            <td class="py-3 px-4 font-medium text-slate-800">{{ $s->pengirim_nama }}</td>
                            <td class="py-3 px-4 whitespace-nowrap">{{ $s->moda_layanan }}</td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($s->total_tarif, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-sky-700 whitespace-nowrap">
                                @if($s->payment)
                                    Rp {{ number_format($s->payment->jumlah, 0, ',', '.') }}
                                @else
                                    <span class="text-slate-400 italic">Belum ada</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($s->payment && $s->payment->status_pembayaran === 'Paid')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Paid</span>
                                @elseif($s->payment)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">{{ $s->payment->status_pembayaran }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Unbilled</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($s->payment)
                                    @php
                                        $paymentPayload = [
                                            'id' => $s->payment->id,
                                            'no_resi' => $s->no_resi,
                                            'no_invoice' => $s->payment->no_invoice,
                                            'pengirim' => $s->pengirim_nama,
                                            'jumlah_formatted' => 'Rp ' . number_format($s->payment->jumlah, 0, ',', '.'),
                                            'status' => $s->payment->status_pembayaran,
                                            'bukti_url' => $s->payment->bukti_pembayaran ? asset('storage/' . $s->payment->bukti_pembayaran) : null,
                                            'action_url' => route('dashboard.manager.finance.updateStatus', $s->payment->id),
                                        ];
                                    @endphp
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($s->payment->bukti_pembayaran)
                                            <a href="{{ asset('storage/' . $s->payment->bukti_pembayaran) }}"
                                               target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-semibold transition-colors"
                                               title="Lihat Bukti Pembayaran">
                                                <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                                Bukti
                                            </a>
                                        @endif
                                        <button type="button"
                                                @click='openPaymentModal(@json($paymentPayload))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            Update
                                        </button>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada data transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Preview PDF (Tengah Layar) -->
    <div x-show="showPdfModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="showPdfModal = false">
        <div class="bg-white rounded-2xl max-w-5xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200"
             @click.outside="showPdfModal = false">
            <!-- Toolbar Modal -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-slate-50/80 shrink-0 print:hidden">
                <button type="button" @click="showPdfModal = false" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition-colors cursor-pointer">
                    &larr; Kembali
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" @click="printReport()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        Simpan sebagai PDF / Cetak
                    </button>
                </div>
            </div>

            <!-- Konten Laporan PDF -->
            <div id="financial-report-printable" class="flex-1 overflow-y-auto p-6 sm:p-8 bg-white">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between border-b-2 border-slate-900 pb-4 mb-5 gap-3">
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 tracking-tight">PT DINAMIK TRANSINDO SOLUSI</h1>
                        <p class="text-xs text-slate-600 mt-0.5">Laporan Rekapitulasi Total Transaksi &amp; Penagihan Invoice</p>
                    </div>
                    <div class="text-xs text-slate-600 sm:text-right">
                        <p><strong class="text-slate-900">Periode:</strong> {{ $startDate ?: 'Semua' }} s/d {{ $endDate ?: 'Sekarang' }}</p>
                        <p><strong class="text-slate-900">Dicetak:</strong> {{ now()->format('d M Y H:i') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
                    <div class="border border-slate-300 rounded-lg p-3 bg-slate-50">
                        <div class="text-[10px] uppercase text-slate-500 font-bold">Total Nilai Transaksi</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1.5 tabular-nums">Rp {{ number_format($totalTransactionValue, 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500 mt-1">{{ $totalShipments }} Pengiriman &bull; {{ $totalKoli }} Koli</div>
                    </div>
                    <div class="border border-slate-300 rounded-lg p-3 bg-slate-50">
                        <div class="text-[10px] uppercase text-slate-500 font-bold">Total Tagihan Invoice</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-1.5 tabular-nums">Rp {{ number_format($totalInvoiceBilled, 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500 mt-1">Total tercatat di tagihan</div>
                    </div>
                    <div class="border border-slate-300 rounded-lg p-3 bg-slate-50">
                        <div class="text-[10px] uppercase text-slate-500 font-bold">Total Lunas (Paid)</div>
                        <div class="text-sm font-extrabold text-emerald-700 mt-1.5 tabular-nums">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500 mt-1">Sudah dibayarkan</div>
                    </div>
                    <div class="border border-slate-300 rounded-lg p-3 bg-slate-50">
                        <div class="text-[10px] uppercase text-slate-500 font-bold">Belum Lunas &amp; Selisih</div>
                        <div class="text-sm font-extrabold text-rose-700 mt-1.5 tabular-nums">Rp {{ number_format($totalUnpaid, 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500 mt-1">Selisih: Rp {{ number_format($selisih, 0, ',', '.') }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-[11px]">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 uppercase text-[10px]">
                                <th class="border border-slate-300 py-2 px-2.5 text-center">No</th>
                                <th class="border border-slate-300 py-2 px-2.5">No. Resi</th>
                                <th class="border border-slate-300 py-2 px-2.5">Tanggal</th>
                                <th class="border border-slate-300 py-2 px-2.5">Pelanggan</th>
                                <th class="border border-slate-300 py-2 px-2.5">Moda</th>
                                <th class="border border-slate-300 py-2 px-2.5 text-right">Nilai Transaksi</th>
                                <th class="border border-slate-300 py-2 px-2.5 text-right">Tagihan Invoice</th>
                                <th class="border border-slate-300 py-2 px-2.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($shipments as $i => $s)
                                <tr>
                                    <td class="border border-slate-300 py-1.5 px-2.5 text-center">{{ $i + 1 }}</td>
                                    <td class="border border-slate-300 py-1.5 px-2.5 font-bold text-slate-900">{{ $s->no_resi }}</td>
                                    <td class="border border-slate-300 py-1.5 px-2.5">{{ $s->created_at?->format('d/m/Y') }}</td>
                                    <td class="border border-slate-300 py-1.5 px-2.5">{{ $s->pengirim_nama }}</td>
                                    <td class="border border-slate-300 py-1.5 px-2.5">{{ $s->moda_layanan }}</td>
                                    <td class="border border-slate-300 py-1.5 px-2.5 text-right tabular-nums">Rp {{ number_format($s->total_tarif, 0, ',', '.') }}</td>
                                    <td class="border border-slate-300 py-1.5 px-2.5 text-right tabular-nums">
                                        {{ $s->payment ? 'Rp ' . number_format($s->payment->jumlah, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="border border-slate-300 py-1.5 px-2.5 text-center font-semibold">
                                        {{ $s->payment ? $s->payment->status_pembayaran : 'Unbilled' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="border border-slate-300 py-4 text-center text-slate-400">Tidak ada data transaksi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Update Status Pembayaran & Upload Bukti Pembayaran -->
    <div x-show="showPaymentModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="showPaymentModal = false">
        <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200"
             @click.outside="showPaymentModal = false">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-slate-50/80">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Update Status &amp; Bukti Pembayaran</h3>
                    <p class="text-[11px] text-slate-500" x-text="activePayment ? (activePayment.no_resi + ' • ' + activePayment.no_invoice) : ''"></p>
                </div>
                <button type="button" @click="showPaymentModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="activePayment ? activePayment.action_url : '#'"
                  method="POST"
                  enctype="multipart/form-data"
                  class="p-6 space-y-4 text-xs">
                @csrf

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pelanggan:</span>
                        <span class="font-bold text-slate-800" x-text="activePayment ? activePayment.pengirim : '-'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Tagihan Invoice:</span>
                        <span class="font-bold text-slate-900 tabular-nums" x-text="activePayment ? activePayment.jumlah_formatted : '-'"></span>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Pembayaran *</label>
                    <select name="status_pembayaran"
                            x-model="activePayment && activePayment.status"
                            class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="Paid">Paid (Lunas)</option>
                        <option value="Unpaid">Unpaid (Belum Lunas)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Upload Bukti Pembayaran (Opsional)</label>
                    <div class="p-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70">
                        <input type="file"
                               name="bukti_pembayaran"
                               accept="image/*,.pdf"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-bold file:bg-white file:text-slate-800 hover:file:bg-slate-100 cursor-pointer">
                        <p class="text-[10px] text-slate-400 mt-1.5">Format: JPG, PNG, WEBP, atau PDF (maks. 5MB).</p>
                    </div>
                </div>

                <template x-if="activePayment && activePayment.bukti_url">
                    <div class="p-3 rounded-xl bg-sky-50 border border-sky-200 flex items-center justify-between">
                        <span class="text-sky-800 font-semibold">Bukti pembayaran sudah terunggah</span>
                        <a :href="activePayment.bukti_url" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold text-[11px]">
                            <i data-lucide="external-link" class="w-3 h-3"></i>
                            Lihat Bukti
                        </a>
                    </div>
                </template>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showPaymentModal = false" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
