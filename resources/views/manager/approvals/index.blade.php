@extends('layouts.dashboard')

@section('title', 'Persetujuan Perubahan Data - General Manager')
@section('page_title', 'Pusat Persetujuan Perubahan Data (Final Approval)')
@section('page_subtitle', 'Tinjau perbandingan data lama vs usulan baru, verifikasi catatan admin & CS, lalu putuskan persetujuan eksekutif')

@section('content')
<div class="space-y-6" x-data="{ 
    reviewModalOpen: false, 
    rejectModalOpen: false,
    selectedApproval: null,
    managerNote: '',
    openReviewModal(item) {
        this.selectedApproval = item;
        this.managerNote = '';
        this.reviewModalOpen = true;
    },
    openRejectModal(item) {
        this.selectedApproval = item;
        this.managerNote = '';
        this.rejectModalOpen = true;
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

                            <!-- Pesan Asli CS -->
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="text-[10px] font-bold text-slate-500">CS: {{ optional($ap->requester)->name ?? 'Sarah Amanda' }}</span>
                                    @if($ap->cs_request_type === 'delete')
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-100 text-rose-800">Hapus</span>
                                    @else
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800">Revisi</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-800 italic bg-slate-50 p-2 rounded-lg border border-slate-200">
                                    "{{ $ap->cs_message }}"
                                </p>
                            </td>

                            <!-- Catatan Verifikasi Admin -->
                            <td class="py-3.5 px-4 max-w-xs">
                                @if($ap->admin_notes)
                                    <span class="text-[10px] font-bold text-slate-500 block mb-1">Admin: {{ optional($ap->reviewer)->name ?? 'Dimas Pratama' }}</span>
                                    <p class="text-xs text-slate-700 bg-slate-50 p-2 rounded-lg border border-slate-200">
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

                            <!-- Tindakan Eksekutif -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($ap->status === 'pending_manager')
                                    <button type="button"
                                            @click="openReviewModal({{ json_encode($ap) }})"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors">
                                        <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                        <span>Tinjau & Putuskan</span>
                                    </button>
                                @else
                                    <button type="button"
                                            @click="openReviewModal({{ json_encode($ap) }})"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>Lihat Riwayat</span>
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

    <!-- Modal Tinjau & Putuskan Persetujuan (Perbandingan Data Lama vs Usulan Baru) -->
    <div x-show="reviewModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 sm:p-8 space-y-5 shadow-xl border border-slate-200 my-8"
             @click.outside="reviewModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tinjauan Persetujuan Eksekutif General Manager</h3>
                        <p class="text-xs text-slate-500" x-text="'Tiket #CR-' + (selectedApproval ? String(selectedApproval.id).padStart(4, '0') : '') + ' | Resi: ' + (selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.no_resi : '')"></p>
                    </div>
                </div>
                <button type="button" @click="reviewModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Box Catatan CS & Admin Berdampingan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <!-- CS Request -->
                <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-amber-950 space-y-1">
                    <span class="font-bold text-[10px] uppercase text-amber-800 block">Pesan Permohonan dari CS:</span>
                    <p class="italic leading-relaxed font-medium" x-text="'&ldquo;' + (selectedApproval ? selectedApproval.cs_message : '') + '&rdquo;'"></p>
                    <span class="text-[10px] text-amber-700 block pt-1" x-text="'Pemohon: ' + (selectedApproval && selectedApproval.requester ? selectedApproval.requester.name : 'CS')"></span>
                </div>

                <!-- Admin Notes -->
                <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-indigo-950 space-y-1">
                    <span class="font-bold text-[10px] uppercase text-indigo-800 block">Catatan Verifikasi Admin:</span>
                    <p class="leading-relaxed font-medium" x-text="selectedApproval && selectedApproval.admin_notes ? selectedApproval.admin_notes : 'Belum ada catatan admin.'"></p>
                    <span class="text-[10px] text-indigo-700 block pt-1" x-text="'Pemeriksa: ' + (selectedApproval && selectedApproval.reviewer ? selectedApproval.reviewer.name : 'Admin')"></span>
                </div>
            </div>

            <!-- Tabel Perbandingan Data Lama vs Usulan Baru (Khusus Tipe UPDATE) -->
            <template x-if="selectedApproval && selectedApproval.cs_request_type === 'update'">
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800 uppercase tracking-wider">Tabel Perbandingan Data Saat Ini vs Usulan Perubahan:</span>
                        <span class="text-slate-400 text-[11px]">Audit Berjenjang</span>
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 border-b border-slate-200 text-slate-700 font-bold uppercase text-[10px]">
                                <tr>
                                    <th class="py-2.5 px-3 w-1/3">Parameter Kargo</th>
                                    <th class="py-2.5 px-3 w-1/3 text-slate-600 bg-slate-50">Data Saat Ini (Database)</th>
                                    <th class="py-2.5 px-3 w-1/3 text-emerald-800 bg-emerald-50/50">Usulan Perubahan Baru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                <!-- Total Tarif -->
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">Total Tarif Tagihan</td>
                                    <td class="py-2.5 px-3 font-mono text-slate-700 bg-slate-50/50" x-text="selectedApproval && selectedApproval.shipment ? 'Rp ' + Number(selectedApproval.shipment.total_tarif).toLocaleString('id-ID') : '-'"></td>
                                    <td class="py-2.5 px-3 font-mono font-bold text-emerald-700 bg-emerald-50/20" x-text="selectedApproval && selectedApproval.proposed_data && selectedApproval.proposed_data.total_tarif ? 'Rp ' + Number(selectedApproval.proposed_data.total_tarif).toLocaleString('id-ID') : '-'"></td>
                                </tr>
                                <!-- Total Berat -->
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">Berat Gross Total (Kg)</td>
                                    <td class="py-2.5 px-3 font-mono text-slate-700 bg-slate-50/50" x-text="selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.total_berat + ' Kg' : '-'"></td>
                                    <td class="py-2.5 px-3 font-mono font-bold text-emerald-700 bg-emerald-50/20" x-text="selectedApproval && selectedApproval.proposed_data && selectedApproval.proposed_data.total_berat ? selectedApproval.proposed_data.total_berat + ' Kg' : '-'"></td>
                                </tr>
                                <!-- Total Volume -->
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">Volume Total (CBM)</td>
                                    <td class="py-2.5 px-3 font-mono text-slate-700 bg-slate-50/50" x-text="selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.total_volume + ' m³' : '-'"></td>
                                    <td class="py-2.5 px-3 font-mono font-bold text-emerald-700 bg-emerald-50/20" x-text="selectedApproval && selectedApproval.proposed_data && selectedApproval.proposed_data.total_volume ? selectedApproval.proposed_data.total_volume + ' m³' : '-'"></td>
                                </tr>
                                <!-- Shipper -->
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">Nama Shipper (Pengirim)</td>
                                    <td class="py-2.5 px-3 text-slate-700 bg-slate-50/50" x-text="selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.pengirim_nama : '-'"></td>
                                    <td class="py-2.5 px-3 font-semibold text-emerald-700 bg-emerald-50/20" x-text="selectedApproval && selectedApproval.proposed_data && selectedApproval.proposed_data.pengirim_nama ? selectedApproval.proposed_data.pengirim_nama : '-'"></td>
                                </tr>
                                <!-- Consignee -->
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">Nama Consignee (Penerima)</td>
                                    <td class="py-2.5 px-3 text-slate-700 bg-slate-50/50" x-text="selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.penerima_nama : '-'"></td>
                                    <td class="py-2.5 px-3 font-semibold text-emerald-700 bg-emerald-50/20" x-text="selectedApproval && selectedApproval.proposed_data && selectedApproval.proposed_data.penerima_nama ? selectedApproval.proposed_data.penerima_nama : '-'"></td>
                                </tr>
                                <!-- PO & Kapal -->
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">No. PO & Kapal/Voyage</td>
                                    <td class="py-2.5 px-3 text-slate-700 bg-slate-50/50" x-text="selectedApproval && selectedApproval.shipment ? (selectedApproval.shipment.no_po_pelanggan || '-') + ' / ' + (selectedApproval.shipment.nama_kapal || '-') : '-'"></td>
                                    <td class="py-2.5 px-3 font-semibold text-emerald-700 bg-emerald-50/20" x-text="selectedApproval && selectedApproval.proposed_data ? (selectedApproval.proposed_data.no_po_pelanggan || '-') + ' / ' + (selectedApproval.proposed_data.nama_kapal || '-') : '-'"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- Box Peringatan Khusus jika tipe DELETE -->
            <template x-if="selectedApproval && selectedApproval.cs_request_type === 'delete'">
                <div class="p-4 rounded-xl bg-rose-50 border-2 border-rose-300 text-rose-950 space-y-2">
                    <div class="flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600"></i>
                        <h4 class="font-bold text-sm text-rose-900">PERMOHONAN PEMBATALAN & PENGHAPUSAN KARGO PERMANEN</h4>
                    </div>
                    <p class="text-xs text-rose-800 leading-relaxed">
                        Jika Anda menyetujui tiket ini, seluruh data kargo dengan nomor resi <strong x-text="selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.no_resi : ''"></strong>, manifes muatan, dan tagihan invoice akan dihapus secara resmi dari sistem PT Dinamik Transindo Solusi.
                    </p>
                </div>
            </template>

            <!-- Formulir Keputusan Manager jika status pending_manager -->
            <template x-if="selectedApproval && selectedApproval.status === 'pending_manager'">
                <div class="space-y-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Persetujuan / Instruksi Manager (Opsional jika disetujui, Wajib jika ditolak)</label>
                        <textarea x-model="managerNote" 
                                  rows="2" 
                                  placeholder="Catatan persetujuan eksekutif atau arahan untuk operasional..." 
                                  class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600 leading-relaxed"></textarea>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <!-- Tombol Tolak -->
                        <form :action="'{{ url('dashboard/manager/approvals') }}/' + (selectedApproval ? selectedApproval.id : '') + '/reject'" 
                              method="POST" 
                              onsubmit="return confirm('Apakah Anda yakin ingin menolak pengajuan perubahan ini?');"
                              class="inline">
                            @csrf
                            <input type="hidden" name="manager_notes" :value="managerNote || 'Ditolak oleh General Manager karena data awal telah terkonfirmasi valid.'">
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-300 rounded-xl transition-colors flex items-center gap-1.5">
                                <i data-lucide="x" class="w-4 h-4"></i>
                                <span>Tolak Pengajuan</span>
                            </button>
                        </form>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">
                                Batal
                            </button>

                            <!-- Tombol Setujui & Terapkan -->
                            <form :action="'{{ url('dashboard/manager/approvals') }}/' + (selectedApproval ? selectedApproval.id : '') + '/approve'" 
                                  method="POST"
                                  onsubmit="return confirm('Apakah Anda yakin menyetujui dan mengeksekusi perubahan data ini ke database resmi?');"
                                  class="inline">
                                @csrf
                                <input type="hidden" name="manager_notes" :value="managerNote || 'Disetujui dan diterapkan secara resmi.'">
                                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-2xs flex items-center gap-1.5">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    <span>Setujui & Terapkan Perubahan</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Tampilan jika sudah approved/rejected -->
            <template x-if="selectedApproval && selectedApproval.status !== 'pending_manager'">
                <div class="p-3.5 rounded-xl border text-xs flex items-center justify-between"
                     :class="selectedApproval.status === 'approved' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                    <div>
                        <span class="font-bold block uppercase" x-text="'Status Keputusan: ' + (selectedApproval.status === 'approved' ? 'Disetujui' : 'Ditolak')"></span>
                        <p class="mt-0.5" x-text="'Catatan Manager: ' + (selectedApproval.manager_notes || '-')"></p>
                    </div>
                    <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 text-xs font-semibold bg-white border border-slate-200 rounded-xl text-slate-700">
                        Tutup
                    </button>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection
