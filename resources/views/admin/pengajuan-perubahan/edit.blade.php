@extends('layouts.dashboard')

@section('title', 'Verifikasi & Draft Perubahan Data - Admin DTS')
@section('page_title', 'Verifikasi & Draft Perubahan Data Pengiriman')
@section('page_subtitle', 'Tinjau permintaan CS dan perbarui seluruh data booking (termasuk peta & tarif) sebelum dieskalasi ke General Manager')

@section('content')
<div class="space-y-6 pb-12" x-data="bookingApp()">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs">
        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard.admin.change-requests') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Kembali
            </a>
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">
                    Tiket #CR-{{ str_pad((string) $changeRequest->id, 5, '0', STR_PAD_LEFT) }} &bull; Resi: {{ $shipment->no_resi ?? '-' }}
                </h2>
                <p class="text-[11px] text-slate-500">
                    Pemohon: <strong>{{ $changeRequest->requester->name ?? 'CS' }}</strong> &bull;
                    Diajukan: {{ $changeRequest->created_at?->format('d M Y, H:i') }} WIB
                </p>
            </div>
        </div>
        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 self-start sm:self-auto">
            {{ $changeRequest->cs_request_type === 'delete' ? 'Pengajuan Pembatalan / Hapus' : 'Pengajuan Perubahan Data' }}
        </span>
    </div>

    <!-- Banner Pesan CS -->
    <div class="p-4 sm:p-5 rounded-2xl bg-amber-50/80 border border-amber-200 space-y-1">
        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 block">Permintaan Customer Service:</span>
        <p class="text-xs sm:text-sm font-semibold text-slate-900 italic">"{{ $changeRequest->cs_message }}"</p>
    </div>

    <form action="{{ route('dashboard.admin.change-requests.escalate', $changeRequest->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        @include('cs.input-booking.partials.section-shipper-consignee')
        @include('cs.input-booking.partials.section-freight-rute')
        @include('cs.input-booking.partials.section-items')
        @include('cs.input-booking.partials.section-pricing')

        <!-- Catatan Verifikasi Admin & Eskalasi -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-4">
            <div class="border-b border-slate-200 pb-3">
                <h3 class="text-base font-bold text-slate-900">Catatan Verifikasi Admin &amp; Eskalasi ke Manager</h3>
                <p class="text-xs text-slate-500">Berikan catatan verifikasi sebelum meneruskan draft perubahan ini ke General Manager.</p>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Verifikasi Admin *</label>
                <textarea name="admin_notes" rows="3" required placeholder="Tuliskan hasil verifikasi dan ringkasan perubahan yang diajukan..."
                          class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">{{ old('admin_notes') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <a href="{{ route('dashboard.admin.change-requests') }}"
                   class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    Simpan Draft &amp; Eskalasi ke Manager
                </button>
            </div>
        </div>
    </form>
</div>

@php
    $csInputBookingConfig = [
        'batamZonesConfig' => \App\Models\Shipment::BATAM_FCL_ZONES,
        'provincesList' => $provincesList ?? config('wilayah.provinces', []),
        'prefillReceiver' => [
            'alamat' => $shipment->penerima_alamat,
            'provinsi' => $shipment->penerima_provinsi,
            'kota' => $shipment->penerima_kota,
            'kecamatan' => $shipment->penerima_kecamatan,
            'kelurahan' => $shipment->penerima_kelurahan,
            'kode_pos' => $shipment->penerima_kodepos,
            'lat' => $shipment->dest_lat ? number_format((float)$shipment->dest_lat, 7, '.', '') : null,
            'lng' => $shipment->dest_lng ? number_format((float)$shipment->dest_lng, 7, '.', '') : null,
        ],
        'prefillBooking' => [
            'invoiceBillTo' => $shipment->invoice_bill_to ?? 'pengirim',
            'isVendor' => (bool) $shipment->is_vendor,
            'modaLayanan' => $shipment->moda_layanan ?? 'Darat (Land Freight)',
            'portOfLoading' => $shipment->port_of_loading ?? '',
            'portOfDischarge' => $shipment->port_of_discharge ?? '',
            'kotaAsal' => $shipment->kota_asal ?? '',
            'kotaTujuan' => $shipment->kota_tujuan ?? '',
            'enablePajakKepabeanan' => ((float) ($shipment->total_bm ?? 0) > 0 || (float) ($shipment->total_pph ?? 0) > 0 || (float) ($shipment->total_ppn ?? 0) > 0 || !empty($shipment->jenis_dokumen)),
            'jenisDokumen' => $shipment->jenis_dokumen ?? '',
            'hargaBm' => (float) ($shipment->harga_bm ?? 0),
            'persenBm' => (float) ($shipment->persen_bm ?? 5),
            'hargaPph' => (float) ($shipment->harga_pph ?? 0),
            'persenPph' => (float) ($shipment->persen_pph ?? 2.5),
            'hargaPpn' => (float) ($shipment->harga_ppn ?? 0),
            'persenPpn' => (float) ($shipment->persen_ppn ?? 11),
            'fasilitasFtz' => (bool) $shipment->fasilitas_ftz,
            'tarifFreight' => (float) ($shipment->tarif_freight ?? 0),
            'tarifDasarPerUnit' => (function () use ($shipment) {
                $tf = (float) ($shipment->tarif_freight ?? 0);
                if ($tf <= 0) return 0;
                $isLcl = str_contains(strtolower((string) $shipment->moda_layanan), 'lcl');
                $unit = $isLcl ? (float) ($shipment->total_volume ?? 0) : (float) ($shipment->total_berat ?? 0);
                return $unit > 0 ? round($tf / $unit) : $tf;
            })(),
            'jasaDokumen' => (float) ($shipment->jasa_dokumen ?? 0),
            'jasaDokumenQty' => 1,
            'biayaBl' => (float) ($shipment->biaya_bl ?? 0),
            'withContainer' => (bool) ($shipment->jumlah_kontainer > 0 || !empty($shipment->no_kontainer)),
            'items' => $shipment->items->map(fn($it) => [
                'deskripsi' => $it->deskripsi,
                'jenis_barang' => $it->jenis_barang ?? 'Non Dangerous Goods',
                'dg_class' => $it->dg_class ?? '',
                'hs_code' => $it->hs_code ?? '',
                'qty' => (int) ($it->qty ?? 1),
                'panjang' => (float) ($it->panjang ?? 0),
                'lebar' => (float) ($it->lebar ?? 0),
                'tinggi' => (float) ($it->tinggi ?? 0),
                'berat' => (float) ($it->berat ?? 0),
                'shipping_marks' => $it->shipping_marks ?? '',
            ])->values()->all(),
        ],
    ];
    $adminPrefillData = [
        'pengirim_nama' => $shipment->pengirim_nama,
        'pengirim_pic' => $shipment->pengirim_pic,
        'pengirim_telepon' => $shipment->pengirim_telepon,
        'pengirim_npwp' => $shipment->pengirim_npwp,
        'pengirim_alamat' => $shipment->pengirim_alamat,
        'penerima_nama' => $shipment->penerima_nama,
        'penerima_pic' => $shipment->penerima_pic,
        'penerima_telepon' => $shipment->penerima_telepon,
        'penerima_npwp' => $shipment->penerima_npwp,
        'penerima_alamat' => $shipment->penerima_alamat,
        'invoice_bill_to' => $shipment->invoice_bill_to,
        'is_vendor' => (bool) $shipment->is_vendor,
        'vendor_nama' => $shipment->vendor_nama,
        'vendor_pic' => $shipment->vendor_pic,
        'vendor_telepon' => $shipment->vendor_telepon,
        'vendor_npwp' => $shipment->vendor_npwp,
        'vendor_alamat' => $shipment->vendor_alamat,
        'sistem_pembayaran' => $shipment->sistem_pembayaran,
        'port_of_loading' => $shipment->port_of_loading,
        'port_of_discharge' => $shipment->port_of_discharge,
        'kota_asal' => $shipment->kota_asal,
        'kota_tujuan' => $shipment->kota_tujuan,
        'nama_kapal' => $shipment->nama_kapal,
        'no_voyage' => $shipment->no_voyage,
        'etd' => optional($shipment->etd)->format('Y-m-d'),
        'eta' => optional($shipment->eta)->format('Y-m-d'),
        'tanggal_jatuh_tempo' => optional($shipment->tanggal_jatuh_tempo)->format('Y-m-d'),
        'no_po_pelanggan' => $shipment->no_po_pelanggan,
        'nomor_penawaran' => $shipment->nomor_penawaran,
        'jenis_dokumen' => $shipment->jenis_dokumen,
    ];
@endphp
<script type="application/json" id="cs-input-booking-config">
    @json($csInputBookingConfig)
</script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const prefill = @json($adminPrefillData);
        const form = document.querySelector('form[action*="/escalate"]');
        if (!form) return;
        setTimeout(() => {
            Object.entries(prefill).forEach(([name, value]) => {
                if (value === null || value === undefined) return;
                const els = form.querySelectorAll(`[name="${name}"]`);
                els.forEach((el) => {
                    if (el.type === 'radio') {
                        el.checked = (el.value === String(value));
                        if (el.checked) el.dispatchEvent(new Event('change', { bubbles: true }));
                    } else if (el.type === 'checkbox') {
                        el.checked = Boolean(value);
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    } else {
                        el.value = value;
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
        }, 150);
    });
</script>
@endsection

@push('scripts')
    @vite('resources/js/cs/input-booking/input-booking.js')
@endpush
