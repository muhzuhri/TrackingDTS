@extends('layouts.dashboard')

@section('title', 'Input Booking Kargo B2B & FTZ - CS DTS')
@section('page_title', 'Pendaftaran Pengiriman Kargo & Kepabeanan FTZ')
@section('page_subtitle', 'Standar operasional B2B, faktur pajak kode 070, bill of lading & integrasi dokumen kepabeanan Batam')

@php
    $provincesList = [
        'ACEH', 'SUMATERA UTARA', 'SUMATERA BARAT', 'RIAU', 'KEPULAUAN RIAU', 'JAMBI',
        'SUMATERA SELATAN', 'KEPULAUAN BANGKA BELITUNG', 'BENGKULU', 'LAMPUNG',
        'DKI JAKARTA', 'JAWA BARAT', 'BANTEN', 'JAWA TENGAH', 'D.I. YOGYAKARTA', 'JAWA TIMUR',
        'BALI', 'NUSA TENGGARA BARAT', 'NUSA TENGGARA TIMUR', 'KALIMANTAN BARAT', 'KALIMANTAN TENGAH',
        'KALIMANTAN SELATAN', 'KALIMANTAN TIMUR', 'KALIMANTAN UTARA', 'SULAWESI UTARA', 'GORONTALO',
        'SULAWESI TENGAH', 'SULAWESI BARAT', 'SULAWESI SELATAN', 'SULAWESI TENGGARA', 'MALUKU',
        'MALUKU UTARA', 'PAPUA', 'PAPUA BARAT', 'PAPUA SELATAN', 'PAPUA TENGAH', 'PAPUA PEGUNUNGAN', 'PAPUA BARAT DAYA'
    ];
@endphp

@section('content')
<div class="max-w-6xl mx-auto space-y-6"
     x-data="bookingApp()"
     x-init="init()">

    <!-- Top Action Bar -->
    <div class="flex items-center justify-between pb-2">
        <a href="{{ route('dashboard.cs') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard CS</span>
        </a>
        <div class="flex items-center gap-2">
            <span class="text-xs text-slate-500">Nomor Resi Berikutnya:</span>
            <span class="px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-xs font-extrabold text-blue-700 tabular-nums">
                {{ $nextResi }}
            </span>
        </div>
    </div>

    <!-- Booking Form Card -->
    <form action="{{ route('dashboard.cs.booking.store') }}" method="POST" class="space-y-8">
        @csrf
        {{-- Hidden field: tanggal rencana = hari ini --}}
        <input type="hidden" name="tanggal_rencana" value="{{ date('Y-m-d') }}">

        {{-- Tampilkan Error Validasi --}}
        @if (isset($errors) && $errors->any())
        <div class="bg-rose-50 border border-rose-300 rounded-xl p-4 flex gap-3">
            <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-sm font-bold text-rose-700 mb-1">Form belum lengkap atau ada kesalahan:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li class="text-xs text-rose-600">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif

        <!-- SECTION 1: DATA PIHAK PENGIRIM & PENERIMA + DOKUMEN REFERENSI B2B -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900">1. Data Pihak Shipper & Consignee (B2B)</h3>
                    <p class="text-xs text-slate-500">Nama perusahaan, PIC penanggung jawab, alamat, dan wilayah pengiriman asal & tujuan.</p>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Validasi Pajak FTZ
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- SISI KIRI: PENGIRIM (BATAM FTZ) -->
                <div class="bg-slate-50/80 p-5 rounded-xl border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-blue-700 flex items-center gap-1.5">
                            <i data-lucide="building-2" class="w-4 h-4"></i> Pengirim / Shipper (Batam FTZ)
                        </h4>
                        <span class="text-[10px] text-slate-400 font-semibold">Origin</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Shipper *</label>
                        <input type="text" name="pengirim_nama" required placeholder="Contoh: PT Schneider Electric Batam" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Pengirim</label>
                        <input type="text" name="pengirim_pic" placeholder="Nama PIC / Bag. Logistik" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                        <input type="text" name="pengirim_telepon" required placeholder="0778-xxxx-xxxx / 0812-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Pabrik / Gudang Batam *</label>
                        <textarea name="pengirim_alamat" rows="2" required placeholder="Jl. Pelabuhan Batu Ampar No. 12, Kawasan Industri..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                    </div>

                    <!-- Wilayah Bertingkat Shipper / Pengirim (Provinsi -> Kota -> Kecamatan) -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Pengirim *</label>
                            <select x-model="senderProvName" @change="onSenderProvChange()" required class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach($provincesList as $prov)
                                    <option value="{{ $prov }}" {{ $prov === 'KEPULAUAN RIAU' ? 'selected' : '' }}>{{ $prov }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="pengirim_provinsi" :value="senderProvName">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                            <select x-ref="senderCitySelect" @change="onSenderRegChange($event.target.value)" required class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Kota/Kab --</option>
                            </select>
                            <input type="hidden" name="pengirim_kota" :value="senderRegName">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan *</label>
                            <select x-ref="senderDistSelect" @change="senderKecName = $event.target.value" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <input type="hidden" name="pengirim_kecamatan" :value="senderKecName">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                            <input type="text" name="pengirim_kelurahan" placeholder="Contoh: Mukakuning" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                            <input type="text" name="pengirim_kodepos" value="29433" placeholder="29433" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                        </div>
                    </div>
                </div>

                <!-- SISI KANAN: PENERIMA / KONSINYEE -->
                <div class="bg-slate-50/80 p-5 rounded-xl border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                            <i data-lucide="map-pin" class="w-4 h-4"></i> Penerima / Consignee
                        </h4>
                        <span class="text-[10px] text-slate-400 font-semibold">Destination</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Konsinyee *</label>
                        <input type="text" name="penerima_nama" required placeholder="Contoh: PT Telekomunikasi Indonesia Tbk" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Penerima</label>
                        <input type="text" name="penerima_pic" placeholder="Nama PIC / Penerima Gudang" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                        <input type="text" name="penerima_telepon" required placeholder="021-xxxx-xxxx / 0813-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Pengiriman Tujuan *</label>
                        <textarea name="penerima_alamat" rows="2" required placeholder="Jl. Gatot Subroto No. 52, Kawasan Pergudangan..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                    </div>

                    <!-- Wilayah Bertingkat Penerima (Provinsi -> Kota -> Kecamatan) -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Tujuan *</label>
                            <select x-model="receiverProvName" @change="onReceiverProvChange()" required class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach($provincesList as $prov)
                                    <option value="{{ $prov }}" {{ $prov === 'DKI JAKARTA' ? 'selected' : '' }}>{{ $prov }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="penerima_provinsi" :value="receiverProvName">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                            <select x-ref="receiverCitySelect" @change="onReceiverRegChange($event.target.value)" required class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Kota/Kab --</option>
                            </select>
                            <input type="hidden" name="penerima_kota" :value="receiverRegName">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan *</label>
                            <select x-ref="receiverDistSelect" @change="receiverKecName = $event.target.value" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <input type="hidden" name="penerima_kecamatan" :value="receiverKecName">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                            <input type="text" name="penerima_kelurahan" placeholder="Contoh: Sunter Agung" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                            <input type="text" name="penerima_kodepos" value="14350" placeholder="14350" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                        </div>
                    </div>
                </div>
            </div>

            <!-- OPSI VENDOR (THIRD-PARTY BILLING) -->
            <div class="pt-2 border-t border-slate-100">
                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <input type="checkbox" id="is_vendor" name="is_vendor" value="1" x-model="isVendor" class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
                    <label for="is_vendor" class="text-xs font-bold text-slate-800 cursor-pointer select-none flex items-center gap-1.5">
                        <i data-lucide="briefcase" class="w-4 h-4 text-slate-500"></i>
                        <span>Pengiriman diwakilkan / dibayar melalui Vendor (Pihak Ketiga)?</span>
                    </label>
                </div>

                {{-- Kotak Form Data Vendor --}}
                <div x-show="isVendor" x-cloak class="bg-slate-50 border border-slate-300 rounded-xl p-5 space-y-4 mt-3">
                    <div class="border-b border-slate-200 pb-2 flex items-center justify-between">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-blue-800 flex items-center gap-1.5">
                            <i data-lucide="building" class="w-4 h-4"></i> Data Vendor / Pihak Penagihan Invoice (Bill To)
                        </h5>
                        <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                            Pihak Ketiga
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan Vendor *</label>
                            <input type="text" name="vendor_nama" :required="isVendor" placeholder="Contoh: PT Batam Forwarding Jaya / PT Citra Logistik" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NPWP Vendor (Faktur Pajak)</label>
                            <input type="text" name="vendor_npwp" placeholder="00.000.000.0-000.000" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Vendor</label>
                            <input type="text" name="vendor_pic" placeholder="Nama PIC Vendor / Penagihan" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / WA Vendor *</label>
                            <input type="text" name="vendor_telepon" :required="isVendor" placeholder="0811-xxxx-xxxx / 0778-xxxx-xxxx" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Vendor *</label>
                            <textarea name="vendor_alamat" :required="isVendor" rows="2" placeholder="Alamat kantor / penagihan resmi vendor..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900"></textarea>
                        </div>
                    </div>

                    <!-- Wilayah Bertingkat Vendor (Provinsi -> Kota -> Kecamatan -> Kelurahan -> Kodepos) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Vendor</label>
                            <select x-model="vendorProvName" @change="onVendorProvChange()" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach($provincesList as $prov)
                                    <option value="{{ $prov }}" {{ $prov === 'KEPULAUAN RIAU' ? 'selected' : '' }}>{{ $prov }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="vendor_provinsi" :value="vendorProvName">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten Vendor</label>
                            <select x-ref="vendorCitySelect" @change="onVendorRegChange($event.target.value)" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Kota/Kab --</option>
                            </select>
                            <input type="hidden" name="vendor_kota" :value="vendorRegName">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan Vendor</label>
                            <select x-ref="vendorDistSelect" @change="vendorKecName = $event.target.value" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <input type="hidden" name="vendor_kecamatan" :value="vendorKecName">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                            <input type="text" name="vendor_kelurahan" placeholder="Contoh: Baloi Indah" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                            <input type="text" name="vendor_kodepos" placeholder="29432" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-500 italic bg-white p-2.5 rounded-lg border border-slate-200">
                        <span class="font-bold text-slate-700">Catatan:</span> Pada Resi / Surat Jalan fisik tetap tercantum Pengirim & Penerima asli, sedangkan pada Commercial Invoice penagihan (<em>Bill To</em>) akan ditujukan khusus ke Vendor ini.
                    </p>
                </div>
            </div>

            <!-- DOKUMEN REFERENSI PELANGGAN B2B -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor PO Pelanggan (Purchase Order)</label>
                    <input type="text" name="no_po_pelanggan" placeholder="Contoh: P00005-BTM / PO-TLK-2026" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                    <span class="text-[10px] text-slate-400">Nomor PO acuan dari pihak shipper/buyer (opsional).</span>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Ketersediaan Invoice / Faktur Klien *</label>
                    <select name="status_invoice_pelanggan" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="Ada">Ada (Invoice Klien Tersedia / Terlampir)</option>
                        <option value="Tidak Ada" selected>Tidak Ada (Tanpa Invoice Pelanggan)</option>
                    </select>
                    <span class="text-[10px] text-slate-400">Informasi kelengkapan berkas fisik/digital invoice dari klien.</span>
                </div>
            </div>
        </div>

        <!-- SECTION 2: LAYANAN FREIGHT, RUTE & SPESIFIKASI KONTAINER (ALPINE.JS DINAMIS) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">2. Layanan Freight, Rute & Spesifikasi Kontainer</h3>
                <p class="text-xs text-slate-500">Pilih moda layanan — form akan menyesuaikan field Kapal, Kontainer, dan lainnya secara otomatis.</p>
            </div>

            {{-- Baris 1: Moda Layanan, Port of Loading/Discharge, Hub Asal & Hub Tujuan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Moda Layanan *</label>
                    <select name="moda_layanan" x-model="modaLayanan" @change="onModaChange()" required
                            class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="Darat (Land Freight) - Min. 100 Kg">Darat (Land Freight) - Min. 100 Kg</option>
                        <option value="Laut LCL (Sea Freight) - Min. 2 CBM">Laut LCL (Sea Freight) - Min. 2 CBM</option>
                        <option value="Laut FCL (Full Container)">Laut FCL (Full Container)</option>
                        <option value="Udara (Air Freight) - Min. 10 Kg">Udara (Air Freight) - Min. 10 Kg</option>
                        <option value="Darat + Laut (Kombinasi)">Darat + Laut (Kombinasi)</option>
                        <option value="Darat + Udara (Kombinasi)">Darat + Udara (Kombinasi)</option>
                        <option value="Laut + Udara (Kombinasi)">Laut + Udara (Kombinasi)</option>
                    </select>
                    {{-- Badge info moda --}}
                    <p class="text-[10px] mt-1 font-semibold"
                       :class="modaLayanan.includes('FCL') ? 'text-blue-600' : (modaLayanan.includes('Udara') && !modaLayanan.includes('Laut') ? 'text-purple-600' : 'text-slate-400')"
                       x-text="modaLayanan.includes('FCL') ? '📦 Kontainer penuh — spesifikasi kontainer wajib diisi.' : (modaLayanan.includes('Udara') && !modaLayanan.includes('Laut') ? '✈️ Muatan udara — armada pesawat kargo.' : '')">
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Port of Loading (Pelabuhan Asal) *</label>
                    <input type="text" name="port_of_loading" x-model="portOfLoading" required placeholder="Contoh: Pelabuhan Batu Ampar"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Titik muat kargo pelabuhan asal Batam.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Port of Discharge (Pelabuhan Tujuan) *</label>
                    <input type="text" name="port_of_discharge" x-model="portOfDischarge" required placeholder="Contoh: Pelabuhan Tanjung Priok"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Titik bongkar muatan pelabuhan tujuan.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Asal *</label>
                    <input type="text" name="kota_asal" x-model="kotaAsal" required placeholder="Contoh: BATAM"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Pangkalan logistik asal (dapat diketik).</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Tujuan *</label>
                    <input type="text" name="kota_tujuan" x-model="kotaTujuan" required placeholder="Contoh: JAKARTA"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Kota / Hub tujuan kargo (dapat diketik).</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Vessel & Voyage / No. Pelayaran</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="nama_kapal" placeholder="Nama Kapal/Vessel" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <input type="text" name="no_voyage" placeholder="No. Voyage (V.12)" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <span class="text-[10px] text-slate-400">Vessel & nomor voyage pelayaran kargo.</span>
                </div>
            </div>

            {{-- Baris Jadwal: Tgl Berangkat (ETD), Tgl Tiba (ETA), & Tgl Tenggat Pembayaran (Due Date) --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Berangkat (ETD)</label>
                    <input type="date" name="etd" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Jadwal keberangkatan kargo (khusus internal/tracking).</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Tiba (ETA)</label>
                    <input type="date" name="eta" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Estimasi tiba di tujuan (khusus internal/tracking).</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Tenggat Pembayaran (Due Date)</label>
                    <input type="date" name="tanggal_jatuh_tempo" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Jatuh tempo pembayaran invoice (tercantum di invoice).</span>
                </div>
            </div>

            {{-- Baris 2: Conditional Field Armada (Kapal Laut / Maskapai Udara) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Field Kapal: Muncul OTOMATIS jika moda mengandung kata "Laut" --}}
                <div x-show="showKapal" x-cloak class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200 space-y-1">
                    <label class="block text-xs font-bold text-blue-900 flex items-center gap-1.5">
                        <i data-lucide="ship" class="w-4 h-4 text-blue-600"></i>
                        <span>Nama Kapal / Vessel Name</span>
                    </label>
                    <input type="text" name="nama_kapal" placeholder="Contoh: MV. MERATUS JAYAPURA / KM. KELUD"
                           class="w-full px-3 py-2 text-xs bg-white border border-blue-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-blue-600">Wajib tercantum untuk manifes kapal laut FTZ Batam.</span>
                </div>

                {{-- Field Maskapai: Muncul jika moda mengandung "Udara" murni --}}
                <div x-show="showMaskapai" x-cloak class="p-3.5 rounded-xl bg-purple-50/60 border border-purple-200 space-y-1">
                    <label class="block text-xs font-bold text-purple-900 flex items-center gap-1.5">
                        <i data-lucide="plane" class="w-4 h-4 text-purple-600"></i>
                        <span>Nama Maskapai / Armada Udara</span>
                    </label>
                    <input type="text" name="nama_kapal" placeholder="Contoh: Garuda Indonesia Cargo / Lion Air Cargo"
                           class="w-full px-3 py-2 text-xs bg-white border border-purple-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-purple-600">
                    <span class="text-[10px] text-purple-600">Armada kargo udara bandara Hang Nadim (BTH).</span>
                </div>
            </div>

            {{-- Checkbox Toggle Kontainer (Otomatis checked jika Laut FCL, manual untuk moda lain) --}}
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <input type="checkbox" id="with_container" x-model="withContainer" @change="onContainerToggle()"
                           class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
                    <label for="with_container" class="text-xs font-bold text-slate-800 cursor-pointer select-none">
                        Sertakan Spesifikasi & Nomor Kontainer untuk Pengiriman Ini
                    </label>
                </div>
                <span class="text-[11px] font-semibold px-2 py-0.5 rounded"
                      :class="withContainer ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-500'"
                      x-text="withContainer ? 'FCL / Kontainer Aktif' : 'Non-Kontainer'">
                </span>
            </div>

            {{-- PANEL SPESIFIKASI & NOMOR KONTAINER --}}
            <div x-show="withContainer" x-cloak class="mt-4 p-5 rounded-xl bg-slate-50 border border-slate-200 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 pb-2.5 gap-2">
                    <div class="flex items-center gap-2">
                        <i data-lucide="box" class="w-4 h-4 text-blue-600"></i>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Spesifikasi & Nomor Kontainer</h4>
                    </div>
                    <span class="text-[10px] text-slate-400 font-medium">*Dapat menginput beberapa nomor kontainer sekaligus sesuai jumlah unit</span>
                </div>

                {{-- Baris 1: Ukuran & Jumlah Kontainer --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ukuran Kontainer *</label>
                        <select name="ukuran_kontainer" x-model="ukuranKontainer" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="Container 20 Feet">Container 20 Feet</option>
                            <option value="Container 40 Feet">Container 40 Feet</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Kontainer (Unit) *</label>
                        <div class="flex items-center gap-2">
                            <input type="number" name="jumlah_kontainer" x-model.number="jumlahKontainer" @input="syncContainerCount()" min="1" max="50" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <button type="button" @click="addContainerSlot()" class="px-3 py-2 text-xs font-bold text-blue-700 bg-blue-50 border border-blue-200 hover:bg-blue-100 rounded-lg whitespace-nowrap transition-colors flex items-center gap-1">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i> + Tambah
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Baris 2: Daftar Nomor Kontainer Dinamis --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-700">Daftar Nomor Kontainer *</label>
                    
                    <div class="space-y-2">
                        <template x-for="(slot, sIdx) in containerList" :key="sIdx">
                            <div class="flex items-center gap-2">
                                <span class="w-24 text-[11px] font-bold text-slate-600 shrink-0" x-text="'Kontainer #' + (sIdx + 1) + ':'"></span>
                                <input type="text" x-model="containerList[sIdx]" @input="syncContainerString()" placeholder="Contoh: SPIL8821904 / TEMU2849102" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <button type="button" @click="removeContainerSlot(sIdx)" x-show="containerList.length > 1" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus Slot Kontainer">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-1">
                        <p class="text-[10px] text-blue-600 font-medium">
                            💡 Tips: Bisa tempel (paste) beberapa nomor sekaligus dipisahkan koma atau spasi pada kotak cepat di bawah.
                        </p>
                        <button type="button" @click="addContainerSlot()" class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1 self-start sm:self-auto">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Tambah Nomor Kontainer
                        </button>
                    </div>

                    {{-- Tempel Cepat Nomor Kontainer --}}
                    <div class="pt-2">
                        <input type="text" x-model="bulkPasteInput" @keydown.enter.prevent="applyBulkPaste()" placeholder="Tempel banyak nomor kontainer di sini lalu tekan Enter (contoh: SPIL8821904, SPIL8821905)" class="w-full px-3 py-1.5 text-xs bg-slate-100/80 border border-slate-300 rounded-lg text-slate-700 font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>

                    {{-- Hidden input no_kontainer yang dikirim ke backend --}}
                    <input type="hidden" name="no_kontainer" :value="containerString">
                </div>

                {{-- Preview badge ringkasan --}}
                <div class="flex items-center gap-2 p-2.5 rounded-lg bg-blue-50 border border-blue-200 text-xs" x-show="jumlahKontainer > 0">
                    <i data-lucide="info" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i>
                    <span class="text-blue-800 font-semibold" x-text="jumlahKontainer + 'x ' + ukuranKontainer + ' (' + (containerString || 'Nomor kontainer belum diisi') + ')'"></span>
                </div>
            </div>
        </div>

        <!-- SECTION 3: RINCIAN BARANG / KOLI DINAMIS (ALPINE.JS) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3 gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900"
                        x-text="withContainer ? '3. Daftar Isi Barang Dalam Kontainer' : '3. Rincian Barang Kargo'">
                        3. Rincian Barang Kargo
                    </h3>
                    <p class="text-xs text-slate-500">Rincian deskripsi barang muatan dan kuantitas / koli kargo.</p>
                </div>
                <button type="button"
                        @click="addItem()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-2xs transition-colors shrink-0">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>+ Tambah Baris Barang</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                            <th class="py-2.5 px-3">Deskripsi Barang *</th>
                            <th class="py-2.5 px-3 w-28 text-center">Jumlah / Qty *</th>
                            {{-- Jika BUKAN Laut FCL: Tampilkan P, L, T, B --}}
                            <template x-if="!isFcl">
                                <th class="py-2.5 px-2 w-20 text-center">P (cm)</th>
                            </template>
                            <template x-if="!isFcl">
                                <th class="py-2.5 px-2 w-20 text-center">L (cm)</th>
                            </template>
                            <template x-if="!isFcl">
                                <th class="py-2.5 px-2 w-20 text-center">T (cm)</th>
                            </template>
                            <th class="py-2.5 px-2 w-24 text-center">Berat (Kg) *</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <template x-for="(item, idx) in items" :key="idx">
                            <tr class="align-middle">
                                <td class="py-2.5 px-3 text-center font-bold text-slate-400 font-mono" x-text="idx + 1"></td>
                                <td class="py-2.5 px-3">
                                    <input type="text" :name="'items[' + idx + '][deskripsi]'" x-model="item.deskripsi" required placeholder="Contoh: Mesin Industri / Komponen Elektronik / Sparepart" class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-medium focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    <!-- Hidden backwards compatibility fields -->
                                    <input type="hidden" :name="'items[' + idx + '][qty_unit]'" :value="item.qty">
                                    <input type="hidden" :name="'items[' + idx + '][qty_pkg]'" :value="item.qty">
                                    <input type="hidden" :name="'items[' + idx + '][jenis_kemasan]'" value="KOLI">
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <input type="number" :name="'items[' + idx + '][qty]'" x-model.number="item.qty" min="1" required class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-bold font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                                </td>

                                {{-- Dimensi P, L, T jika bukan Laut FCL --}}
                                <template x-if="!isFcl">
                                    <td class="py-2.5 px-2 text-center">
                                        <input type="number" :name="'items[' + idx + '][panjang]'" x-model.number="item.panjang" min="0" placeholder="0" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </td>
                                </template>
                                <template x-if="!isFcl">
                                    <td class="py-2.5 px-2 text-center">
                                        <input type="number" :name="'items[' + idx + '][lebar]'" x-model.number="item.lebar" min="0" placeholder="0" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </td>
                                </template>
                                <template x-if="!isFcl">
                                    <td class="py-2.5 px-2 text-center">
                                        <input type="number" :name="'items[' + idx + '][tinggi]'" x-model.number="item.tinggi" min="0" placeholder="0" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </td>
                                </template>

                                {{-- Berat Kargo --}}
                                <td class="py-2.5 px-2 text-center">
                                    <input type="number" step="0.1" :name="'items[' + idx + '][berat]'" x-model.number="item.berat" min="0" placeholder="0" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white text-center font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                    <span class="text-xs text-slate-600 font-medium">Total Macam Barang:</span>
                    <span class="text-sm font-extrabold text-slate-800 font-mono" x-text="items.length + ' Item'"></span>
                </div>
                <div class="p-3 bg-blue-50/60 border border-blue-200 rounded-xl flex items-center justify-between">
                    <span class="text-xs text-blue-700 font-bold">Total Kuantitas / Qty:</span>
                    <span class="text-sm font-black text-blue-800 font-mono" x-text="totalQty + ' Qty / Koli'"></span>
                </div>
                <div class="p-3 bg-emerald-50/60 border border-emerald-200 rounded-xl flex items-center justify-between">
                    <span class="text-xs text-emerald-700 font-bold">Total Berat Kargo:</span>
                    <span class="text-sm font-black text-emerald-800 font-mono" x-text="totalBeratKargo.toLocaleString('id-ID') + ' Kg'"></span>
                </div>
            </div>
        </div>

        <!-- SECTION 4: PERHITUNGAN TARIF & KETENTUAN PAJAK (BM, PPH, PPN) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900">4. Perhitungan Tarif & Ketentuan Pajak Kepabeanan (BM, PPH, PPN)</h3>
                    <p class="text-xs text-slate-500">Masing-masing komponen pajak memiliki kolom harga barang, persentase tarif, dan perhitungan total.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded bg-slate-100 text-slate-600 border border-slate-200">
                    <i data-lucide="shield" class="w-3.5 h-3.5 text-blue-600"></i>
                    B2B & Kepabeanan FTZ
                </span>
            </div>

           

            <!-- 3 KOLOM MANDIRI: BM, PPH, PPN (SATU PER SATU) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <!-- 1. KOLOM BEA MASUK (BM) -->
                <div class="bg-amber-50/40 border border-amber-200 rounded-xl p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-amber-200 pb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                            <i data-lucide="anchor" class="w-4 h-4 text-amber-600"></i> Bea Masuk (BM)
                        </span>
                        <span class="text-[10px] font-semibold text-amber-700 bg-amber-100 px-2 py-0.5 rounded">Pabean</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan Barang BM (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-2.5 top-2 text-xs font-bold text-slate-400">Rp</span>
                            <input type="number" name="harga_bm" x-model.number="hargaBm" @input="if(!hargaPph && !hargaPpn) syncAllHarga(hargaBm)" min="0" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 text-xs bg-white border border-amber-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        </div>
                        <span class="text-[10px] text-slate-500" x-text="'Subtotal: Rp ' + (hargaBm * totalQty).toLocaleString('id-ID') + ' (' + totalQty + ' Qty)'"></span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Pajak BM (%)</label>
                        <div class="relative">
                            <input type="number" step="0.1" name="persen_bm" x-model.number="persenBm" min="0" max="100" placeholder="5" class="w-full px-2.5 py-1.5 text-xs bg-white border border-amber-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <span class="absolute right-2.5 top-1.5 text-xs font-bold text-amber-600">%</span>
                        </div>
                        <span class="text-[10px] text-slate-400">Rumus: (Harga &times; Qty) &times; Tarif %</span>
                    </div>

                    <div class="pt-2 border-t border-amber-200 flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-900">Total BM:</span>
                        <span class="text-xs font-black text-amber-900 font-mono tabular-nums" x-text="'Rp ' + calculatedBm.toLocaleString('id-ID')">Rp 0</span>
                    </div>
                </div>

                <!-- 2. KOLOM PAJAK PENGHASILAN (PPH) -->
                <div class="bg-purple-50/40 border border-purple-200 rounded-xl p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-purple-200 pb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-900 flex items-center gap-1.5">
                            <i data-lucide="percent" class="w-4 h-4 text-purple-600"></i> PPH (Pajak Penghasilan)
                        </span>
                        <span class="text-[10px] font-semibold text-purple-700 bg-purple-100 px-2 py-0.5 rounded">Pasal 22/23</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan Barang PPH (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-2.5 top-2 text-xs font-bold text-slate-400">Rp</span>
                            <input type="number" name="harga_pph" x-model.number="hargaPph" min="0" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 text-xs bg-white border border-purple-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        <span class="text-[10px] text-slate-500" x-text="'Subtotal: Rp ' + (hargaPph * totalQty).toLocaleString('id-ID') + ' (' + totalQty + ' Qty)'"></span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Pajak PPH (%)</label>
                        <div class="relative">
                            <input type="number" step="0.1" name="persen_pph" x-model.number="persenPph" min="0" max="100" placeholder="2.5" class="w-full px-2.5 py-1.5 text-xs bg-white border border-purple-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <span class="absolute right-2.5 top-1.5 text-xs font-bold text-purple-600">%</span>
                        </div>
                        <span class="text-[10px] text-slate-400">Rumus: (Harga &times; Qty) &times; Tarif %</span>
                    </div>

                    <div class="pt-2 border-t border-purple-200 flex items-center justify-between">
                        <span class="text-xs font-bold text-purple-900">Total PPH:</span>
                        <span class="text-xs font-black text-purple-900 font-mono tabular-nums" x-text="'Rp ' + calculatedPph.toLocaleString('id-ID')">Rp 0</span>
                    </div>
                </div>

                <!-- 3. KOLOM PAJAK PERTAMBAHAN NILAI (PPN) -->
                <div class="bg-blue-50/40 border border-blue-200 rounded-xl p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-blue-200 pb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-900 flex items-center gap-1.5">
                            <i data-lucide="receipt" class="w-4 h-4 text-blue-600"></i> PPN (Faktur Pajak)
                        </span>
                        <span class="text-[10px] font-semibold text-blue-700 bg-blue-100 px-2 py-0.5 rounded">PPN 11%</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan Barang PPN (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-2.5 top-2 text-xs font-bold text-slate-400">Rp</span>
                            <input type="number" name="harga_ppn" x-model.number="hargaPpn" min="0" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 text-xs bg-white border border-blue-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <span class="text-[10px] text-slate-500" x-text="'Subtotal: Rp ' + (hargaPpn * totalQty).toLocaleString('id-ID') + ' (' + totalQty + ' Qty)'"></span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Pajak PPN (%)</label>
                        <div class="relative">
                            <input type="number" step="0.1" name="persen_ppn" x-model.number="persenPpn" min="0" max="100" placeholder="11" class="w-full px-2.5 py-1.5 text-xs bg-white border border-blue-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="absolute right-2.5 top-1.5 text-xs font-bold text-blue-600">%</span>
                        </div>
                        <span class="text-[10px] text-slate-400">Rumus: (Harga &times; Qty) &times; Tarif %</span>
                    </div>

                    <div class="pt-0.5">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="fasilitas_ftz" value="1" x-model="fasilitasFtz" class="w-3.5 h-3.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <span class="text-[11px] font-bold text-blue-900">Bebas PPN (FTZ Batam PP 41/2021)</span>
                        </label>
                    </div>

                    <div class="pt-2 border-t border-blue-200 flex items-center justify-between">
                        <span class="text-xs font-bold text-blue-900">Total PPN:</span>
                        <span class="text-xs font-black font-mono tabular-nums"
                              :class="fasilitasFtz ? 'text-emerald-700' : 'text-blue-900'"
                              x-text="fasilitasFtz ? 'Rp 0 (Bebas FTZ)' : 'Rp ' + calculatedPpn.toLocaleString('id-ID')">Rp 0</span>
                    </div>
                </div>
            </div>

            <!-- BARIS BAWAH: TARIF FREIGHT, JASA DOKUMEN PPJK & RINGKASAN TAGIHAN -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2 border-t border-slate-200">
                <!-- SISI KIRI: INPUT TARIF FREIGHT & JASA DOKUMEN PPJK -->
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Jasa Ekspedisi / Freight (Rp)</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                <input type="number" name="tarif_freight" x-model.number="tarifFreight" min="0" placeholder="0" class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </div>
                            <span class="text-[10px] text-slate-400">Ongkos angkut fisik pengiriman kargo.</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jasa Dokumen (PPJK / Handling) (Rp)</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                <input type="number" name="jasa_dokumen" x-model.number="jasaDokumen" min="0" placeholder="0" class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            </div>
                            <span class="text-[10px] text-slate-400">Jasa kepabeanan & administrasi dokumen.</span>
                        </div>
                    </div>

                    <!-- Total Jasa (Freight + Jasa Dokumen) -->
                    <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-blue-900 block">Total Jasa Ekspedisi & Dokumen:</span>
                            <span class="text-[10px] text-blue-600">Tarif Freight + Jasa Dokumen (Masuk Invoice Tagihan)</span>
                        </div>
                        <span class="text-base font-black text-blue-900 font-mono tabular-nums" x-text="'Rp ' + totalJasa.toLocaleString('id-ID')">Rp 0</span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-slate-700 block">Total Pajak Pabean (BM + PPH + PPN):</span>
                            <span class="text-[10px] text-slate-400">Khusus Lembar Kepabeanan (Tidak Masuk Invoice)</span>
                        </div>
                        <span class="text-sm font-extrabold text-slate-800 font-mono tabular-nums" x-text="'Rp ' + totalPajak.toLocaleString('id-ID')">Rp 0</span>
                    </div>
                </div>

                <!-- SISI KANAN: RINGKASAN TAGIHAN RESMI (INVOICE SUMMARY) -->
                <div class="bg-slate-50 p-5 rounded-xl border border-slate-200 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 border-b border-slate-200 pb-2 flex items-center justify-between">
                        <span>Rincian Tagihan Ekspedisi (Invoice Summary)</span>
                        <span class="text-[10px] font-semibold text-slate-500 lowercase">b2b commercial invoice</span>
                    </h4>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>1. Tarif Jasa Ekspedisi / Freight:</span>
                            <span class="font-bold text-slate-900 font-mono tabular-nums" x-text="'Rp ' + (tarifFreight || 0).toLocaleString('id-ID')">Rp 0</span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600">
                            <span>2. Jasa Dokumen (PPJK / Handling Fee):</span>
                            <span class="font-bold text-slate-900 font-mono tabular-nums" x-text="'Rp ' + (jasaDokumen || 0).toLocaleString('id-ID')">Rp 0</span>
                        </div>

                        <div class="flex items-center justify-between text-slate-700 font-semibold bg-slate-100/80 p-1.5 rounded">
                            <span>Total Jasa (Freight + Dokumen):</span>
                            <span class="font-bold text-slate-900 font-mono tabular-nums" x-text="'Rp ' + totalJasa.toLocaleString('id-ID')">Rp 0</span>
                        </div>

                        <div class="pt-2 border-t border-slate-300 flex items-center justify-between">
                            <div>
                                <span class="text-xs font-extrabold uppercase text-slate-800 block">TOTAL TAGIHAN INVOICE (RP):</span>
                                <span class="text-[10px] text-slate-400">Total yang ditagihkan pada Commercial Invoice</span>
                            </div>
                            <span class="text-2xl font-black text-blue-700 font-mono tabular-nums" x-text="'Rp ' + totalTagihan.toLocaleString('id-ID')">
                                Rp 0
                            </span>
                        </div>

                        <div class="text-[10px] text-amber-700 bg-amber-50 p-2 rounded border border-amber-200">
                            * Pajak pabean (BM, PPH, PPN) tersimpan khusus untuk <strong>Dokumen Kepabeanan Pabean</strong> dan tidak dicantumkan pada Commercial Invoice.
                        </div>
                    </div>

                    <!-- Hidden Inputs untuk Submit Backend -->
                    <input type="hidden" name="dpp" :value="totalJasa || 0">
                    <input type="hidden" name="ppn" :value="0">
                    <input type="hidden" name="total_tarif" :value="totalTagihan">
                    <input type="hidden" name="tarif_freight" :value="tarifFreight || 0">
                    <input type="hidden" name="jasa_dokumen" :value="jasaDokumen || 0">
                    <input type="hidden" name="harga_bm" :value="hargaBm || 0">
                    <input type="hidden" name="persen_bm" :value="persenBm || 0">
                    <input type="hidden" name="total_bm" :value="calculatedBm || 0">
                    <input type="hidden" name="harga_pph" :value="hargaPph || 0">
                    <input type="hidden" name="persen_pph" :value="persenPph || 0">
                    <input type="hidden" name="total_pph" :value="calculatedPph || 0">
                    <input type="hidden" name="harga_ppn" :value="hargaPpn || 0">
                    <input type="hidden" name="persen_ppn" :value="persenPpn || 0">
                    <input type="hidden" name="total_ppn" :value="calculatedPpn || 0">
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Bawah Form -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('dashboard.cs') }}" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-800 bg-white border border-slate-300 rounded-xl shadow-2xs hover:bg-slate-50 transition-colors">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md hover:shadow-lg transition-all flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span>Simpan & Terbitkan Resi / Invoice B2B</span>
            </button>
        </div>
    </form>
</div>

<!-- Logika Alpine.js Booking B2B & FTZ -->
<script>
    function bookingApp() {
        return {
            isVendor: false,

            // ── MODA LAYANAN & KONTAINER STATE ──────────────────────────
            modaLayanan: 'Darat (Land Freight) - Min. 100 Kg',
            portOfLoading: 'Pelabuhan Batu Ampar',
            portOfDischarge: 'Pelabuhan Tanjung Priok',

            get isFcl() {
                return this.modaLayanan === 'Laut FCL (Full Container)';
            },
            get showKapal() {
                return this.modaLayanan.includes('Laut');
            },
            get showMaskapai() {
                return this.modaLayanan.includes('Udara') && !this.modaLayanan.includes('Laut');
            },

            // Kontainer
            withContainer: false,
            ukuranKontainer: 'Container 20 Feet',
            jumlahKontainer: 1,
            containerList: [''],
            bulkPasteInput: '',

            get containerString() {
                return this.containerList.map(s => s.trim().toUpperCase()).filter(s => s.length > 0).join(', ');
            },

            syncContainerString() {
                // Trigger Alpine reactivity
            },

            syncContainerCount() {
                let targetCount = parseInt(this.jumlahKontainer) || 1;
                if (targetCount < 1) targetCount = 1;
                this.jumlahKontainer = targetCount;
                while (this.containerList.length < targetCount) {
                    this.containerList.push('');
                }
                if (this.containerList.length > targetCount) {
                    this.containerList = this.containerList.slice(0, targetCount);
                }
            },

            addContainerSlot() {
                this.containerList.push('');
                this.jumlahKontainer = this.containerList.length;
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            },

            removeContainerSlot(index) {
                if (this.containerList.length > 1) {
                    this.containerList.splice(index, 1);
                    this.jumlahKontainer = this.containerList.length;
                }
            },

            applyBulkPaste() {
                if (!this.bulkPasteInput || !this.bulkPasteInput.trim()) return;
                const parts = this.bulkPasteInput.split(/[,\n\r\t\s]+/).map(s => s.trim().toUpperCase()).filter(s => s.length > 0);
                if (parts.length > 0) {
                    this.containerList = parts;
                    this.jumlahKontainer = parts.length;
                    this.bulkPasteInput = '';
                }
            },

            onModaChange() {
                const moda = this.modaLayanan;
                if (moda === 'Laut FCL (Full Container)') {
                    this.withContainer = true;
                } else {
                    this.withContainer = false;
                }
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            },

            onContainerToggle() {
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            },

            // ── ITEM BARANG ─────────────────────────────────────────────
            items: [
                {
                    deskripsi: '',
                    qty: 1,
                    panjang: 0,
                    lebar: 0,
                    tinggi: 0,
                    berat: 0
                }
            ],

            addItem() {
                this.items.push({
                    deskripsi: '',
                    qty: 1,
                    panjang: 0,
                    lebar: 0,
                    tinggi: 0,
                    berat: 0
                });
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            },

            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },

            get totalQty() {
                return this.items.reduce((sum, it) => sum + (parseInt(it.qty) || 0), 0);
            },

            get totalBeratKargo() {
                return this.items.reduce((sum, it) => sum + (parseFloat(it.berat) || 0), 0);
            },

            // ── KEUANGAN & PAJAK KEPABEANAN (BM, PPH, PPN) ─────────────
            hargaBm: 0,
            persenBm: 5,

            hargaPph: 0,
            persenPph: 2.5,

            hargaPpn: 0,
            persenPpn: 11,
            fasilitasFtz: true,

            tarifFreight: 0,
            jasaDokumen: 0,

            syncAllHarga(val) {
                this.hargaBm = val;
                this.hargaPph = val;
                this.hargaPpn = val;
            },

            get calculatedBm() {
                let subtotal = (parseFloat(this.hargaBm) || 0) * this.totalQty;
                return Math.round(subtotal * (parseFloat(this.persenBm) || 0) / 100);
            },

            get calculatedPph() {
                let subtotal = (parseFloat(this.hargaPph) || 0) * this.totalQty;
                return Math.round(subtotal * (parseFloat(this.persenPph) || 0) / 100);
            },

            get calculatedPpn() {
                if (this.fasilitasFtz) return 0;
                let subtotal = (parseFloat(this.hargaPpn) || 0) * this.totalQty;
                return Math.round(subtotal * (parseFloat(this.persenPpn) || 0) / 100);
            },

            get totalPajak() {
                return this.calculatedBm + this.calculatedPph + this.calculatedPpn;
            },

            get totalJasa() {
                let freight = parseFloat(this.tarifFreight) || 0;
                let dok = parseFloat(this.jasaDokumen) || 0;
                return freight + dok;
            },

            get totalTagihan() {
                return this.totalJasa;
            },

            // ── WILAYAH INDONESIA & DROPDOWN BERJENJANG ─────────────────
            kotaAsal: 'BATAM',
            kotaTujuan: 'JAKARTA',

            senderProvName: 'KEPULAUAN RIAU',
            senderRegName: 'KOTA BATAM',
            senderKecName: 'Batu Ampar',

            receiverProvName: 'DKI JAKARTA',
            receiverRegName: 'KOTA JAKARTA UTARA',
            receiverKecName: 'Tanjung Priok',

            vendorProvName: 'KEPULAUAN RIAU',
            vendorRegName: 'KOTA BATAM',
            vendorKecName: 'Batu Ampar',

            indonesiaData: {
                'KEPULAUAN RIAU': ['KOTA BATAM', 'KOTA TANJUNGPINANG', 'KABUPATEN BINTAN', 'KABUPATEN KARIMUN', 'KABUPATEN NATUNA', 'KABUPATEN LINGGA', 'KABUPATEN KEPULAUAN ANAMBAS'],
                'DKI JAKARTA': ['KOTA JAKARTA PUSAT', 'KOTA JAKARTA UTARA', 'KOTA JAKARTA BARAT', 'KOTA JAKARTA SELATAN', 'KOTA JAKARTA TIMUR', 'KABUPATEN KEPULAUAN SERIBU'],
                'SUMATERA SELATAN': ['KOTA PALEMBANG', 'KOTA PRABUMULIH', 'KOTA LUBUKLINGGAU', 'KOTA PAGAR ALAM', 'KABUPATEN BANYUASIN', 'KABUPATEN OGAN KOMERING ILIR', 'KABUPATEN OGAN ILIR', 'KABUPATEN MUARA ENIM', 'KABUPATEN LAHAT', 'KABUPATEN MUSI BANYUASIN', 'KABUPATEN MUSI RAWAS', 'KABUPATEN OKU', 'KABUPATEN OKU TIMUR', 'KABUPATEN OKU SELATAN', 'KABUPATEN EMPAT LAWANG', 'KABUPATEN PENUKAL ABAB LEMATANG ILIR', 'KABUPATEN MUSI RAWAS UTARA'],
                'JAWA BARAT': ['KOTA BANDUNG', 'KOTA BEKASI', 'KOTA BOGOR', 'KOTA DEPOK', 'KOTA CIMAHI', 'KOTA TASIKMALAYA', 'KOTA CIREBON', 'KOTA SUKABUMI', 'KOTA BANJAR', 'KABUPATEN BOGOR', 'KABUPATEN BEKASI', 'KABUPATEN KARAWANG', 'KABUPATEN PURWAKARTA', 'KABUPATEN SUBANG', 'KABUPATEN BANDUNG', 'KABUPATEN BANDUNG BARAT', 'KABUPATEN SUMEDANG', 'KABUPATEN GARUT', 'KABUPATEN TASIKMALAYA', 'KABUPATEN CIAMIS', 'KABUPATEN KUNINGAN', 'KABUPATEN CIREBON', 'KABUPATEN MAJALENGKA', 'KABUPATEN INDRAMAYU', 'KABUPATEN CIANJUR', 'KABUPATEN SUKABUMI', 'KABUPATEN PANGANDARAN'],
                'JAWA TIMUR': ['KOTA SURABAYA', 'KOTA MALANG', 'KOTA SIDOARJO', 'KOTA GRESIK', 'KOTA KEDIRI', 'KOTA BLITAR', 'KOTA MADIUN', 'KOTA PROBOLINGGO', 'KOTA PASURUAN', 'KOTA MOJOKERTO', 'KOTA BATU', 'KABUPATEN SIDOARJO', 'KABUPATEN GRESIK', 'KABUPATEN PASURUAN', 'KABUPATEN MOJOKERTO', 'KABUPATEN MALANG', 'KABUPATEN BANYUWANGI', 'KABUPATEN JEMBER'],
                'SUMATERA UTARA': ['KOTA MEDAN', 'KOTA BINJAI', 'KOTA TEBING TINGGI', 'KOTA PEMATANGSIANTAR', 'KOTA TANJUNGBALAI', 'KOTA SIBOLGA', 'KOTA PADANGSIDIMPUAN', 'KOTA GUNUNGSITOLI', 'KABUPATEN DELI SERDANG', 'KABUPATEN KARO', 'KABUPATEN SIMALUNGUN', 'KABUPATEN ASAHAN', 'KABUPATEN LABUHANBATU'],
                'RIAU': ['KOTA PEKANBARU', 'KOTA DUMAI', 'KABUPATEN KAMPAR', 'KABUPATEN BENGKALIS', 'KABUPATEN SIAK', 'KABUPATEN INDRAGIRI HILIR', 'KABUPATEN INDRAGIRI HULU', 'KABUPATEN PELALAWAN', 'KABUPATEN ROKAN HILIR', 'KABUPATEN ROKAN HULU', 'KABUPATEN KUANTAN SINGINGI', 'KABUPATEN KEPULAUAN MERANTI'],
                'BANTEN': ['KOTA TANGERANG', 'KOTA TANGERANG SELATAN', 'KOTA CILEGON', 'KOTA SERANG', 'KABUPATEN TANGERANG', 'KABUPATEN SERANG', 'KABUPATEN LEBAK', 'KABUPATEN PANDEGLANG'],
                'JAWA TENGAH': ['KOTA SEMARANG', 'KOTA SURAKARTA (SOLO)', 'KOTA MAGELANG', 'KOTA SALATIGA', 'KOTA PEKALONGAN', 'KOTA TEGAL', 'KABUPATEN KUDUS', 'KABUPATEN PATI', 'KABUPATEN JEPARA', 'KABUPATEN DEMAK', 'KABUPATEN KENDAL', 'KABUPATEN BATANG', 'KABUPATEN BANYUMAS', 'KABUPATEN CILACAP'],
                'KALIMANTAN TIMUR': ['KOTA BALIKPAPAN', 'KOTA SAMARINDA', 'KOTA BONTANG', 'KABUPATEN KUTAI KARTANEGARA', 'KABUPATEN KUTAI TIMUR', 'KABUPATEN PASER', 'KABUPATEN BERAU', 'KABUPATEN PENAJAM PASER UTARA (IKN)'],
                'SULAWESI SELATAN': ['KOTA MAKASSAR', 'KOTA PAREPARE', 'KOTA PALOPO', 'KABUPATEN GOWA', 'KABUPATEN MAROS', 'KABUPATEN PANGKAJENE DAN KEPULAUAN', 'KABUPATEN BONE', 'KABUPATEN BULUKUMBA', 'KABUPATEN WAJO', 'KABUPATEN LUWU'],
                'BALI': ['KOTA DENPASAR', 'KABUPATEN BADUNG', 'KABUPATEN GIANYAR', 'KABUPATEN TABANAN', 'KABUPATEN BULELENG', 'KABUPATEN KLUNGKUNG', 'KABUPATEN KARANGASEM', 'KABUPATEN BANGLI', 'KABUPATEN JEMBRANA'],
                'D.I. YOGYAKARTA': ['KOTA YOGYAKARTA', 'KABUPATEN SLEMAN', 'KABUPATEN BANTUL', 'KABUPATEN GUNUNGKIDUL', 'KABUPATEN KULON PROGO'],
                'LAMPUNG': ['KOTA BANDAR LAMPUNG', 'KOTA METRO', 'KABUPATEN LAMPUNG SELATAN', 'KABUPATEN LAMPUNG TENGAH', 'KABUPATEN LAMPUNG UTARA', 'KABUPATEN LAMPUNG TIMUR'],
                'JAMBI': ['KOTA JAMBI', 'KOTA SUNGAI PENUH', 'KABUPATEN MUARO JAMBI', 'KABUPATEN BATANGHARI', 'KABUPATEN TANJUNG JABUNG BARAT', 'KABUPATEN TANJUNG JABUNG TIMUR'],
                'SUMATERA BARAT': ['KOTA PADANG', 'KOTA BUKITTINGGI', 'KOTA PAYAKUMBUH', 'KOTA PARIAMAN', 'KABUPATEN PADANG PARIAMAN', 'KABUPATEN AGAM'],
                'ACEH': ['KOTA BANDA ACEH', 'KOTA LHOKSEUMAWE', 'KOTA SABANG', 'KOTA LANGSA', 'KABUPATEN ACEH BESAR', 'KABUPATEN ACEH UTARA'],
                'KALIMANTAN BARAT': ['KOTA PONTIANAK', 'KOTA SINGKAWANG', 'KABUPATEN KUBU RAYA', 'KABUPATEN MEMPAWAH', 'KABUPATEN SAMBAS', 'KABUPATEN KETAPANG'],
                'KALIMANTAN SELATAN': ['KOTA BANJARMASIN', 'KOTA BANJARBARU', 'KABUPATEN BANJAR', 'KABUPATEN TANAH BUMBU', 'KABUPATEN KOTABARU'],
                'SULAWESI UTARA': ['KOTA MANADO', 'KOTA BITUNG', 'KOTA TOMOHON', 'KABUPATEN MINAHASA', 'KABUPATEN MINAHASA UTARA'],
                'PAPUA': ['KOTA JAYAPURA', 'KABUPATEN JAYAPURA', 'KABUPATEN BIAK NUMFOR', 'KABUPATEN SARMI'],
                'PAPUA BARAT DAYA': ['KOTA SORONG', 'KABUPATEN SORONG', 'KABUPATEN RAJA AMPAT']
            },

            indonesiaDistricts: {
                'KOTA BATAM': ['Batu Ampar', 'Batam Kota', 'Sekupang', 'Nongsa', 'Sei Beduk', 'Lubuk Baja', 'Bengkong', 'Sagulung', 'Batu Aji', 'Belakang Padang', 'Bulang', 'Galang'],
                'KOTA TANJUNGPINANG': ['Tanjungpinang Kota', 'Tanjungpinang Barat', 'Tanjungpinang Timur', 'Bukit Bestari'],
                'KABUPATEN BINTAN': ['Bintan Utara (Tanjung Uban)', 'Bintan Timur (Kijang)', 'Teluk Sebong (Lagoi)', 'Seri Kuala Lobam (Lobam)', 'Gunung Kijang', 'Teluk Bintan', 'Toapaya'],
                'KABUPATEN KARIMUN': ['Karimun', 'Meral', 'Tebing', 'Kundur', 'Meral Barat'],
                'KOTA JAKARTA UTARA': ['Tanjung Priok', 'Penjaringan', 'Koja', 'Kelapa Gading', 'Cilincing', 'Pademangan'],
                'KOTA JAKARTA PUSAT': ['Gambir', 'Tanah Abang', 'Menteng', 'Senen', 'Cempaka Putih', 'Johar Baru', 'Kemayoran', 'Sawah Besar'],
                'KOTA JAKARTA BARAT': ['Cengkareng', 'Grogol Petamburan', 'Kalideres', 'Kebon Jeruk', 'Kembangan', 'Palmerah', 'Taman Sari', 'Tambora'],
                'KOTA JAKARTA SELATAN': ['Kebayoran Baru', 'Kebayoran Lama', 'Pesanggrahan', 'Cilandak', 'Pasar Minggu', 'Jagakarsa', 'Mampang Prapatan', 'Pancoran', 'Tebet', 'Setiabudi'],
                'KOTA JAKARTA TIMUR': ['Matraman', 'Pulo Gadung', 'Jatinegara', 'Duren Sawit', 'Kramat Jati', 'Makasar', 'Pasar Rebo', 'Ciracas', 'Cipayung', 'Cakung'],
                'KOTA SURABAYA': ['Tegalsari', 'Genteng', 'Bubutan', 'Simokerto', 'Pabean Cantikan', 'Wonokromo', 'Sawahan', 'Gubeng', 'Rungkut', 'Tandes', 'Krembangan', 'Kenjeran'],
                'KOTA MEDAN': ['Medan Kota', 'Medan Belawan', 'Medan Deli', 'Medan Labuhan', 'Medan Marelan', 'Medan Barat', 'Medan Timur', 'Medan Petisah', 'Medan Baru', 'Medan Sunggal'],
                'KOTA BANDUNG': ['Andir', 'Astana Anyar', 'Babakan Ciparay', 'Bandung Kidul', 'Bandung Kulon', 'Bandung Wetan', 'Batununggal', 'Bojongloa Kaler', 'Coblong', 'Kiaracondong', 'Regol', 'Sukajadi'],
                'KOTA BEKASI': ['Bekasi Barat', 'Bekasi Timur', 'Bekasi Utara', 'Bekasi Selatan', 'Rawa Lumbu', 'Medan Satria', 'Bantar Gebang', 'Pondok Gede', 'Jatiasih', 'Mustika Jaya'],
                'KOTA TANGERANG': ['Tangerang', 'Batuceper', 'Benda', 'Cibodas', 'Ciledug', 'Cipondoh', 'Jatiuwung', 'Karawaci', 'Periuk', 'Pinang'],
                'KOTA SEMARANG': ['Semarang Tengah', 'Semarang Utara', 'Semarang Selatan', 'Semarang Barat', 'Semarang Timur', 'Gajahmungkur', 'Candisari', 'Banyumanik', 'Tembalang', 'Genuk'],
                'KOTA PEKANBARU': ['Pekanbaru Kota', 'Sukajadi', 'Lima Puluh', 'Senapelan', 'Rumbai', 'Bukit Raya', 'Tampan', 'Marpoyan Damai', 'Payung Sekaki'],
                'KOTA PALEMBANG': ['Ilir Barat I', 'Ilir Barat II', 'Ilir Timur I', 'Ilir Timur II', 'Sukarami', 'Sako', 'Kemuning', 'Kalidoni', 'Plaju', 'Seberang Ulu I'],
                'KOTA MAKASSAR': ['Mariso', 'Mamajang', 'Makassar', 'Ujung Pandang', 'Wajo', 'Bontoala', 'Tallo', 'Ujung Tanah', 'Panakkukang', 'Tamalate', 'Biringkanaya'],
                'KOTA BALIKPAPAN': ['Balikpapan Kota', 'Balikpapan Selatan', 'Balikpapan Tengah', 'Balikpapan Utara', 'Balikpapan Barat', 'Balikpapan Timur']
            },

            getDistrictsFor(cityName) {
                if (!cityName) return ['Pusat', 'Barat', 'Timur', 'Selatan', 'Utara'];
                const upper = cityName.toUpperCase().trim();
                if (this.indonesiaDistricts[upper]) {
                    return this.indonesiaDistricts[upper];
                }
                const clean = upper.replace('KOTA ', '').replace('KABUPATEN ', '');
                return [clean + ' Kota', clean + ' Barat', clean + ' Timur', clean + ' Selatan', clean + ' Utara'];
            },

            init() {
                this.$nextTick(() => {
                    this.populateSenderCities();
                    this.populateReceiverCities();
                    if (this.isVendor) {
                        this.populateVendorCities();
                    }
                    if (window.lucide) lucide.createIcons();
                });

                this.$watch('isVendor', (val) => {
                    if (val) {
                        this.$nextTick(() => {
                            this.populateVendorCities();
                            if (window.lucide) lucide.createIcons();
                        });
                    }
                });
            },

            populateSenderCities() {
                const el = this.$refs.senderCitySelect;
                if (!el) return;
                const cities = this.indonesiaData[this.senderProvName] || [this.senderProvName + ' Kota'];
                el.innerHTML = '<option value="">-- Pilih Kota/Kab --</option>';
                cities.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    if (c === this.senderRegName) opt.selected = true;
                    el.appendChild(opt);
                });
                if (!cities.includes(this.senderRegName) && cities.length > 0) {
                    this.senderRegName = cities[0];
                    el.value = cities[0];
                }
                this.populateSenderDistricts();
            },

            populateSenderDistricts() {
                const el = this.$refs.senderDistSelect;
                if (!el) return;
                const districts = this.getDistrictsFor(this.senderRegName);
                el.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                districts.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d;
                    opt.textContent = d;
                    if (d === this.senderKecName) opt.selected = true;
                    el.appendChild(opt);
                });
                if (!districts.includes(this.senderKecName) && districts.length > 0) {
                    this.senderKecName = districts[0];
                    el.value = districts[0];
                }
            },

            populateReceiverCities() {
                const el = this.$refs.receiverCitySelect;
                if (!el) return;
                const cities = this.indonesiaData[this.receiverProvName] || [this.receiverProvName + ' Kota'];
                el.innerHTML = '<option value="">-- Pilih Kota/Kab --</option>';
                cities.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    if (c === this.receiverRegName) opt.selected = true;
                    el.appendChild(opt);
                });
                if (!cities.includes(this.receiverRegName) && cities.length > 0) {
                    this.receiverRegName = cities[0];
                    el.value = cities[0];
                }
                this.populateReceiverDistricts();
            },

            populateReceiverDistricts() {
                const el = this.$refs.receiverDistSelect;
                if (!el) return;
                const districts = this.getDistrictsFor(this.receiverRegName);
                el.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                districts.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d;
                    opt.textContent = d;
                    if (d === this.receiverKecName) opt.selected = true;
                    el.appendChild(opt);
                });
                if (!districts.includes(this.receiverKecName) && districts.length > 0) {
                    this.receiverKecName = districts[0];
                    el.value = districts[0];
                }
            },

            populateVendorCities() {
                const el = this.$refs.vendorCitySelect;
                if (!el) return;
                const cities = this.indonesiaData[this.vendorProvName] || [this.vendorProvName + ' Kota'];
                el.innerHTML = '<option value="">-- Pilih Kota/Kab --</option>';
                cities.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    if (c === this.vendorRegName) opt.selected = true;
                    el.appendChild(opt);
                });
                if (!cities.includes(this.vendorRegName) && cities.length > 0) {
                    this.vendorRegName = cities[0];
                    el.value = cities[0];
                }
                this.populateVendorDistricts();
            },

            populateVendorDistricts() {
                const el = this.$refs.vendorDistSelect;
                if (!el) return;
                const districts = this.getDistrictsFor(this.vendorRegName);
                el.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                districts.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d;
                    opt.textContent = d;
                    if (d === this.vendorKecName) opt.selected = true;
                    el.appendChild(opt);
                });
                if (!districts.includes(this.vendorKecName) && districts.length > 0) {
                    this.vendorKecName = districts[0];
                    el.value = districts[0];
                }
            },

            onSenderProvChange() {
                this.populateSenderCities();
            },

            onSenderRegChange(val) {
                this.senderRegName = val;
                this.populateSenderDistricts();
            },

            onReceiverProvChange() {
                this.populateReceiverCities();
            },

            onReceiverRegChange(val) {
                this.receiverRegName = val;
                this.populateReceiverDistricts();
            },

            onVendorProvChange() {
                this.populateVendorCities();
            },

            onVendorRegChange(val) {
                this.vendorRegName = val;
                this.populateVendorDistricts();
            }
        }
    }
</script>
@endsection
