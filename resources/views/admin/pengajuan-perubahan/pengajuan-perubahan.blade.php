@extends('layouts.dashboard')

@section('title', 'Pengajuan Perubahan CS - Admin DTS')
@section('page_title', 'Verifikasi Pengajuan Perubahan Data')
@section('page_subtitle', 'Tinjau permohonan revisi data dan pembatalan kargo dari CS, susun draft perubahan, dan teruskan ke Manager')

@section('content')
<div class="space-y-6" x-data="{
    processModalOpen: false,
    detailModalOpen: false,
    showBookingDetail: true,
    selectedItem: null,
    activeBookingDetail: null,

    /* ── Alpine state untuk form ubah data ── */
    modaLayanan: 'Darat (Land Freight) - Min. 100 Kg',
    isVendor: false,
    withContainer: false,
    tarifFreight: 0,
    jasaDokumen: 0,
    fasilitasFtz: true,
    persenPpn: 11,
    pengirimAlamat: '',
    penerimaAlamat: '',

    get isFcl() { return this.modaLayanan === 'Laut FCL (Full Container)'; },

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

        let prev = item.previous_data;
        if (typeof prev === 'string') {
            try { prev = JSON.parse(prev); } catch (e) { prev = null; }
        }
        item.previous_data = prev && typeof prev === 'object' ? prev : null;

        let prop = item.proposed_data;
        if (typeof prop === 'string') {
            try { prop = JSON.parse(prop); } catch (e) { prop = null; }
        }
        item.proposed_data = prop && typeof prop === 'object' ? prop : null;

        return item;
    },

    openProcessModal(rawItem) {
        const item = this.normalizeItem(rawItem);
        this.selectedItem = item;
        this.activeBookingDetail = item ? item.shipment : null;
        this.showBookingDetail = true;
        this.processModalOpen = true;
        if (item && item.shipment) {
            this.modaLayanan = item.shipment.moda_layanan || 'Darat (Land Freight) - Min. 100 Kg';
            this.isVendor = !!item.shipment.is_vendor;
            this.withContainer = !!item.shipment.ukuran_kontainer || this.isFcl;
            this.tarifFreight = parseFloat(item.shipment.tarif_freight) || 0;
            this.jasaDokumen = parseFloat(item.shipment.jasa_dokumen) || 0;
            this.fasilitasFtz = !!item.shipment.fasilitas_ftz;
            this.persenPpn = parseFloat(item.shipment.persen_ppn) || 11;
            this.pengirimAlamat = item.shipment.pengirim_alamat || '';
            this.penerimaAlamat = item.shipment.penerima_alamat || '';
        } else {
            this.pengirimAlamat = '';
            this.penerimaAlamat = '';
        }
        this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
    },
    openDetailModal(rawItem) {
        const item = this.normalizeItem(rawItem);
        this.selectedItem = item;
        this.activeBookingDetail = item ? item.shipment : null;
        this.detailModalOpen = true;
        this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
    }
}">

    <!-- Alert Sukses Flash Message -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 4 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_admin']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'pending_admin' ? 'border-amber-400 ring-2 ring-amber-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Perlu Verifikasi Admin</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="inbox" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $pendingAdminCount }}</span>
                <span class="text-[11px] font-bold text-amber-700">Tiket Masuk</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Permohonan baru dari Customer Service</p>
        </a>

        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_manager']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'pending_manager' ? 'border-indigo-400 ring-2 ring-indigo-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Eskalasi ke Manager</span>
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $pendingManagerCount }}</span>
                <span class="text-[11px] font-bold text-indigo-700">Menunggu Approval</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Draft telah dikirim ke General Manager</p>
        </a>

        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'approved']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Disetujui & Diterapkan</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $approvedCount }}</span>
                <span class="text-[11px] font-bold text-emerald-700">Selesai Eksekusi</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Data kargo berhasil diperbarui resmi</p>
        </a>

        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'rejected']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'rejected' ? 'border-rose-400 ring-2 ring-rose-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Permohonan Ditolak</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $rejectedCount }}</span>
                <span class="text-[11px] font-bold text-rose-700">Ditolak Manager</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Data awal dipertahankan tanpa perubahan</p>
        </a>
    </div>

    <!-- Filter Tab Bar -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-3 text-xs overflow-x-auto">
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'all']) }}"
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Semua Pengajuan ({{ $changeRequests->total() }})
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_admin']) }}"
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors flex items-center gap-1.5 {{ $status === 'pending_admin' ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Perlu Verifikasi Admin</span>
            @if($pendingAdminCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $status === 'pending_admin' ? 'bg-amber-800 text-amber-100' : 'bg-amber-100 text-amber-800' }}">
                    {{ $pendingAdminCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_manager']) }}"
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors flex items-center gap-1.5 {{ $status === 'pending_manager' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Menunggu Manager</span>
            @if($pendingManagerCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $status === 'pending_manager' ? 'bg-indigo-800 text-indigo-100' : 'bg-indigo-100 text-indigo-800' }}">
                    {{ $pendingManagerCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'approved']) }}"
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'approved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Disetujui ({{ $approvedCount }})
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'rejected']) }}"
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'rejected' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Ditolak ({{ $rejectedCount }})
        </a>
    </div>

    <!-- Tabel Daftar Pengajuan Perubahan CS -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3.5 px-4">Tiket & No. Resi</th>
                        <th scope="col" class="py-3.5 px-4">Pengirim / Pemohon CS</th>
                        <th scope="col" class="py-3.5 px-4">Pesan Rincian dari CS</th>
                        <th scope="col" class="py-3.5 px-4">Catatan Admin & Draft</th>
                        <th scope="col" class="py-3.5 px-4">Status Alur Kerja</th>
                        <th scope="col" class="py-3.5 px-4 text-center">Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($changeRequests as $cr)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="text-[10px] font-mono text-slate-400 block">#CR-{{ str_pad($cr->id, 4, '0', STR_PAD_LEFT) }}</span>
                                @if($cr->shipment)
                                    <span class="font-extrabold text-slate-900 tabular-nums">{{ $cr->shipment->no_resi }}</span>
                                    <span class="block text-[10px] text-slate-500 font-mono">
                                        Tarif: Rp {{ number_format($cr->shipment->total_tarif, 0, ',', '.') }} | {{ number_format($cr->shipment->total_berat, 1) }} Kg
                                    </span>
                                @else
                                    <span class="font-bold text-rose-600 italic">Kargo Telah Dihapus</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-900">{{ optional($cr->requester)->name ?? 'Customer Service' }}</p>
                                <span class="text-[10px] text-slate-400 block">{{ $cr->created_at->format('d/m/Y H:i') }} WIB</span>
                                @if($cr->cs_request_type === 'delete')
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200 mt-1">
                                        Usul Pembatalan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-50 text-amber-800 border border-amber-200 mt-1">
                                        Usul Perubahan
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-3 max-w-[180px] xl:max-w-[210px]">
                                <p class="text-xs text-slate-800 font-medium bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200/80 truncate" title="{{ $cr->cs_message }}">
                                    "{{ $cr->cs_message }}"
                                </p>
                            </td>

                            <td class="py-3.5 px-3 max-w-[180px] xl:max-w-[210px]">
                                @if($cr->admin_notes)
                                    <p class="text-xs text-slate-700 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200/80 truncate" title="{{ $cr->admin_notes }}">
                                        {{ $cr->admin_notes }}
                                    </p>
                                    @if($cr->proposed_data)
                                        <span class="text-[10px] font-semibold text-indigo-700 block mt-1 truncate">
                                            &bull; Draft usulan tersimpan
                                        </span>
                                    @endif
                                @else
                                    <span class="text-[11px] text-amber-700 font-semibold flex items-center gap-1 whitespace-nowrap">
                                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0"></i>
                                        Belum diverifikasi Admin
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($cr->status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3 h-3"></i> Disetujui Manager
                                    </span>
                                @elseif($cr->status === 'rejected')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3 h-3"></i> Ditolak Manager
                                    </span>
                                @elseif($cr->status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="clock" class="w-3 h-3"></i> Menunggu Manager
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3 h-3"></i> Menunggu Admin
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <script>window.dtsCr = window.dtsCr || {}; window.dtsCr[{{ $cr->id }}] = @json($cr);</script>
                                @if($cr->status === 'pending_admin' && $cr->shipment)
                                    <button type="button"
                                            @click="openProcessModal(window.dtsCr[{{ $cr->id }}])"
                                            title="Proses & Ajukan ke Manager"
                                            aria-label="Proses & Ajukan"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white shadow-2xs transition-colors">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>
                                @else
                                    <button type="button"
                                            @click="openDetailModal(window.dtsCr[{{ $cr->id }}])"
                                            title="Lihat Detail Draft & Riwayat"
                                            aria-label="Lihat Detail Draft"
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
                                <p class="font-medium">Tidak ada permohonan perubahan data kargo yang ditemukan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($changeRequests->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50/50">
                {{ $changeRequests->links() }}
            </div>
        @endif
    </div>

    @include('admin.pengajuan-perubahan.partials.modal-review')
    @include('admin.pengajuan-perubahan.partials.modal-detail')
</div>
@endsection
