<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PublicController extends Controller
{
    /**
     * Beranda (Home)
     */
    public function home(Request $request)
    {
        // Ambil resi aktif terbaru dari database sebagai default sample jika ada
        $latestShipment = \App\Models\Shipment::latest()->first();
        $defaultResi = $latestShipment ? $latestShipment->no_resi : 'DTS-01112026001';

        // Ambil 3 sampel resi nyata untuk tombol cepat pelacakan
        $sampleResis = \App\Models\Shipment::latest()->take(3)->pluck('no_resi')->toArray();
        if (empty($sampleResis)) {
            $sampleResis = ['DTS-01112026001', 'DTS-01112026002', 'DTS-01112026003'];
        }

        $featuredClients = [
            'PT Schneider Electric Batam',
            'PT Shimano Batam',
            'PT Pegatron Technology',
            'PT Ciba Vision Batam',
            'PT Austin Engineering',
            'PT McDermott Indonesia',
        ];

        return view('public.home.index', compact('defaultResi', 'sampleResis', 'featuredClients'));
    }

    /**
     * Tentang Kami (About Us)
     */
    public function about()
    {
        $corporateStats = [
            ['value' => '10.000+', 'unit' => 'm²', 'label' => 'Total Luas Gudang Batu Ampar & Kabil'],
            ['value' => '99.4%', 'unit' => 'SLA', 'label' => 'On-Time Delivery Success Rate'],
            ['value' => '42', 'unit' => 'Unit', 'label' => 'Armada Truk, Kapal & Jaringan Intermodal'],
            ['value' => '12.000+', 'unit' => 'TEUs/Thn', 'label' => 'Kapasitas Penanganan Kontainer Pabean'],
        ];

        $certifications = [
            ['title' => 'ISO 9001:2015 Quality Management System', 'issuer' => 'Bureau Veritas Certification', 'icon' => 'award'],
            ['title' => 'PPFTZ-03 Electronic Customs Accredited Broker', 'issuer' => 'KPU Bea dan Cukai Tipe B Batam', 'icon' => 'shield-check'],
            ['title' => 'Anggota Resmi ALFI/ILFA Batam (No. Reg 21.08.019)', 'issuer' => 'Asosiasi Logistik & Forwarder Indonesia', 'icon' => 'check-circle-2'],
            ['title' => 'Sertifikasi Keamanan Kargo & ISPS Code Compliance', 'issuer' => 'Otoritas Pelabuhan Batu Ampar', 'icon' => 'anchor'],
        ];

        $portfolio = [
            [
                'title' => 'Pengiriman Komponen Switchgear Industri',
                'client' => 'PT Schneider Electric Batam → Cakung DC Jakarta',
                'mode' => 'Sea Freight FCL 40ft High Cube',
                'volume' => '12 Kontainer (240 Ton)',
                'date' => 'November 2026',
                'customs' => 'PPFTZ-03 Selesai (Jalur Hijau Tanpa Hambatan)',
            ],
            [
                'title' => 'Mobilisasi Komponen Rig & Offshore Structure',
                'client' => 'PT McDermott Indonesia Batam → Semayang Balikpapan',
                'mode' => 'Project Cargo / Tug & Barge Charter',
                'volume' => 'Breakbulk Over-Dimensional Cargo',
                'date' => 'Oktober 2026',
                'customs' => 'Clearance Pabean Antar-Pulau Khusus',
            ],
            [
                'title' => 'Distribusi Alat Optik & Medis Urgent',
                'client' => 'PT Ciba Vision Batam → RS Jantung Harapan Kita Jakarta',
                'mode' => 'Priority Air Cargo Next Flight Out (NFO)',
                'volume' => 'Temperature-Controlled Air Freight',
                'date' => 'November 2026',
                'customs' => 'Pemeriksaan Cepat X-Ray Bandara Hang Nadim',
            ],
            [
                'title' => 'Supply Chain Komponen Presisi Sepeda Ekspor',
                'client' => 'PT Shimano Batam → Pelabuhan Tanjung Perak Surabaya',
                'mode' => 'Konsolidasi Reguler Sea LCL',
                'volume' => 'Weekly Scheduled 8.5 Ton',
                'date' => 'Rutin Mingguan',
                'customs' => 'Manifest Elektronik Terintegrasi CEISA 4.0',
            ],
        ];

        return view('public.about.index', compact('corporateStats', 'certifications', 'portfolio'));
    }

    /**
     * Layanan (Services)
     */
    public function services()
    {
        $services = [
            [
                'id' => 'sea-freight',
                'title' => 'Pengiriman Laut (Sea Freight LCL & FCL)',
                'subtitle' => 'Konektivitas maritim teratur dari Hub Pelabuhan Batu Ampar ke seluruh pelabuhan utama Indonesia.',
                'icon' => 'container',
                'color' => 'blue',
                'features' => [
                    'Full Container Load (FCL) 20ft, 40ft Standard & 40ft High Cube',
                    'Less than Container Load (LCL) konsolidasi terjadwal mingguan',
                    'Jadwal pelayaran rutin: Batam - Jakarta (Priok) 3x seminggu',
                    'Trayek reguler ke Surabaya, Belawan, Makassar, Pontianak & Balikpapan',
                    'Tracking kontainer GPS & bill of lading (B/L) resmi',
                ],
                'specs' => 'Lead time: 48 - 72 jam (Batam - Jakarta). Kapasitas: Tak terbatas.',
            ],
            [
                'id' => 'air-cargo',
                'title' => 'Pengiriman Udara (Priority Air Cargo)',
                'subtitle' => 'Solusi kargo kilat lewat Bandara Internasional Hang Nadim (BTH) untuk komponen penting manufaktur.',
                'icon' => 'plane',
                'color' => 'sky',
                'features' => [
                    'Layanan Next Flight Out (NFO) & Same Day Airport Pick Up',
                    'Kerjasama langsung maskapai Garuda Indonesia, Lion Parcel & Pelita Air Cargo',
                    'Penanganan kargo sensitif (Dangerous Goods, Temperature Controlled)',
                    'Pengurusan izin x-ray dan pabean bandara dalam 2 jam kerja',
                    'Door-to-Door delivery ke 45 kota besar di Indonesia',
                ],
                'specs' => 'Lead time: 12 - 24 jam. Maksimal berat per koli: Sesuai tipe pesawat.',
            ],
            [
                'id' => 'land-trucking',
                'title' => 'Pengiriman Darat & Truk Ro-Ro',
                'subtitle' => 'Jalur daratan terpadu via kapal ferry Ro-Ro Sekupang menghubungkan Batam dengan daratan Sumatera.',
                'icon' => 'truck',
                'color' => 'indigo',
                'features' => [
                    'Armada lengkap: CDD Box, Fuso Berat, Tronton Wingbox, dan Trailer Flatbed',
                    'Penyeberangan Ro-Ro harian Batam - Sei Pakning / Tanjung Buton Riau',
                    'Distribusi darat ke Pekanbaru, Medan, Padang, Jambi, Palembang & Lampung',
                    'Kargo disegel dengan GPS tracker & security e-lock sepanjang perjalanan',
                    'Sopir bersertifikasi & asuransi muatan darat terpercaya',
                ],
                'specs' => 'Lead time: 24 jam (Batam - Pekanbaru), 48 jam (Batam - Medan).',
            ],
            [
                'id' => 'warehousing',
                'title' => 'Pergudangan & WMS Modern 10.000m²',
                'subtitle' => 'Fasilitas gudang transit, cross-docking, dan inventory control berstandar internasional.',
                'icon' => 'warehouse',
                'color' => 'amber',
                'features' => [
                    'Gudang Hub 1 di Kawasan Industri Batu Ampar (6.000 m²)',
                    'Gudang Hub 2 di Kawasan Industri Kabil Integrated (4.500 m²)',
                    'Sistem Warehouse Management System (WMS) terkomputerisasi realtime barcode',
                    'Fasilitas forklift elektrik, loading dock hydraulic, dan racking heavy duty',
                    'Pengawasan CCTV 24/7, fire protection sprinkler & satpam terlatih',
                ],
                'specs' => 'Kapasitas lantai: 5 Ton/m². Layanan: Short & Long Term Storage.',
            ],
            [
                'id' => 'customs-brokerage',
                'title' => 'Kepabeanan & PPFTZ-03 Spesialis Batam',
                'subtitle' => 'Pendampingan regulasi fiskal Kawasan Bebas Batam (KPBPB) ke Daerah Pabean Indonesia (TLDDP).',
                'icon' => 'stamp',
                'color' => 'emerald',
                'features' => [
                    'Pengurusan Pemberitahuan Pabean Free Trade Zone (PPFTZ-03 & PPFTZ-01)',
                    'Integrasi modul CEISA 4.0 Bea Cukai secara elektronik (Pertukaran Data Elektronik/PDE)',
                    'Kalkulasi Bea Masuk, PPN, dan PPh Pasal 22 impor/antar-pulau yang transparan',
                    'Pendampingan pemeriksaan fisik peti kemas di Jalur Merah pelabuhan',
                    'Konsultasi klasifikasi kode HS (Harmonized System Code) kargo industri',
                ],
                'specs' => 'Target clearance: Jalur Hijau terbit NPE dalam waktu < 2 jam.',
            ],
            [
                'id' => 'project-cargo',
                'title' => 'Kargo Khusus & Heavy Lift Breakbulk',
                'subtitle' => 'Penanganan proyek logistik alat berat, komponen galangan kapal, dan material migas over-dimensional.',
                'icon' => 'anchor',
                'color' => 'purple',
                'features' => [
                    'Charter tongkang (Tug & Barge) ukuran 180ft, 230ft, 270ft, dan 300ft',
                    'Peralatan rigging, crane pelabuhan 100 Ton, dan tim insinyur lashing bersertifikat',
                    'Route survey jembatan & perizinan kawalan kepolisian jalan raya',
                    'Pengiriman mesin turbin, boiler, generator, excavator & pipa baja',
                    'Asuransi all-risk marine cargo khusus muatan bernilai tinggi',
                ],
                'specs' => 'Kapasitas angkut: Hingga 5.000 DWT per voyage.',
            ],
        ];

        return view('public.services.index', compact('services'));
    }

    /**
     * Cek Tarif (Tariff Calculator)
     */
    public function rates()
    {
        $cityDestinations = [
            'Jakarta (Tanjung Priok / Halim / CGK)',
            'Surabaya (Tanjung Perak / SUB)',
            'Medan (Belawan / Kualanamu)',
            'Balikpapan (Semayang / SAMS Sepinggan)',
            'Makassar (Soekarno-Hatta / Sultan Hasanuddin)',
            'Pekanbaru (Ro-Ro / Sultan Syarif Kasim II)',
            'Semarang (Tanjung Emas / SRG)',
            'Pontianak (Dwikora / Supadio)',
            'Palembang (Boom Baru / PLM)',
            'Banjarmasin (Trisakti / BDJ)',
        ];

        return view('public.rates.index', compact('cityDestinations'));
    }

    /**
     * Kontak (Contact)
     */
    public function contact()
    {
        $offices = [
            [
                'name' => 'Kantor Pusat & Hub Pergudangan Batu Ampar',
                'address' => 'Kawasan Industri Batu Ampar Blok C No. 12-14, Kota Batam, Kepulauan Riau 29432',
                'phone' => '(0778) 458-9900 (Hunting)',
                'whatsapp' => '0811-7700-889',
                'email' => 'ops@dtslogistics.co.id',
                'hours' => 'Senin - Sabtu: 08:00 - 18:00 WIB (Operasional Pelabuhan: 24/7)',
                'type' => 'Head Office & Main Warehouse',
            ],
            [
                'name' => 'Hub Kabil Industrial Logistics',
                'address' => 'Kabil Integrated Industrial Estate Kav. 8B, Kabil, Nongsa, Batam 29467',
                'phone' => '(0778) 711-2244',
                'whatsapp' => '0811-7700-890',
                'email' => 'kabil.hub@dtslogistics.co.id',
                'hours' => '24 Jam Operasional Muat Tongkang & Alat Berat',
                'type' => 'Project Cargo & Breakbulk Yard',
            ],
            [
                'name' => 'Perwakilan Bandara Hang Nadim',
                'address' => 'Gedung Kargo Domestik Blok D-02, Bandara Internasional Hang Nadim, Batam 29466',
                'phone' => '(0778) 761-5588',
                'whatsapp' => '0811-7700-891',
                'email' => 'aircargo@dtslogistics.co.id',
                'hours' => 'Setiap Hari: 05:00 - 22:00 WIB (Mengikuti Jadwal Penerbangan)',
                'type' => 'Air Cargo Express Terminal',
            ],
        ];

        return view('public.contact.index', compact('offices'));
    }

    /**
     * Lacak Resi (Smart Resi Search & Realtime Database)
     */
    public function tracking(Request $request)
    {
        $trackingNumber = trim($request->query('resi') ?: $request->query('q') ?: '');
        $cleaned = preg_replace('/[^a-zA-Z0-9]/', '', $trackingNumber);

        // 1. Smart Search ke Database MySQL (shipments)
        $dbShipment = null;
        if (!empty($trackingNumber)) {
            $dbShipment = \App\Models\Shipment::with([
                'items',
                'history' => fn($q) => $q->orderBy('created_at', 'desc'),
                'payment'
            ])
            ->where('no_resi', $trackingNumber)
            ->orWhere('no_resi', 'DTS-' . $trackingNumber)
            ->orWhere('no_resi', 'like', '%' . $trackingNumber . '%')
            ->orWhere('no_bl', 'like', '%' . $trackingNumber . '%')
            ->orWhere('no_kontainer', 'like', '%' . $trackingNumber . '%')
            ->orWhere('no_po_pelanggan', 'like', '%' . $trackingNumber . '%')
            ->first();

            // Fallback: pencarian tanpa tanda hubung / whitespace
            if (!$dbShipment && !empty($cleaned)) {
                $dbShipment = \App\Models\Shipment::with([
                    'items',
                    'history' => fn($q) => $q->orderBy('created_at', 'desc'),
                    'payment'
                ])
                ->whereRaw("REPLACE(REPLACE(no_resi, '-', ''), ' ', '') LIKE ?", ['%' . $cleaned . '%'])
                ->first();
            }
        }

        // Jika tidak ada parameter pencarian, ambil kargo terbaru sebagai showcase interaktif
        if (!$dbShipment && empty($trackingNumber)) {
            $dbShipment = \App\Models\Shipment::with([
                'items',
                'history' => fn($q) => $q->orderBy('created_at', 'desc'),
                'payment'
            ])->latest()->first();
        }

        // Ambil daftar resi sampel aktif langsung dari database untuk tombol cepat
        $sampleResiList = \App\Models\Shipment::latest()->take(4)->pluck('no_resi')->toArray();
        if (empty($sampleResiList)) {
            $sampleResiList = ['DTS-01112026001', 'DTS-01112026002', 'DTS-01112026003'];
        }

        if ($dbShipment) {
            $stageMap = [
                'Booking' => 1, 'Booking Diterima' => 1,
                'Pick Up' => 2, 'Penjemputan' => 2,
                'On Process' => 3, 'Konsolidasi' => 3,
                'Customs Clearance' => 4, 'Pemeriksaan Bea Cukai' => 4,
                'In Transit' => 5, 'Dalam Perjalanan' => 5,
                'Berthing' => 6, 'Sandar Pelabuhan' => 6,
                'Delivery' => 7, 'Pengantaran' => 7,
                'Delivered' => 8, 'Selesai Diterima' => 8, 'Tiba di Tujuan' => 8, 'Terkirim' => 8,
            ];
            $currentStage = $stageMap[$dbShipment->status] ?? 3;

            $stages = [
                ['step' => 1, 'name' => 'Booking Diterima', 'desc' => 'Order terkonfirmasi', 'done' => $currentStage >= 1, 'current' => $currentStage === 1],
                ['step' => 2, 'name' => 'Pick Up Kargo', 'desc' => 'Gudang shipper Batam', 'done' => $currentStage >= 2, 'current' => $currentStage === 2],
                ['step' => 3, 'name' => 'Warehouse Batam', 'desc' => 'Timbang & stuffing', 'done' => $currentStage >= 3, 'current' => $currentStage === 3],
                ['step' => 4, 'name' => 'PPFTZ-03 Cleared', 'desc' => 'Bea Cukai Batam', 'done' => $currentStage >= 4, 'current' => $currentStage === 4],
                ['step' => 5, 'name' => 'Pemuatan Armada', 'desc' => $dbShipment->port_of_loading ?: 'Hub Pelabuhan Asal', 'done' => $currentStage >= 5, 'current' => $currentStage === 5],
                ['step' => 6, 'name' => 'Sandar Pelabuhan', 'desc' => $dbShipment->port_of_discharge ?: 'Pelabuhan Tujuan', 'done' => $currentStage >= 6, 'current' => $currentStage === 6],
                ['step' => 7, 'name' => 'Langsir Delivery', 'desc' => 'Armada last-mile', 'done' => $currentStage >= 7, 'current' => $currentStage === 7],
                ['step' => 8, 'name' => 'Selesai (POD)', 'desc' => 'Diterima konsinyee', 'done' => $currentStage >= 8, 'current' => $currentStage === 8],
            ];

            $checkpoints = [];
            foreach ($dbShipment->history as $idx => $h) {
                $checkpoints[] = [
                    'time' => $h->created_at->format('d M Y, H:i') . ' WIB',
                    'location' => $h->lokasi ?: 'Hub Logistik Batam',
                    'title' => $h->status,
                    'desc' => $h->keterangan ?: 'Status pengiriman kargo tercatat dalam sistem terintegrasi.',
                    'pic' => $h->petugas ?: $h->updated_by ?: 'Operasional Logistik DTS',
                    'is_current' => $idx === 0,
                ];
            }

            if (empty($checkpoints)) {
                $checkpoints[] = [
                    'time' => $dbShipment->created_at->format('d M Y, H:i') . ' WIB',
                    'location' => $dbShipment->port_of_loading ?: 'Warehouse Batu Ampar Batam',
                    'title' => 'Booking Kargo Diterima',
                    'desc' => 'Surat muatan resmi dan manifes kargo telah diterbitkan.',
                    'pic' => 'Customer Service DTS',
                    'is_current' => true,
                ];
            }

            $shipment = [
                'raw' => $dbShipment,
                'resi' => $dbShipment->no_resi,
                'no_bl' => $dbShipment->no_bl ?: 'BL-DTS/' . date('Y/m/') . str_replace('DTS-', '', $dbShipment->no_resi),
                'no_container' => $dbShipment->no_kontainer ?: '-',
                'ukuran_kontainer' => $dbShipment->ukuran_kontainer,
                'jumlah_kontainer' => $dbShipment->jumlah_kontainer,
                'container_spec' => ($dbShipment->jumlah_kontainer ? $dbShipment->jumlah_kontainer . 'x ' : '') . ($dbShipment->ukuran_kontainer ?: ''),
                'no_po' => $dbShipment->no_po_pelanggan ?: '-',
                'no_invoice' => $dbShipment->no_invoice_pelanggan ?: '-',
                'sender' => $dbShipment->pengirim_nama,
                'sender_address' => $dbShipment->pengirim_alamat . ', ' . $dbShipment->pengirim_kota,
                'sender_pic' => $dbShipment->pengirim_pic ?: '-',
                'sender_npwp' => $dbShipment->pengirim_npwp ?: '-',
                'receiver' => $dbShipment->penerima_nama,
                'receiver_address' => $dbShipment->penerima_alamat . ', ' . $dbShipment->penerima_kota,
                'receiver_pic' => $dbShipment->penerima_pic ?: '-',
                'receiver_npwp' => $dbShipment->penerima_npwp ?: '-',
                'origin' => $dbShipment->port_of_loading ?: $dbShipment->kota_asal,
                'destination' => $dbShipment->port_of_discharge ?: $dbShipment->kota_tujuan,
                'origin_city' => $dbShipment->kota_asal,
                'destination_city' => $dbShipment->kota_tujuan,
                'service_mode' => $dbShipment->moda_layanan,
                'fleet_name' => ($dbShipment->nama_kapal ?: 'Armada Logistik DTS') . ($dbShipment->no_voyage ? ' (' . $dbShipment->no_voyage . ')' : ''),
                'weight' => number_format($dbShipment->total_berat, 2) . ' Kg (Gross Weight)',
                'volume' => number_format($dbShipment->total_volume, 3) . ' CBM',
                'pkg_total' => ($dbShipment->items->sum('qty_pkg') ?: $dbShipment->total_pcs) . ' PKG',
                'booking_date' => $dbShipment->tanggal_rencana ? \Carbon\Carbon::parse($dbShipment->tanggal_rencana)->format('d M Y') : $dbShipment->created_at->format('d M Y'),
                'estimated_arrival' => $dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->format('d M Y') : 'Estimasi Sesuai Jadwal',
                'etd' => $dbShipment->etd ? \Carbon\Carbon::parse($dbShipment->etd)->format('d M Y') : null,
                'eta' => $dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->format('d M Y') : null,
                'current_stage_number' => $currentStage,
                'current_status' => $dbShipment->status . ' - ' . (optional($dbShipment->history->first())->keterangan ?: 'Dalam penanganan operasional.'),
                'status' => $dbShipment->status,
                'status_badge' => $dbShipment->status,
                'created_at_raw' => $dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null,
                'etd_raw' => $dbShipment->etd ? \Carbon\Carbon::parse($dbShipment->etd)->toIso8601String() : ($dbShipment->created_at ? $dbShipment->created_at->toIso8601String() : null),
                'eta_raw' => $dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->toIso8601String() : null,
                'badge_color' => $currentStage === 8 ? 'emerald' : ($currentStage >= 5 ? 'indigo' : 'amber'),
                'fasilitas_ftz' => (bool)$dbShipment->fasilitas_ftz,
                'customs_doc' => $dbShipment->fasilitas_ftz ? 'PPFTZ-03 Fasilitas FTZ (Kode 070)' : ($dbShipment->status_bea_cukai ?? 'Dokumen Pabean'),
                'customs_status' => $dbShipment->status_bea_cukai ?? 'Pemeriksaan Selesai',
                'stages' => $stages,
                'checkpoints' => $checkpoints,
                'pod_foto' => $dbShipment->pod_foto,
                'pod_penerima' => $dbShipment->pod_penerima,
                'pod_tanggal' => $dbShipment->pod_tanggal ? \Carbon\Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') : null,
                'pod' => [
                    'recipient_name' => $dbShipment->pod_penerima ?: ($currentStage === 8 ? 'Petugas Penerima Konsinyee' : 'Dalam Perjalanan'),
                    'received_time' => $currentStage === 8 ? ($dbShipment->pod_tanggal ? \Carbon\Carbon::parse($dbShipment->pod_tanggal)->format('d M Y, H:i') . ' WIB' : 'Telah Diterima Resmi') : 'Estimasi: ' . ($dbShipment->eta ? \Carbon\Carbon::parse($dbShipment->eta)->format('d M Y') : 'Sesuai Jadwal'),
                    'status' => $currentStage === 8 ? 'Selesai Serah Terima (POD Sah)' : 'Dalam Proses Distribusi',
                    'photo' => $dbShipment->pod_foto,
                ],
                'items' => $dbShipment->items,
            ];
            $trackingNumber = $dbShipment->no_resi;
        } else {
            $shipment = null;
        }

        return view('public.tracking.index', compact('shipment', 'trackingNumber', 'sampleResiList'));
    }
}
