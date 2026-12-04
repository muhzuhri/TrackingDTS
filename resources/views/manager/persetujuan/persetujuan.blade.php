@extends('layouts.dashboard')

@section('title', 'Persetujuan Perubahan Data - General Manager')
@section('page_title', 'Pusat Persetujuan Perubahan Data (Final Approval)')
@section('page_subtitle', 'Tinjau perbandingan data lama vs usulan baru, verifikasi catatan admin & CS, lalu putuskan persetujuan eksekutif')

@section('content')
<div class="space-y-6" x-data="{ 
    reviewModalOpen: false, 
    rejectModalOpen: false,
    showBookingDetail: true,
    selectedApproval: null,
    activeBookingDetail: null,
    managerNote: '',

    getChangedFields(item) {
        if (!item || !item.changed_fields) return [];
        let cf = item.changed_fields;
        if (typeof cf === 'string') {
            try { cf = JSON.parse(cf); } catch (e) { cf = []; }
        }
        return Array.isArray(cf) ? cf : [];
    },

    normalizeItem(item) {
        if (!item) return null;
        let cf = item.changed_fields;
        if (typeof cf === 'string') {
            try { cf = JSON.parse(cf); } catch (e) { cf = []; }
        }
        item.changed_fields = Array.isArray(cf) ? cf : [];
        return item;
    },

    openReviewModal(rawItem) {
        const item = this.normalizeItem(rawItem);
        this.selectedApproval = item;
        this.activeBookingDetail = item ? item.shipment : null;
        this.showBookingDetail = true;
        this.managerNote = '';
        this.reviewModalOpen = true;
        this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
    },
    openRejectModal(rawItem) {
        const item = this.normalizeItem(rawItem);
        this.selectedApproval = item;
        this.activeBookingDetail = item ? item.shipment : null;
        this.managerNote = '';
        this.rejectModalOpen = true;
        this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
    }
}">

    <!-- Alert Sukses / Info Flash Message -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('info'))
        <div class="p-4 rounded-xl bg-slate-100 border border-slate-300 text-slate-800 text-xs flex items-center gap-2">
            <i data-lucide="info" class="w-4 h-4 text-slate-600 shrink-0"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif

    <!-- 4 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Menunggu Manager -->
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'pending_manager']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'pending_manager' ? 'border-rose-400 ring-2 ring-rose-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Perlu Keputusan Manager</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $pendingManagerCount }}</span>
                <span class="text-[11px] font-bold text-rose-700">Menunggu Approval</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Siap ditinjau & diputuskan final</p>
        </a>

        <!-- Menunggu Verifikasi Admin -->
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'pending_admin']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'pending_admin' ? 'border-amber-400 ring-2 ring-amber-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Di Tahap Admin</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $pendingAdminCount }}</span>
                <span class="text-[11px] font-bold text-amber-700">Penyusunan Draft</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Admin sedang memverifikasi pesan CS</p>
        </a>

        <!-- Disetujui -->
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'approved']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Telah Disetujui</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $approvedCount }}</span>
                <span class="text-[11px] font-bold text-emerald-700">Berhasil Dieksekusi</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Perubahan diterapkan ke database</p>
        </a>

        <!-- Ditolak -->
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'rejected']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'rejected' ? 'border-slate-400 ring-2 ring-slate-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Telah Ditolak</span>
                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $rejectedCount }}</span>
                <span class="text-[11px] font-bold text-slate-700">Pengajuan Batal</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Data awal kargo dipertahankan</p>
        </a>
    </div>

    <!-- Filter Tab Bar -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-3 text-xs overflow-x-auto">
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'all']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Semua Permohonan ({{ $approvals->total() }})
        </a>
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'pending_manager']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors flex items-center gap-1.5 {{ $status === 'pending_manager' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Perlu Keputusan Manager</span>
            @if($pendingManagerCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $status === 'pending_manager' ? 'bg-rose-800 text-rose-100' : 'bg-rose-100 text-rose-800' }}">
                    {{ $pendingManagerCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'pending_admin']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors flex items-center gap-1.5 {{ $status === 'pending_admin' ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Menunggu Draft Admin</span>
            @if($pendingAdminCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $status === 'pending_admin' ? 'bg-amber-800 text-amber-100' : 'bg-amber-100 text-amber-800' }}">
                    {{ $pendingAdminCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'approved']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'approved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Disetujui ({{ $approvedCount }})
        </a>
        <a href="{{ route('dashboard.manager.approvals', ['status' => 'rejected']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'rejected' ? 'bg-slate-700 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Ditolak ({{ $rejectedCount }})
        </a>
    </div>

    <!-- Tabel Permohonan Persetujuan -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3.5 px-4">Tiket & No. Resi</th>
                        <th scope="col" class="py-3.5 px-4">Pesan Asli CS</th>
                        <th scope="col" class="py-3.5 px-4">Catatan Verifikasi Admin</th>
                        <th scope="col" class="py-3.5 px-4">Ringkasan Perubahan</th>
                        <th scope="col" class="py-3.5 px-4">Status Keputusan</th>
                        <th scope="col" class="py-3.5 px-4 text-center">Tindakan Eksekutif</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($approvals as $ap)
                        <tr class="hover:bg-slate-50/70 transition-colors {{ $ap->status === 'pending_manager' ? 'bg-rose-50/20' : '' }}">
                            <!-- Tiket & Resi -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="text-[10px] font-mono text-slate-400 block">#CR-{{ str_pad($ap->id, 4, '0', STR_PAD_LEFT) }}</span>
                                @if($ap->shipment)
                                    <span class="font-extrabold text-slate-900 tabular-nums">{{ $ap->shipment->no_resi }}</span>
                                    <span class="block text-[10px] text-slate-500 font-mono">
                                        {{ $ap->shipment->pengirim_nama }} &rarr; {{ $ap->shipment->kota_tujuan }}
                                    </span>
                                @else
                                    <span class="font-bold text-rose-600 italic">Kargo Dihapus</span>
                                @endif
                            </td>

                            <!-- Pesan Asli CS (1 Baris Ellipsis) -->
                            <td class="py-3.5 px-3 max-w-[175px] xl:max-w-[205px]">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="text-[10px] font-bold text-slate-500 truncate">CS: {{ optional($ap->requester)->name ?? 'Sarah Amanda' }}</span>
                                    @if($ap->cs_request_type === 'delete')
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-100 text-rose-800 shrink-0">Hapus</span>
                                    @else
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800 shrink-0">Revisi</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-800 italic bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200 truncate" title="{{ $ap->cs_message }}">
                                    "{{ $ap->cs_message }}"
                                </p>
                            </td>

                            <!-- Catatan Verifikasi Admin (1 Baris Ellipsis) -->
                            <td class="py-3.5 px-3 max-w-[175px] xl:max-w-[205px]">
                                @if($ap->admin_notes)
                                    <span class="text-[10px] font-bold text-slate-500 block mb-1 truncate">Admin: {{ optional($ap->reviewer)->name ?? 'Dimas Pratama' }}</span>
                                    <p class="text-xs text-slate-700 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200 truncate" title="{{ $ap->admin_notes }}">
                                        {{ $ap->admin_notes }}
                                    </p>
                                @else
                                    <span class="text-[11px] text-amber-700 font-semibold italic">Belum diverifikasi Admin</span>
                                @endif
                            </td>

                            <!-- Ringkasan Perubahan -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($ap->cs_request_type === 'delete')
                                    <span class="text-xs font-bold text-rose-700 flex items-center gap-1">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Usulan Hapus Booking
                                    </span>
                                @elseif($ap->proposed_data && is_array($ap->proposed_data))
                                    <div class="text-[11px] space-y-0.5">
                                        @if(isset($ap->proposed_data['total_tarif']))
                                            <p><span class="text-slate-400">Tarif:</span> <strong class="text-slate-900 font-mono">Rp {{ number_format($ap->proposed_data['total_tarif'], 0, ',', '.') }}</strong></p>
                                        @endif
                                        @if(isset($ap->proposed_data['total_berat']))
                                            <p><span class="text-slate-400">Berat:</span> <strong class="text-slate-900 font-mono">{{ $ap->proposed_data['total_berat'] }} Kg</strong></p>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Menunggu draft</span>
                                @endif
                            </td>

                            <!-- Status Keputusan -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($ap->status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Disetujui
                                    </span>
                                @elseif($ap->status === 'rejected')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Ditolak
                                    </span>
                                @elseif($ap->status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 animate-pulse">
                                        <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i> Perlu Approval
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5"></i> Menunggu Admin
                                    </span>
                                @endif
                            </td>

                            <!-- Tindakan Eksekutif (Ikon Responsif) -->
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <script>window.dtsApprovals = window.dtsApprovals || {}; window.dtsApprovals[{{ $ap->id }}] = @json($ap);</script>
                                @if($ap->status === 'pending_manager')
                                    <button type="button"
                                            @click="openReviewModal(window.dtsApprovals[{{ $ap->id }}])"
                                            title="Tinjau & Putuskan Persetujuan"
                                            aria-label="Tinjau & Putuskan"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors">
                                        <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                    </button>
                                @else
                                    <button type="button"
                                            @click="openReviewModal(window.dtsApprovals[{{ $ap->id }}])"
                                            title="Lihat Detail Informasi & Riwayat"
                                            aria-label="Lihat Detail Informasi"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition-colors">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto text-slate-300 mb-2"></i>
                                <p class="font-medium">Tidak ada permohonan persetujuan perubahan yang cocok.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($approvals->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50/50">
                {{ $approvals->links() }}
            </div>
        @endif
    </div>

    @include('manager.persetujuan.partials.modals')
</div>
@endsection
