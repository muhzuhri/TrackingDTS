@extends('layouts.dashboard')

@section('title', 'Laporan Transaksi & Penagihan - General Manager DTS')
@section('page_title', 'Laporan Total Transaksi & Penagihan')
@section('page_subtitle', 'Rekapitulasi menyeluruh nilai transaksi pengiriman, total penagihan invoice, status pelunasan, dan ekspor PDF')

@section('content')
<div class="space-y-6">

    <!-- Filter & Tombol Download PDF -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <form method="GET" action="{{ route('dashboard.manager.financial-report') }}" class="flex flex-wrap items-end gap-3">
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
            @if($startDate || $endDate)
                <a href="{{ route('dashboard.manager.financial-report') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">
                    Reset
                </a>
            @endif
        </form>

        <a href="{{ route('dashboard.manager.financial-report.pdf', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
           target="_blank"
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
