@extends('layouts.dashboard')

@section('title', 'Dokumen & B/L - Admin DTS')
@section('page_title', 'Dokumen Kepabeanan & Bill of Lading')
@section('page_subtitle', 'Pengarsipan B/L resmi, Airway Bill (AWB), manifest kapal, packing list & persetujuan PPFTZ-03 Batam')

@section('content')
<div class="space-y-6" x-data="{
    uploadModalOpen: false
}">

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

    <!-- Search, Filter & Upload Action Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <form method="GET" action="{{ route('dashboard.admin.documents') }}" class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Search -->
                <div>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari no. dokumen, resi, keterangan..."
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                </div>

                <!-- Filter Jenis Dokumen -->
                <div>
                    <select name="jenis_dokumen" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="">Semua Jenis Dokumen</option>
                        <option value="Bill of Lading (B/L)" {{ request('jenis_dokumen') == 'Bill of Lading (B/L)' ? 'selected' : '' }}>Bill of Lading (B/L)</option>
                        <option value="Packing List" {{ request('jenis_dokumen') == 'Packing List' ? 'selected' : '' }}>Packing List</option>
                        <option value="Commercial Invoice" {{ request('jenis_dokumen') == 'Commercial Invoice' ? 'selected' : '' }}>Commercial Invoice</option>
                        <option value="Faktur Pajak FTZ (070)" {{ request('jenis_dokumen') == 'Faktur Pajak FTZ (070)' ? 'selected' : '' }}>Faktur Pajak FTZ (070)</option>
                        <option value="Dokumen Kepabeanan (PPFTZ-03)" {{ request('jenis_dokumen') == 'Dokumen Kepabeanan (PPFTZ-03)' ? 'selected' : '' }}>Dokumen Kepabeanan (PPFTZ-03)</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs">
                        Filter
                    </button>
                    <a href="{{ route('dashboard.admin.documents') }}" class="px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg">
                        Reset
                    </a>
                </div>
            </form>

            <button type="button"
                    @click="uploadModalOpen = true"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-2xs transition-colors shrink-0">
                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                Upload Dokumen Baru
            </button>
        </div>
    </div>

    <!-- Table Documents -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-900">Arsip Dokumen Pengiriman & B/L</h3>
            <p class="text-xs text-slate-500">Seluruh dokumen legalitas kepabeanan Free Trade Zone (FTZ-03) dan pengapalan kargo.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">No. Resi & Kargo</th>
                        <th scope="col" class="py-3 px-4">Jenis Dokumen</th>
                        <th scope="col" class="py-3 px-4">Nomor Dokumen Legal</th>
                        <th scope="col" class="py-3 px-4">Berkas Digital</th>
                        <th scope="col" class="py-3 px-4">Keterangan & Pengunggah</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($documents as $doc)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- No. Resi -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900 tabular-nums">{{ optional($doc->shipment)->no_resi ?? '-' }}</span>
                                <span class="block text-[10px] text-slate-400">
                                    {{ optional($doc->shipment)->pengirim_nama }} &rarr; {{ optional($doc->shipment)->penerima_nama }}
                                </span>
                            </td>

                            <!-- Jenis Dokumen -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @php
                                    $jd = $doc->jenis_dokumen;
                                @endphp
                                @if(str_contains($jd, 'PPFTZ') || str_contains($jd, 'Customs'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="shield-check" class="w-3 h-3"></i>
                                        {{ $jd }}
                                    </span>
                                @elseif(str_contains($jd, 'Bill of Lading') || str_contains($jd, 'B/L'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="anchor" class="w-3 h-3"></i>
                                        {{ $jd }}
                                    </span>
                                @elseif(str_contains($jd, 'Invoice'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="receipt" class="w-3 h-3"></i>
                                        {{ $jd }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        <i data-lucide="file-text" class="w-3 h-3"></i>
                                        {{ $jd }}
                                    </span>
                                @endif
                            </td>

                            <!-- Nomor Dokumen -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-slate-800 text-[11px]">{{ $doc->nomor_dokumen }}</span>
                            </td>

                            <!-- Berkas Digital -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($doc->nama_file)
                                    <a href="{{ asset('storage/' . $doc->nama_file) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition-colors shadow-2xs">
                                        <i data-lucide="external-link" class="w-3 h-3"></i>
                                        Buka Berkas
                                    </a>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Hanya Nomor Arsip</span>
                                @endif
                            </td>

                            <!-- Keterangan & Pengunggah -->
                            <td class="py-3.5 px-4">
                                <p class="text-xs text-slate-700 line-clamp-1" title="{{ $doc->keterangan }}">{{ $doc->keterangan ?? '-' }}</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">
                                    Oleh: <span class="font-semibold text-slate-600">{{ $doc->uploaded_by ?? 'Admin' }}</span> • {{ $doc->created_at->format('d/m/Y H:i') }}
                                </p>
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($doc->nama_file)
                                        <a href="{{ asset('storage/' . $doc->nama_file) }}"
                                           download
                                           class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-semibold bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200 transition-colors shadow-2xs"
                                           title="Unduh Berkas">
                                            <i data-lucide="download" class="w-3 h-3"></i>
                                        </a>
                                    @endif

                                    <form action="{{ route('dashboard.admin.documents.destroy', $doc->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus arsip dokumen ini?');"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition-colors shadow-2xs"
                                                title="Hapus Dokumen">
                                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                <i data-lucide="file-x" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                Belum ada arsip dokumen pengiriman yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($documents->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $documents->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Upload Dokumen Baru (Alpine.js) -->
    <div x-show="uploadModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="uploadModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full p-6 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Upload & Arsipkan Dokumen Kargo</h3>
                <button type="button" @click="uploadModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="{{ route('dashboard.admin.documents.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  class="space-y-3.5">
                @csrf

                <!-- Pilih Resi -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Resi Kargo / Shipper</label>
                    <select name="shipment_id" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="">-- Pilih Resi Pengiriman --</option>
                        @foreach($activeShipments as $s)
                            <option value="{{ $s->id }}">{{ $s->no_resi }} - {{ $s->pengirim_nama }} (&rarr; {{ $s->kota_tujuan }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Dokumen</label>
                        <select name="jenis_dokumen" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                            <option value="Bill of Lading (B/L)">Bill of Lading (B/L)</option>
                            <option value="Packing List">Packing List</option>
                            <option value="Commercial Invoice">Commercial Invoice</option>
                            <option value="Faktur Pajak FTZ (070)">Faktur Pajak FTZ (070)</option>
                            <option value="Dokumen Kepabeanan (PPFTZ-03)">Dokumen Kepabeanan (PPFTZ-03)</option>
                            <option value="Manifest Kapal">Manifest Kapal</option>
                            <option value="Airway Bill (AWB)">Airway Bill (AWB)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Dokumen Legal</label>
                        <input type="text" name="nomor_dokumen" required placeholder="Contoh: 001428/BC-BTM/2026" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Upload File Berkas (PDF / JPG / PNG, maks 10MB)</label>
                    <input type="file" name="file_dokumen" accept=".pdf,image/*" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Catatan Dokumen</label>
                    <textarea name="keterangan" rows="2" placeholder="Catatan persetujuan kepabeanan, jalur hijau, atau instruksi pelayaran..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600"></textarea>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="uploadModalOpen = false" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-800 border border-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs">
                        Upload & Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
