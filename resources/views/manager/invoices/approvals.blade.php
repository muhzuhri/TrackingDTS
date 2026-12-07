@extends('layouts.dashboard')

@section('title', 'Persetujuan Dokumen Commercial Invoice - General Manager')

@section('content')
<div class="space-y-6">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <span>General Manager</span>
                <span>/</span>
                <span class="text-slate-800 font-medium">Persetujuan Invoice</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Persetujuan Akhir Penerbitan Invoice Komersial</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Tinjau dan berikan persetujuan akhir penerbitan dokumen tagihan Commercial Invoice yang telah diverifikasi oleh Admin Operasional sebelum resmi dicetak/diunduh.
            </p>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-2.5 shadow-2xs">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold text-emerald-900">Persetujuan Berhasil</p>
                <p class="text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs sm:text-sm flex items-start gap-2.5 shadow-2xs">
            <i data-lucide="info" class="w-5 h-5 text-blue-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold text-blue-900">Informasi</p>
                <p class="text-blue-700 mt-0.5">{{ session('info') }}</p>
            </div>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Menunggu Persetujuan GM</p>
                    <p class="text-2xl font-bold text-blue-600 mt-1 tabular-nums">{{ $pendingManagerCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Diverifikasi Admin & menunggu GM</p>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Invoice Disetujui (Terbit)</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">{{ $approvedCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-check" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Resmi dapat dicetak / diunduh</p>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Perlu Revisi / Ditolak</p>
                    <p class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ $rejectedCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-octagon" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Ditolak GM / memerlukan revisi CS</p>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Seluruh Invoice</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">{{ $totalCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Arsip & rekam jejak invoice</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Tabs Status -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
            <a href="{{ route('dashboard.manager.invoice-approvals', ['status' => 'pending_manager', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'pending_manager' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Perlu Persetujuan GM</span>
                @if($pendingManagerCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'pending_manager' ? 'bg-white text-blue-700' : 'bg-blue-100 text-blue-800' }}">
                        {{ $pendingManagerCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.manager.invoice-approvals', ['status' => 'approved', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'approved' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Disetujui ({{ $approvedCount }})
            </a>
            <a href="{{ route('dashboard.manager.invoice-approvals', ['status' => 'rejected', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'rejected' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Ditolak ({{ $rejectedCount }})
            </a>
            <a href="{{ route('dashboard.manager.invoice-approvals', ['status' => 'all', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'all' ? 'bg-slate-800 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('dashboard.manager.invoice-approvals') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari Resi / Pengirim / Bill To..."
                       class="w-full pl-9 pr-3.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
            </div>
            <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    <!-- Tabel Data Pengiriman & Status Invoice -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">No. Resi & Info Booking</th>
                        <th class="py-3 px-4">Ditagihkan Kepada (Bill To)</th>
                        <th class="py-3 px-4">Nominal Tagihan & Pajak</th>
                        <th class="py-3 px-4 text-center">Status Invoice</th>
                        <th class="py-3 px-4 text-center">Tindakan General Manager</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $sh)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-bold text-slate-900 block text-xs">{{ $sh->no_resi }}</span>
                            </td>

                            <td class="py-3.5 px-4">
                                @php
                                    $billToType = $sh->invoice_bill_to ?? ($sh->is_vendor ? 'vendor' : 'pengirim');
                                    $billTargetName = match($billToType) {
                                        'vendor' => $sh->vendor_nama ?: 'Vendor Tidak Diketahui',
                                        'penerima' => $sh->penerima_nama,
                                        default => $sh->pengirim_nama,
                                    };
                                @endphp
                                <div class="space-y-1 max-w-[210px]">
                                    <div class="flex items-center gap-1.5">
                                        
                                    </div>
                                    <p class="font-bold text-slate-800 text-xs truncate" title="{{ $billTargetName }}">{{ $billTargetName }}</p>
                                    <p class="text-[11px] text-slate-500 truncate" title="{{ $sh->pengirim_nama }} &rarr; {{ $sh->penerima_nama }}">{{ $sh->pengirim_nama }} &rarr; {{ $sh->penerima_nama }}</p>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900 text-xs block tabular-nums">Rp {{ number_format($sh->total_tarif, 0, ',', '.') }}</span>
                                <span class="text-[11px] text-slate-500 tabular-nums">DPP: Rp {{ number_format($sh->dpp ?? 0, 0, ',', '.') }} </span>
                            </td>

                            

                            <td class="py-3.5 px-4 text-center">
                                @if($sh->invoice_status === 'pending_admin')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Review Admin Ops
                                    </span>
                                @elseif($sh->invoice_status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 text-blue-600"></i>
                                        Menunggu GM
                                    </span>
                                @elseif($sh->invoice_status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        Resmi Disetujui
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                                        Ditolak
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <script>window.dtsShipments = window.dtsShipments || {}; window.dtsShipments[{{ $sh->id }}] = {!! json_encode($sh, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};</script>
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <!-- Detail Informasi Lengkap -->
                                    <button type="button"
                                            @click="window.openDtsModal('detail', window.dtsShipments[{{ $sh->id }}])"
                                            title="Detail Informasi Lengkap"
                                            aria-label="Detail Informasi Lengkap"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition-colors cursor-pointer">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <!-- Pratinjau Draft Invoice -->
                                    @if($sh->invoice_bill_to === 'vendor')
                                        <a href="{{ route('print.invoice', $sh->id) }}?bill_to=vendor" target="_blank"
                                           class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-colors"
                                           title="Pratinjau Invoice Vendor">
                                            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                                        </a>
                                    @elseif($sh->is_vendor)
                                        <a href="{{ route('print.invoice', $sh->id) }}?bill_to={{ $sh->invoice_bill_to === 'penerima' ? 'penerima' : 'pengirim' }}" target="_blank"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors"
                                           title="Pratinjau Draft Klien"
                                           aria-label="Pratinjau Draft Klien">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        </a>
                                        <a href="{{ route('print.invoice', $sh->id) }}?bill_to=vendor" target="_blank"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg transition-colors"
                                           title="Pratinjau Draft Vendor"
                                           aria-label="Pratinjau Draft Vendor">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('print.invoice', $sh->id) }}" target="_blank"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors"
                                           title="Buka Pratinjau Draft"
                                           aria-label="Buka Pratinjau Draft">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif

                                    @if($sh->invoice_status === 'pending_manager')
                                        <!-- Tombol Setujui Invoice oleh GM -->
                                        <form action="{{ route('dashboard.manager.invoice-approvals.approve', $sh->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyetujui penerbitan Commercial Invoice ini secara resmi?')">
                                            @csrf
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                <span>Setujui</span>
                                            </button>
                                        </form>

                                        <!-- Tombol Tolak Invoice oleh GM -->
                                        <form action="{{ route('dashboard.manager.invoice-approvals.reject', $sh->id) }}" method="POST" onsubmit="var note = prompt('Masukkan alasan penolakan / catatan revisi untuk CS:'); if(!note) return false; this.notes.value = note; return true;">
                                            @csrf
                                            <input type="hidden" name="notes" value="">
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                <span>Tolak</span>
                                            </button>
                                        </form>
                                    @elseif($sh->invoice_status === 'approved')
                                        <a href="{{ route('print.invoice', $sh->id) }}" target="_blank"
                                           title="Cetak Invoice Resmi"
                                           aria-label="Cetak Invoice Resmi"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-300 rounded-lg transition-colors">
                                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i data-lucide="file-check" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p class="font-medium text-slate-600">Tidak ada pengajuan invoice yang memerlukan persetujuan saat ini</p>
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

</div>
@include('partials.modal-pengiriman')
@endsection
