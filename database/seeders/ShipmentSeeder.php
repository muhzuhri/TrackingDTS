<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Payment;
use App\Models\ShipmentHistory;
use Carbon\Carbon;

class ShipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Buat User CS, Admin, Manager jika belum ada
        $csUser = User::updateOrCreate(
            ['username' => 'cs_sarah'],
            [
                'name' => 'Sarah Amanda',
                'email' => 'cs@dtslogistics.co.id',
                'password' => Hash::make('password123'),
                'role' => 'cs',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'admin_bambang'],
            [
                'name' => 'Bambang Triyono',
                'email' => 'admin@dtslogistics.co.id',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'mgr_hendra'],
            [
                'name' => 'Ir. Hendra Gunawan',
                'email' => 'manager@dtslogistics.co.id',
                'password' => Hash::make('password123'),
                'role' => 'manager',
                'is_active' => true,
            ]
        );

        // 2. Data Sampel Pengiriman Khas Batam B2B & FTZ
        // Sampel 1: Batam -> Jakarta (Dalam Perjalanan)
        $shipment1 = Shipment::updateOrCreate(
            ['no_resi' => 'DTS-01112026001'],
            [
                'pengirim_nama' => 'PT Schneider Electric Batam',
                'pengirim_telepon' => '0778-462111',
                'pengirim_npwp' => '01.428.910.4-215.000',
                'pengirim_pic' => 'Budi Santoso (Logistics Manager)',
                'pengirim_alamat' => 'Batamindo Industrial Park Lot 1-4, Jl. Rasamala No. 1',
                'pengirim_provinsi' => 'KEPULAUAN RIAU',
                'pengirim_kota' => 'KOTA BATAM',
                'pengirim_kecamatan' => 'SEI BEDUK',
                'pengirim_kelurahan' => 'MUKAKUNING',
                'pengirim_kodepos' => '29433',

                'penerima_nama' => 'PT Telekomunikasi Indonesia Tbk (Telkom Akses Cakung)',
                'penerima_telepon' => '021-4682001',
                'penerima_npwp' => '01.000.013.1-093.000',
                'penerima_pic' => 'Herman Wijaya (Procurement)',
                'penerima_alamat' => 'Kawasan Pergudangan Bizpark Cakung Blok A-9, Jl. Raya Penggilingan',
                'penerima_provinsi' => 'DKI JAKARTA',
                'penerima_kota' => 'KOTA JAKARTA TIMUR',
                'penerima_kecamatan' => 'CAKUNG',
                'penerima_kelurahan' => 'PENGGILINGAN',
                'penerima_kodepos' => '13940',

                'no_po_pelanggan' => 'P00005-BTM',
                'no_invoice_pelanggan' => 'IC/2026/00002',

                'moda_layanan' => 'Laut FCL',
                'kota_asal' => 'Batam (Hub Batu Ampar)',
                'kota_tujuan' => 'Jakarta (Tanjung Priok)',
                'port_of_loading' => 'Batu Ampar Port, Batam',
                'port_of_discharge' => 'Tanjung Priok, Jakarta',
                'nama_kapal' => 'Kapal MV Nusantara Carrier',
                'no_voyage' => 'Voy 24/2026',
                'no_bl' => '1262/SUJ/JKT/XI/2026',
                'freight_terms' => 'Freight Prepaid',
                'etd' => Carbon::now()->subDays(2)->format('Y-m-d'),
                'eta' => Carbon::now()->addDays(1)->format('Y-m-d'),

                'no_kontainer' => 'DTSU-882910-4',
                'total_pcs' => 24,
                'total_berat' => 8400.00,
                'total_volume' => 32.500,

                'no_faktur_pajak' => '07002600497719967',
                'fasilitas_ftz' => true,
                'dpp' => 14500000.00,
                'ppn' => 0.00,
                'total_tarif' => 14500000.00,
                'tanggal_jatuh_tempo' => Carbon::now()->addDays(30)->format('Y-m-d'),

                'tanggal_rencana' => Carbon::now()->subDays(3)->format('Y-m-d'),
                'status' => 'In Transit',
                'status_bea_cukai' => 'PPFTZ-03 Selesai (Jalur Hijau)',
                'created_by' => $csUser->id,
            ]
        );

        $shipment1->items()->delete();
        $shipment1->items()->createMany([
            [
                'deskripsi' => 'Panel Switchgear 400V Medium Voltage',
                'hs_code' => '8537.10.92',
                'qty_unit' => 10,
                'qty_pkg' => 4,
                'jenis_kemasan' => 'Wooden Crate',
                'shipping_marks' => 'TELKOM-JKT / CRATE #1-4 / HANDLE WITH CARE',
                'qty' => 10,
                'panjang' => 180.00,
                'lebar' => 120.00,
                'tinggi' => 200.00,
                'berat' => 4500.00,
                'volume_cbm' => 17.280,
            ],
            [
                'deskripsi' => 'Inverter Solar & Power Distribution Unit',
                'hs_code' => '8504.40.90',
                'qty_unit' => 14,
                'qty_pkg' => 6,
                'jenis_kemasan' => 'Pallet',
                'shipping_marks' => 'TELKOM-JKT / PALLET #1-6 / KEEP DRY',
                'qty' => 14,
                'panjang' => 120.00,
                'lebar' => 100.00,
                'tinggi' => 150.00,
                'berat' => 3900.00,
                'volume_cbm' => 10.800,
            ],
        ]);

        $shipment1->payment()->updateOrCreate([], [
            'no_invoice' => 'INV-01112026001',
            'jumlah' => 14500000.00,
            'metode_pembayaran' => 'Transfer Bank BCA',
            'tanggal_pembayaran' => Carbon::now()->subDays(2),
            'status_pembayaran' => 'Paid',
        ]);

        $shipment1->history()->delete();
        $shipment1->history()->createMany([
            [
                'status' => 'Cast Off - Kapal Berlayar Menuju Jakarta',
                'lokasi' => 'Pelabuhan Batu Ampar, Batam',
                'keterangan' => 'Kapal MV Nusantara Carrier Voy 24/2026 cast off dari dermaga 02 Batu Ampar. Segel utuh.',
                'updated_by' => 'Supervisor Port (Bambang)',
                'created_at' => Carbon::now()->subDays(1),
            ],
            [
                'status' => 'NPE PPFTZ-03 Diterbitkan (Jalur Hijau)',
                'lokasi' => 'KPU Bea Cukai Tipe B Batam',
                'keterangan' => 'Persetujuan pabean pengeluaran barang FTZ Batam ke TLDDP (07002600497719967).',
                'updated_by' => 'Customs Broker DTS',
                'created_at' => Carbon::now()->subDays(2),
            ],
            [
                'status' => 'Booking Kargo Diterima & Pemuatan Kontainer',
                'lokasi' => 'Loket CS Hub Batu Ampar',
                'keterangan' => 'Pendaftaran booking baru diverifikasi. Stuffing kontainer DTSU-882910-4 selesai.',
                'updated_by' => 'Sarah Amanda',
                'created_at' => Carbon::now()->subDays(3),
            ],
        ]);

        // Sampel 2: Batam -> Makassar (Booking / Pabean)
        $shipment2 = Shipment::updateOrCreate(
            ['no_resi' => 'DTS-01112026002'],
            [
                'pengirim_nama' => 'PT McDermott Indonesia Batam',
                'pengirim_telepon' => '0778-411222',
                'pengirim_npwp' => '01.325.889.2-215.000',
                'pengirim_pic' => 'David Siregar',
                'pengirim_alamat' => 'Jl. Bawal No. 1, Batu Ampar',
                'pengirim_provinsi' => 'KEPULAUAN RIAU',
                'pengirim_kota' => 'KOTA BATAM',
                'pengirim_kecamatan' => 'BATU AMPAR',
                'pengirim_kelurahan' => 'SUNGAI JODOH',
                'pengirim_kodepos' => '29432',

                'penerima_nama' => 'PT Petrosea Tbk (Makassar Logistics Yard)',
                'penerima_telepon' => '0411-891022',
                'penerima_npwp' => '01.002.441.2-801.000',
                'penerima_pic' => 'Andi Samsul',
                'penerima_alamat' => 'Kawasan Industri Makassar (KIMA) Kav. 12, Daya',
                'penerima_provinsi' => 'SULAWESI SELATAN',
                'penerima_kota' => 'KOTA MAKASSAR',
                'penerima_kecamatan' => 'BIRINGKANAYA',
                'penerima_kelurahan' => 'DAYA',
                'penerima_kodepos' => '90243',

                'no_po_pelanggan' => 'PO-PTRS-2026-88',
                'no_invoice_pelanggan' => 'MCD-INV-11029',

                'moda_layanan' => 'Laut FCL',
                'kota_asal' => 'Batam (Hub Kabil)',
                'kota_tujuan' => 'Makassar (Soekarno-Hatta)',
                'port_of_loading' => 'Kabil Port Industrial, Batam',
                'port_of_discharge' => 'Pelabuhan Soekarno Hatta, Makassar',
                'nama_kapal' => 'Kapal Spil Rahmat',
                'no_voyage' => 'Voy.88/2026',
                'no_bl' => 'SPIL/BTM-MKS/2026/0411',
                'freight_terms' => 'Freight Prepaid',
                'etd' => Carbon::now()->addDays(1)->format('Y-m-d'),
                'eta' => Carbon::now()->addDays(5)->format('Y-m-d'),

                'no_kontainer' => 'DTSU-990123-1',
                'total_pcs' => 8,
                'total_berat' => 16500.00,
                'total_volume' => 58.000,

                'no_faktur_pajak' => '07002600497720011',
                'fasilitas_ftz' => true,
                'dpp' => 28000000.00,
                'ppn' => 0.00,
                'total_tarif' => 28000000.00,
                'tanggal_jatuh_tempo' => Carbon::now()->addDays(14)->format('Y-m-d'),

                'tanggal_rencana' => Carbon::now()->format('Y-m-d'),
                'status' => 'Customs Clearance',
                'status_bea_cukai' => 'In Inspection',
                'created_by' => $csUser->id,
            ]
        );

        $shipment2->items()->delete();
        $shipment2->items()->createMany([
            [
                'deskripsi' => 'Fabricated Offshore Steel Spool & Flange Piping',
                'hs_code' => '7307.93.90',
                'qty_unit' => 8,
                'qty_pkg' => 4,
                'jenis_kemasan' => 'Steel Crate',
                'shipping_marks' => 'PETROSEA-MKS / SPOOL #01-08 / OIL & GAS PROJECT',
                'qty' => 8,
                'panjang' => 600.00,
                'lebar' => 220.00,
                'tinggi' => 220.00,
                'berat' => 16500.00,
                'volume_cbm' => 58.080,
            ],
        ]);

        $shipment2->payment()->updateOrCreate([], [
            'no_invoice' => 'INV-01112026002',
            'jumlah' => 28000000.00,
            'metode_pembayaran' => 'Transfer Bank Mandiri',
            'status_pembayaran' => 'Unpaid',
        ]);

        $shipment2->history()->delete();
        $shipment2->history()->createMany([
            [
                'status' => 'Pemeriksaan Dokumen Pabean PPFTZ-03',
                'lokasi' => 'Hanggar Bea Cukai Kabil Port',
                'keterangan' => 'Verifikasi manifest kargo fabrikasi pipa offshore.',
                'updated_by' => 'Bambang Triyono',
                'created_at' => Carbon::now()->subHours(2),
            ],
        ]);
    }
}
