<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Fleet;
use App\Models\Shipment;
use App\Models\ShipmentDocument;
use Illuminate\Support\Facades\File;

class FleetAndDocumentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan direktori storage public/pod dan public/documents ada
        $podDir = storage_path('app/public/pod');
        $docsDir = storage_path('app/public/documents');
        if (!File::isDirectory($podDir)) {
            File::makeDirectory($podDir, 0755, true, true);
        }
        if (!File::isDirectory($docsDir)) {
            File::makeDirectory($docsDir, 0755, true, true);
        }

        // 1. Data Sampel Armada (Fleets)
        $fleets = [
            [
                'plat_nomor' => 'BP 9122 UY',
                'jenis_layanan' => 'Darat',
                'jenis_armada' => 'Wingbox 24ft',
                'nama_kapal_maskapai' => 'Isuzu Giga Heavy Duty',
                'rute' => 'Batam - Tanjung Pinang / Bintan',
                'kapasitas' => '15 Ton / 35 CBM',
                'status_armada' => 'Tersedia',
            ],
            [
                'plat_nomor' => 'BP 8831 XD',
                'jenis_layanan' => 'Darat',
                'jenis_armada' => 'Trailer 40ft',
                'nama_kapal_maskapai' => 'Hino 700 Prime Mover',
                'rute' => 'Hub Batu Ampar - Kawasan Industri Batamindo',
                'kapasitas' => '32 Ton / 65 CBM',
                'status_armada' => 'Bertugas',
            ],
            [
                'plat_nomor' => null,
                'jenis_layanan' => 'Laut',
                'jenis_armada' => 'Kapal Kontainer',
                'nama_kapal_maskapai' => 'KM. Meratus Batam V.2601',
                'rute' => 'Batam (Batu Ampar) - Jakarta (Tanjung Priok)',
                'kapasitas' => '450 TEUs / 6.000 DWT',
                'status_armada' => 'Bertugas',
            ],
            [
                'plat_nomor' => null,
                'jenis_layanan' => 'Laut',
                'jenis_armada' => 'Kapal Kargo Roro',
                'nama_kapal_maskapai' => 'KM. Tanto Bersatu V.104',
                'rute' => 'Batam (Sekupang) - Surabaya (Tanjung Perak)',
                'kapasitas' => '320 TEUs / 4.800 DWT',
                'status_armada' => 'Tersedia',
            ],
            [
                'plat_nomor' => null,
                'jenis_layanan' => 'Udara',
                'jenis_armada' => 'Boeing 737-800 Freighter',
                'nama_kapal_maskapai' => 'Garuda Indonesia Cargo GA-142',
                'rute' => 'Batam (BTH) - Jakarta (CGK)',
                'kapasitas' => '18 Ton / 80 CBM',
                'status_armada' => 'Tersedia',
            ],
            [
                'plat_nomor' => null,
                'jenis_layanan' => 'Laut',
                'jenis_armada' => 'Tongkang & Tugboat',
                'nama_kapal_maskapai' => 'TB. Perkasa 09 / BG. DTS 3001',
                'rute' => 'Batam (Kabil Port) - Balikpapan (Kariangau)',
                'kapasitas' => '3.500 Ton / Bulk Breakbulk',
                'status_armada' => 'Maintenance',
            ],
            [
                'plat_nomor' => 'BP 9044 XZ',
                'jenis_layanan' => 'Darat',
                'jenis_armada' => 'Fuso Box Pendingin',
                'nama_kapal_maskapai' => 'Mitsubishi Fuso Fighter',
                'rute' => 'Batam - Pekanbaru (Via Ro-Ro Sekupang)',
                'kapasitas' => '8 Ton / 22 CBM',
                'status_armada' => 'Bertugas',
            ],
        ];

        foreach ($fleets as $f) {
            Fleet::updateOrCreate(
                ['jenis_armada' => $f['jenis_armada'], 'rute' => $f['rute'], 'nama_kapal_maskapai' => $f['nama_kapal_maskapai']],
                $f
            );
        }

        // 2. Data Sampel Dokumen Pengiriman
        $shipment1 = Shipment::where('no_resi', 'DTS-01112026001')->first();
        if ($shipment1) {
            ShipmentDocument::updateOrCreate(
                ['shipment_id' => $shipment1->id, 'nomor_dokumen' => '001428/BC-BTM/PPFTZ03/2026'],
                [
                    'jenis_dokumen' => 'Customs Document (PPFTZ-03)',
                    'nama_file' => null,
                    'keterangan' => 'Pemberitahuan Pabean Free Trade Zone Pengeluaran Barang ke TLDDP Jalur Hijau',
                    'uploaded_by' => 'admin_bambang',
                ]
            );

            ShipmentDocument::updateOrCreate(
                ['shipment_id' => $shipment1->id, 'nomor_dokumen' => 'BL-DTS/BTH-JKT/2026/088'],
                [
                    'jenis_dokumen' => 'Bill of Lading (B/L)',
                    'nama_file' => null,
                    'keterangan' => 'Original B/L 3 Lembar diserahkan ke Agen Pelayaran Meratus',
                    'uploaded_by' => 'admin_bambang',
                ]
            );

            ShipmentDocument::updateOrCreate(
                ['shipment_id' => $shipment1->id, 'nomor_dokumen' => 'INV-SEB-2026/XI/0912'],
                [
                    'jenis_dokumen' => 'Commercial Invoice',
                    'nama_file' => null,
                    'keterangan' => 'Invoice nilai barang switchgear senilai USD 85,000',
                    'uploaded_by' => 'cs_sarah',
                ]
            );
        }

        $shipment2 = Shipment::where('no_resi', 'DTS-01112026002')->first();
        if ($shipment2) {
            ShipmentDocument::updateOrCreate(
                ['shipment_id' => $shipment2->id, 'nomor_dokumen' => '001435/BC-BTM/PPFTZ03/2026'],
                [
                    'jenis_dokumen' => 'Customs Document (PPFTZ-03)',
                    'nama_file' => null,
                    'keterangan' => 'Pemberitahuan Pabean PPFTZ-03 LCL Konsolidasi Port Batu Ampar',
                    'uploaded_by' => 'admin_bambang',
                ]
            );
            ShipmentDocument::updateOrCreate(
                ['shipment_id' => $shipment2->id, 'nomor_dokumen' => 'PL-PKB-2026/11/44'],
                [
                    'jenis_dokumen' => 'Packing List',
                    'nama_file' => null,
                    'keterangan' => 'Packing list 50 drum pelumas industri drum baja',
                    'uploaded_by' => 'cs_sarah',
                ]
            );
        }
    }
}
