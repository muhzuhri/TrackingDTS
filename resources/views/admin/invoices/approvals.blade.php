@extends('layouts.dashboard')

@section('title', 'Verifikasi Dokumen Commercial Invoice - Admin')

@section('content')
<div class="space-y-6">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Verifikasi & Review Penerbitan Invoice Komersial</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Setiap dokumen Commercial Invoice yang diinput oleh CS harus diverifikasi kelengkapan entitas penagihan (Bill To) & DPP/PPN sebelum diteruskan ke General Manager.
            </p>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-2.5 shadow-2xs">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold text-emerald-900">Berhasil</p>
                <p class="text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Menunggu Review Admin</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ $pendingAdminCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Perlu pemeriksaan Admin Ops</p>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Menunggu Manager</p>
                    <p class="text-2xl font-bold text-blue-600 mt-1 tabular-nums">{{ $pendingManagerCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Sudah diteruskan ke GM</p>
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
            <p class="text-[11px] text-slate-400 mt-2">Resmi dapat dicetak / unduh</p>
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
            <p class="text-[11px] text-slate-400 mt-2">Ditolak admin / manager</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Tabs Status -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
            <a href="{{ route('dashboard.admin.invoice-approvals', ['status' => 'pending_admin', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'pending_admin' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Perlu Review Admin</span>
                @if($pendingAdminCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'pending_admin' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $pendingAdminCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.admin.invoice-approvals', ['status' => 'pending_manager', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'pending_manager' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Menunggu Manager ({{ $pendingManagerCount }})
            </a>
            <a href="{{ route('dashboard.admin.invoice-approvals', ['status' => 'approved', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'approved' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Disetujui ({{ $approvedCount }})
            </a>
            <a href="{{ route('dashboard.admin.invoice-approvals', ['status' => 'all', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'all' ? 'bg-slate-800 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('dashboard.admin.invoice-approvals') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari Resi / Pengirim / Bill To..."
                       class="w-full pl-9 pr-3.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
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
                        <th class="py-3 px-4">No. Resi & Tanggal</th>
                        <th class="py-3 px-4">Ditagihkan Kepada (Bill To)</th>
                        <th class="py-3 px-4">Rincian Nominal Tagihan</th>
                        <th class="py-3 px-4 text-center">Status Dokumen Invoice</th>
                        <th class="py-3 px-4 text-center">Aksi / Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $sh)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-bold text-slate-900 block text-xs">{{ $sh->no_resi }}</span>
                                <span class="text-[11px] text-slate-400">{{ $sh->created_at->format('d M Y, H:i') }} WIB</span>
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
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded uppercase
                                            {{ $billToType === 'vendor' ? 'bg-amber-100 text-amber-800' : ($billToType === 'penerima' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800') }}">
                                            BILL TO: {{ strtoupper($billToType) }}
                                        </span>
                                    </div>
                                    <p class="font-bold text-slate-800 text-xs">{{ $billTargetName }}</p>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-900 text-xs block">Rp {{ number_format($sh->total_tarif, 0, ',', '.') }}</span>
                                <span class="text-[11px] text-slate-500">DPP: Rp {{ number_format($sh->dpp ?? 0, 0, ',', '.') }} | PPN: Rp {{ number_format($sh->ppn ?? 0, 0, ',', '.') }}</span>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($sh->invoice_status === 'pending_admin')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu Review Admin
                                    </span>
                                @elseif($sh->invoice_status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 text-blue-600"></i>
                                        Menunggu Persetujuan GM
                                    </span>
                                @elseif($sh->invoice_status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        Disetujui (Siap Cetak)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                                        Ditolak / Revisi
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <!-- Pratinjau Draft Invoice -->
                                    @if($sh->invoice_bill_to === 'vendor')
                                        <a href="{{ route('print.invoice', $sh->id) }}?bill_to=vendor" target="_blank"
                                           title="Pratinjau Invoice Vendor"
                                           aria-label="Pratinjau Invoice Vendor"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg transition-colors">
                                            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                                        </a>
                                    @elseif($sh->is_vendor)
                                        <a href="{{ route('print.invoice', $sh->id) }}?bill_to={{ $sh->invoice_bill_to === 'penerima' ? 'penerima' : 'pengirim' }}" target="_blank"
                                           title="Pratinjau Invoice Klien"
                                           aria-label="Pratinjau Invoice Klien"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        <a href="{{ route('print.invoice', $sh->id) }}?bill_to=vendor" target="_blank"
                                           title="Pratinjau Invoice Vendor"
                                           aria-label="Pratinjau Invoice Vendor"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg transition-colors">
                                            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('print.invoice', $sh->id) }}" target="_blank"
                                           title="Pratinjau Draft Invoice"
                                           aria-label="Pratinjau Draft Invoice"
                                           class="w-8 h-8 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                    @endif

                                    @if($sh->invoice_status === 'pending_admin')
                                        <!-- Tombol Teruskan ke Manager -->
                                        <form action="{{ route('dashboard.admin.invoice-approvals.forward', $sh->id) }}" method="POST" onsubmit="return confirm('Verifikasi invoice ini dan teruskan ke General Manager untuk persetujuan akhir?')" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    title="Kirim ke Manager"
                                                    aria-label="Kirim ke Manager"
                                                    class="w-8 h-8 inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg shadow-2xs transition-colors cursor-pointer">
                                                <i data-lucide="send" class="w-4 h-4"></i>
                                            </button>
                                        </form>

                                        <!-- Tombol Tolak Invoice -->
                                        <form action="{{ route('dashboard.admin.invoice-approvals.reject', $sh->id) }}" method="POST" onsubmit="var note = prompt('Masukkan alasan penolakan/revisi invoice ini:'); if(!note) return false; this.notes.value = note; return true;" class="inline">
                                            @csrf
                                            <input type="hidden" name="notes" value="">
                                            <button type="submit"
                                                    title="Tolak Invoice"
                                                    aria-label="Tolak Invoice"
                                                    class="w-8 h-8 inline-flex items-center justify-center bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 rounded-lg transition-colors cursor-pointer">
                                                <i data-lucide="x" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <i data-lucide="file-text" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p class="font-medium text-slate-600">Tidak ada dokumen invoice dalam antrean</p>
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
@endsection
