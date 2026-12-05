@extends('layouts.dashboard')

@section('title', 'Keuangan & Validasi Pembayaran - Admin DTS')
@section('page_title', 'Keuangan & Validasi Tagihan Ekspedisi')
@section('page_subtitle', 'Pencocokan tagihan ongkos angkut, status pelunasan invoice & verifikasi rilis kargo')

@section('content')
<div class="space-y-6">

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-start gap-3 shadow-2xs">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-xs font-bold text-emerald-900">Operasi Berhasil</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- 3 KPI Cards Keuangan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- 1. Total Tagihan Lunas (Paid) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tagihan Lunas (Paid)</span>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($financeStats['paid_sum'], 0, ',', '.') }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Total {{ $financeStats['paid_count'] }} invoice sudah diselesaikan</p>
        </div>

        <!-- 2. Total Tagihan Belum Lunas (Unpaid) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Belum Lunas (Unpaid)</span>
                <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($financeStats['unpaid_sum'], 0, ',', '.') }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Total {{ $financeStats['unpaid_count'] }} invoice menunggu pembayaran</p>
        </div>

        <!-- 3. Total Keseluruhan Tagihan -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Omzet Ekspedisi</span>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($financeStats['total_sum'], 0, ',', '.') }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Akumulasi {{ $financeStats['total_count'] }} transaksi kargo DTS</p>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <form method="GET" action="{{ route(request()->routeIs('dashboard.manager.*') ? 'dashboard.manager.finance' : 'dashboard.admin.finance') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari no. invoice, resi, pengirim..."
                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>

            <div>
                <select name="status_pembayaran" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    <option value="">Semua Status Pembayaran</option>
                    <option value="Paid" {{ request('status_pembayaran') == 'Paid' ? 'selected' : '' }}>Paid (Lunas)</option>
                    <option value="Unpaid" {{ request('status_pembayaran') == 'Unpaid' ? 'selected' : '' }}>Unpaid (Belum Lunas)</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs">
                    Filter
                </button>
                <a href="{{ route(request()->routeIs('dashboard.manager.*') ? 'dashboard.manager.finance' : 'dashboard.admin.finance') }}" class="px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Table Invoices -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-900">Daftar Tagihan & Status Pembayaran</h3>
            <p class="text-xs text-slate-500">Validasi pembayaran sebelum armada menyerahkan Delivery Order (DO) kepada konsinyee.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">No. Invoice & Tanggal</th>
                        <th scope="col" class="py-3 px-4">No. Resi & Shipper</th>
                        <th scope="col" class="py-3 px-4">Total Tagihan</th>
                        <th scope="col" class="py-3 px-4">Metode Bayar</th>
                        <th scope="col" class="py-3 px-4">Status Pembayaran</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($payments as $payment)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- No. Invoice & Tanggal -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900 tabular-nums">{{ $payment->no_invoice }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $payment->created_at->format('d M Y') }}</span>
                            </td>

                            <!-- No. Resi & Shipper -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-800 tabular-nums">{{ optional($payment->shipment)->no_resi ?? '-' }}</span>
                                <span class="block text-[10px] text-slate-500 truncate max-w-[200px]">
                                    {{ optional($payment->shipment)->pengirim_nama }} &rarr; {{ optional($payment->shipment)->penerima_nama }}
                                </span>
                            </td>

                            <!-- Total Tagihan -->
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono text-slate-900">
                                <span class="font-bold block">Rp {{ number_format($payment->total_tagihan, 0, ',', '.') }}</span>
                                @php
                                    $isDpMethod = str_contains(strtolower($payment->metode_pembayaran ?? ''), 'dp') || ((float) ($payment->dp_amount ?? 0) > 0);
                                    $dpVal = (float) ($payment->dp_amount ?? 0);
                                    $sisaVal = max(0, (float) $payment->total_tagihan - $dpVal);
                                @endphp
                                @if($isDpMethod)
                                    <span class="block text-[10px] font-sans font-semibold text-amber-700">
                                        DP Diterima: Rp {{ number_format($dpVal, 0, ',', '.') }}
                                    </span>
                                    <span class="block text-[10px] font-sans text-slate-500">
                                        Sisa: Rp {{ number_format($sisaVal, 0, ',', '.') }}
                                    </span>
                                @endif
                            </td>

                            <!-- Metode Bayar -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold text-slate-700">{{ $payment->metode_pembayaran ?? 'Transfer Bank BCA' }}</span>
                                @if($payment->tanggal_pembayaran)
                                    <span class="block text-[10px] text-emerald-600">
                                        Tgl: {{ \Carbon\Carbon::parse($payment->tanggal_pembayaran)->format('d/m/Y H:i') }}
                                    </span>
                                @endif
                            </td>

                            <!-- Status Pembayaran -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($payment->status_pembayaran === 'Paid')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3 h-3"></i>
                                        Paid (Lunas)
                                    </span>
                                @elseif($payment->status_pembayaran === 'DP')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        DP (Sebagian)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                        Unpaid (Belum Lunas)
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi Manajemen -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($isDpMethod)
                                        <!-- Update DP Modal Trigger -->
                                        <div x-data="{ dpOpen: false }" class="inline">
                                            <button type="button"
                                                    @click="dpOpen = true"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 transition-colors shadow-2xs cursor-pointer"
                                                    title="Input / Update Pembayaran DP">
                                                <i data-lucide="edit-3" class="w-3 h-3"></i>
                                                Update DP
                                            </button>

                                            <div x-show="dpOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs text-left whitespace-normal">
                                                <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="dpOpen = false">
                                                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                                        <div>
                                                            <h4 class="text-sm font-bold text-slate-900">Update Pembayaran DP</h4>
                                                            <p class="text-[11px] text-slate-500">{{ $payment->no_invoice }} &bull; Total: Rp {{ number_format($payment->total_tagihan, 0, ',', '.') }}</p>
                                                        </div>
                                                        <button type="button" @click="dpOpen = false" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                                                            <i data-lucide="x" class="w-4 h-4"></i>
                                                        </button>
                                                    </div>
                                                    <form action="{{ route(request()->routeIs('dashboard.manager.*') ? 'dashboard.manager.finance.updateStatus' : 'dashboard.admin.finance.updateStatus', $payment->id) }}" method="POST" class="space-y-3">
                                                        @csrf
                                                        @method('PUT')
                                                        <div>
                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Diterima (Rp)</label>
                                                            <input type="number" name="dp_amount" step="1000" min="0" max="{{ (float) $payment->total_tagihan }}" value="{{ (float) ($payment->dp_amount ?? 0) }}" required
                                                                   class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                                                            <p class="text-[10px] text-slate-400 mt-1">Jika nominal &ge; total tagihan, status otomatis menjadi Paid (Lunas).</p>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Pembayaran</label>
                                                            <input type="datetime-local" name="tanggal_pembayaran" value="{{ $payment->tanggal_pembayaran ? \Carbon\Carbon::parse($payment->tanggal_pembayaran)->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i') }}" required
                                                                   class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                                                        </div>
                                                        <div class="flex justify-end gap-2 pt-2">
                                                            <button type="button" @click="dpOpen = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                                                            <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-lg">Simpan DP</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <!-- Toggle Paid / Unpaid Button (Cash & Payment Term) -->
                                        <form action="{{ route(request()->routeIs('dashboard.manager.*') ? 'dashboard.manager.finance.updateStatus' : 'dashboard.admin.finance.updateStatus', $payment->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PUT')
                                        @if($payment->status_pembayaran === 'Paid')
                                            <button type="submit"
                                                    onclick="return confirm('Tandai tagihan {{ $payment->no_invoice }} sebagai Unpaid?');"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200 transition-colors shadow-2xs"
                                                    title="Batalkan Lunas (Set Unpaid)">
                                                <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                                Set Unpaid
                                            </button>
                                        @else
                                            <button type="submit"
                                                    onclick="return confirm('Konfirmasi bahwa tagihan {{ $payment->no_invoice }} telah LUNAS diterima?');"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition-colors shadow-2xs"
                                                    title="Konfirmasi Lunas">
                                                <i data-lucide="check" class="w-3 h-3"></i>
                                                Set Paid
                                            </button>
                                        @endif
                                    </form>
                                    @endif

                                    <!-- Print Invoice -->
                                    @if($payment->shipment_id)
                                        <a href="{{ route('print.invoice', $payment->shipment_id) }}"
                                           target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition-colors shadow-2xs"
                                           title="Cetak Invoice">
                                            <i data-lucide="printer" class="w-3 h-3"></i>
                                            Cetak
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                <i data-lucide="receipt" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                Tidak ditemukan data invoice yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $payments->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
