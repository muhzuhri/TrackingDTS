@extends('layouts.public')

@section('title', 'Cek Tarif Pengiriman Kargo - PT Dinamik Transindo Solusi (DTS Batam)')

@section('content')
<!-- Header Banner with Architectural Grid Lines -->
<section class="relative bg-white py-14 lg:py-20 border-b border-slate-200 overflow-hidden">
    <div class="absolute inset-0 architectural-grid opacity-50 pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-700 mb-4">
                <i data-lucide="calculator" class="w-3.5 h-3.5"></i>
                Simulasi Biaya Transparan
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight">
                Kalkulator Estimasi Tarif Kargo Batam
            </h1>
            <p class="text-base sm:text-lg text-slate-600 mt-4 leading-relaxed">
                Hitung perkiraan biaya ekspedisi kargo Anda secara instan dari Kawasan Bebas Batam ke kota-kota tujuan di seluruh Indonesia berdasarkan berat atau volume CBM.
            </p>
        </div>
    </div>
</section>

<!-- Calculator Section (Interactive Alpine.js) -->
<section class="py-16 bg-slate-50 border-b border-slate-200"
         x-data="{
            origin: 'Batam (Hub Batu Ampar Port)',
            destination: 'Jakarta',
            mode: 'sea_lcl',
            weight: 50,
            length: 50,
            width: 40,
            height: 30,
            useDimensions: false,

            rates: {
                'Jakarta': { 'sea_lcl': 4500, 'sea_fcl_20': 9500000, 'sea_fcl_40': 17500000, 'air': 28500, 'land': 6500 },
                'Surabaya': { 'sea_lcl': 5500, 'sea_fcl_20': 12000000, 'sea_fcl_40': 21000000, 'air': 34000, 'land': 7500 },
                'Medan': { 'sea_lcl': 5000, 'sea_fcl_20': 11000000, 'sea_fcl_40': 19500000, 'air': 32000, 'land': 6000 },
                'Balikpapan': { 'sea_lcl': 7500, 'sea_fcl_20': 16500000, 'sea_fcl_40': 29000000, 'air': 48000, 'land': 12000 },
                'Makassar': { 'sea_lcl': 8000, 'sea_fcl_20': 17500000, 'sea_fcl_40': 31000000, 'air': 52000, 'land': 13500 },
                'Pekanbaru': { 'sea_lcl': 4200, 'sea_fcl_20': 8800000, 'sea_fcl_40': 16000000, 'air': 26000, 'land': 4500 },
                'Semarang': { 'sea_lcl': 5200, 'sea_fcl_20': 11500000, 'sea_fcl_40': 20000000, 'air': 33000, 'land': 7200 },
                'Pontianak': { 'sea_lcl': 6500, 'sea_fcl_20': 14000000, 'sea_fcl_40': 25000000, 'air': 41000, 'land': 9500 },
                'Palembang': { 'sea_lcl': 4800, 'sea_fcl_20': 10200000, 'sea_fcl_40': 18000000, 'air': 29000, 'land': 5200 },
                'Banjarmasin': { 'sea_lcl': 7200, 'sea_fcl_20': 15500000, 'sea_fcl_40': 27500000, 'air': 46000, 'land': 11500 },
            },

            get calculatedCBM() {
                let l = parseFloat(this.length) || 0;
                let w = parseFloat(this.width) || 0;
                let h = parseFloat(this.height) || 0;
                return ((l * w * h) / 1000000).toFixed(3);
            },

            get calculatedVolumetricWeight() {
                let l = parseFloat(this.length) || 0;
                let w = parseFloat(this.width) || 0;
                let h = parseFloat(this.height) || 0;
                // Rumus standar kargo udara: (L x W x H) / 6000. Untuk laut: / 4000
                let divider = this.mode === 'air' ? 6000 : 4000;
                return Math.round((l * w * h) / divider);
            },

            get effectiveWeight() {
                if (this.useDimensions) {
                    return Math.max(parseFloat(this.weight) || 1, this.calculatedVolumetricWeight);
                }
                return parseFloat(this.weight) || 1;
            },

            get calculatedTotal() {
                let destRates = this.rates[this.destination] || this.rates['Jakarta'];
                let baseRate = destRates[this.mode] || 4500;
                
                if (this.mode === 'sea_fcl_20' || this.mode === 'sea_fcl_40') {
                    let units = parseFloat(this.weight) || 1;
                    return baseRate * units;
                }
                
                return Math.round(this.effectiveWeight * baseRate);
            },

            formatRupiah(num) {
                return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }
         }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 shadow-xs">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                
                <!-- Left Form -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-lg font-bold text-slate-900">1. Parameter Pengiriman & Rute</h2>
                        <p class="text-xs text-slate-500">Tentukan lokasi muat dan pelabuhan / bandara tujuan.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Origin -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Hub Asal Batam (Origin)</label>
                            <select x-model="origin" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option>Batam (Hub Batu Ampar Port)</option>
                                <option>Batam (Kabil Industrial Logistics Hub)</option>
                                <option>Batam (Terminal Hang Nadim BTH)</option>
                                <option>Batam (Sekupang Ro-Ro Ferry Hub)</option>
                            </select>
                        </div>

                        <!-- Destination -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kota Tujuan (Destination)</label>
                            <select x-model="destination" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="Jakarta">Jakarta (Tanjung Priok / Halim / CGK)</option>
                                <option value="Surabaya">Surabaya (Tanjung Perak / SUB)</option>
                                <option value="Medan">Medan (Belawan / KNO)</option>
                                <option value="Balikpapan">Balikpapan (Semayang / BPN)</option>
                                <option value="Makassar">Makassar (Soekarno-Hatta / UPG)</option>
                                <option value="Pekanbaru">Pekanbaru (Ro-Ro / PKU)</option>
                                <option value="Semarang">Semarang (Tanjung Emas / SRG)</option>
                                <option value="Pontianak">Pontianak (Dwikora / PNK)</option>
                                <option value="Palembang">Palembang (Boom Baru / PLM)</option>
                                <option value="Banjarmasin">Banjarmasin (Trisakti / BDJ)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Mode -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Moda Layanan Logistik</label>
                        <select x-model="mode" class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="sea_lcl">Laut - Konsolidasi LCL (Tarif per Kilogram)</option>
                            <option value="sea_fcl_20">Laut - FCL Kontainer 20 Feet (Flat per Kontainer)</option>
                            <option value="sea_fcl_40">Laut - FCL Kontainer 40 Feet High Cube (Flat per Kontainer)</option>
                            <option value="air">Udara - Priority Air Cargo (Tarif per Kilogram)</option>
                            <option value="land">Darat - Truk Ro-Ro Antar-Pulau (Tarif per Kilogram)</option>
                        </select>
                    </div>

                    <!-- Berat & Dimensi -->
                    <div class="border-t border-slate-100 pt-4 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-bold text-slate-900">2. Berat & Dimensi Muatan</h2>
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-blue-600">
                                <input type="checkbox" x-model="useDimensions" class="rounded text-blue-600 focus:ring-blue-500">
                                <span>Hitung Dimensi Volume (CBM)</span>
                            </label>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                <span x-show="mode !== 'sea_fcl_20' && mode !== 'sea_fcl_40'">Berat Aktual (Kg) *</span>
                                <span x-show="mode === 'sea_fcl_20' || mode === 'sea_fcl_40'" x-cloak>Jumlah Unit Kontainer *</span>
                            </label>
                            <div class="relative">
                                <input type="number" x-model="weight" min="1" class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600 tabular-nums">
                                <span class="absolute right-3.5 top-2.5 text-xs font-bold text-slate-400">
                                    <span x-show="mode !== 'sea_fcl_20' && mode !== 'sea_fcl_40'">Kg</span>
                                    <span x-show="mode === 'sea_fcl_20' || mode === 'sea_fcl_40'" x-cloak>Unit Kontainer</span>
                                </span>
                            </div>
                        </div>

                        <!-- Dimensi Box jika dicentang -->
                        <div x-show="useDimensions && mode !== 'sea_fcl_20' && mode !== 'sea_fcl_40'" x-cloak class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-3">
                            <span class="text-xs font-bold text-slate-700 block">Dimensi Paket (Panjang x Lebar x Tinggi dalam cm):</span>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="text-[10px] text-slate-500 font-semibold uppercase block mb-1">Panjang (cm)</label>
                                    <input type="number" x-model="length" min="1" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded bg-white tabular-nums">
                                </div>
                                <div>
                                    <label class="text-[10px] text-slate-500 font-semibold uppercase block mb-1">Lebar (cm)</label>
                                    <input type="number" x-model="width" min="1" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded bg-white tabular-nums">
                                </div>
                                <div>
                                    <label class="text-[10px] text-slate-500 font-semibold uppercase block mb-1">Tinggi (cm)</label>
                                    <input type="number" x-model="height" min="1" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded bg-white tabular-nums">
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-600 pt-2 border-t border-slate-200">
                                <span>Volume Kargo: <strong class="text-slate-900 tabular-nums" x-text="calculatedCBM + ' m³ (CBM)'">0.060 m³</strong></span>
                                <span>Berat Volumetrik: <strong class="text-blue-700 tabular-nums" x-text="calculatedVolumetricWeight + ' Kg'">15 Kg</strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-lg bg-amber-50/70 border border-amber-200 text-xs text-amber-800">
                        <span class="font-bold">Ketentuan Regulasi FTZ:</span> Tarif di bawah adalah perkiraan uang tambang dasar antar-pulau. Dokumen kepabeanan PPFTZ-03 elektronik dapat dikonsolidasi bersama invoice resmi.
                    </div>
                </div>

                <!-- Right Result Card -->
                <div class="lg:col-span-5 bg-slate-50 rounded-2xl border border-slate-200 p-6 sm:p-8">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block mb-1">Ringkasan Estimasi Biaya</span>
                    
                    <div class="text-3xl sm:text-4xl font-extrabold text-blue-600 tabular-nums my-3">
                        <span x-text="formatRupiah(calculatedTotal)">Rp 225.000</span>
                    </div>

                    <div class="space-y-2.5 py-4 border-y border-slate-200 text-xs text-slate-600">
                        <div class="flex justify-between">
                            <span>Hub Asal:</span>
                            <span class="font-semibold text-slate-900 text-right truncate max-w-[180px]" x-text="origin">Batam Hub</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Kota Tujuan:</span>
                            <span class="font-bold text-slate-900" x-text="destination">Jakarta</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Layanan:</span>
                            <span class="font-semibold text-slate-900 capitalize" x-text="mode.replace(/_/g, ' ')">Laut LCL</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Berat Dihitung:</span>
                            <span class="font-bold text-slate-900 tabular-nums" x-text="effectiveWeight + ' Kg'">50 Kg</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Estimasi Lead Time:</span>
                            <span class="font-bold text-emerald-700">
                                <span x-show="mode === 'air'">24 - 48 Jam (Air Express)</span>
                                <span x-show="mode !== 'air'">3 - 5 Hari Kerja (Pelayaran)</span>
                            </span>
                        </div>
                    </div>

                    <div class="mt-6 space-y-3">
                        <a :href="'https://mail.google.com/mail/?view=cm&fs=1&to=sales@dinamiktransindo.com&su=' + encodeURIComponent('Permintaan Penawaran Resmi Pengiriman Kargo DTS - ' + origin + ' ke ' + destination) + '&body=' + encodeURIComponent('Halo Tim Sales PT DTS Batam,\n\nSaya ingin meminta penawaran resmi untuk pengiriman kargo dengan rincian berikut:\n\n• Asal: ' + origin + '\n• Tujuan: ' + destination + '\n• Moda Layanan: ' + mode.replace(/_/g, ' ').toUpperCase() + '\n• Berat / Unit: ' + effectiveWeight + (mode.includes('fcl') ? ' Unit Kontainer' : ' Kg') + (useDimensions ? ' (Volume: ' + calculatedCBM + ' CBM)' : '') + '\n• Estimasi Biaya Web: ' + formatRupiah(calculatedTotal) + '\n\nMohon informasi ketersediaan space dan jadwal keberangkatan terdekat.\n\nTerima kasih.')"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold text-sm shadow-sm transition-colors">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                            <span>Minta Penawaran Resmi via Gmail</span>
                        </a>

                        <p class="text-[11px] text-slate-400 text-center">Penawaran resmi tertulis mencakup faktur pajak 070 & dokumen PPFTZ-03.</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<!-- Section Tabel Referensi Tarif -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h3 class="text-xl font-bold text-slate-900 mb-2">Tabel Komparasi Rute Utama dari Batam</h3>
        <p class="text-xs text-slate-500 mb-6">Tarif dasar pengiriman kargo laut LCL reguler menuju kota industri utama.</p>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">Kota Tujuan</th>
                        <th class="py-3 px-4">Moda Laut LCL / Kg</th>
                        <th class="py-3 px-4">Kontainer FCL 20ft</th>
                        <th class="py-3 px-4">Udara Priority / Kg</th>
                        <th class="py-3 px-4">Lead Time Rata-rata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4 font-bold text-slate-900">Jakarta (Tanjung Priok)</td>
                        <td class="py-3 px-4 tabular-nums">Rp 4.500</td>
                        <td class="py-3 px-4 tabular-nums font-semibold">Rp 9.500.000</td>
                        <td class="py-3 px-4 tabular-nums">Rp 28.500</td>
                        <td class="py-3 px-4 text-emerald-700 font-semibold">2 - 3 Hari</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4 font-bold text-slate-900">Surabaya (Tanjung Perak)</td>
                        <td class="py-3 px-4 tabular-nums">Rp 5.500</td>
                        <td class="py-3 px-4 tabular-nums font-semibold">Rp 12.000.000</td>
                        <td class="py-3 px-4 tabular-nums">Rp 34.000</td>
                        <td class="py-3 px-4 text-emerald-700 font-semibold">3 - 4 Hari</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4 font-bold text-slate-900">Medan (Belawan)</td>
                        <td class="py-3 px-4 tabular-nums">Rp 5.000</td>
                        <td class="py-3 px-4 tabular-nums font-semibold">Rp 11.000.000</td>
                        <td class="py-3 px-4 tabular-nums">Rp 32.000</td>
                        <td class="py-3 px-4 text-emerald-700 font-semibold">2 - 3 Hari</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4 font-bold text-slate-900">Balikpapan (Semayang)</td>
                        <td class="py-3 px-4 tabular-nums">Rp 7.500</td>
                        <td class="py-3 px-4 tabular-nums font-semibold">Rp 16.500.000</td>
                        <td class="py-3 px-4 tabular-nums">Rp 48.000</td>
                        <td class="py-3 px-4 text-emerald-700 font-semibold">4 - 5 Hari</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4 font-bold text-slate-900">Makassar (Soekarno-Hatta)</td>
                        <td class="py-3 px-4 tabular-nums">Rp 8.000</td>
                        <td class="py-3 px-4 tabular-nums font-semibold">Rp 17.500.000</td>
                        <td class="py-3 px-4 tabular-nums">Rp 52.000</td>
                        <td class="py-3 px-4 text-emerald-700 font-semibold">5 - 6 Hari</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
