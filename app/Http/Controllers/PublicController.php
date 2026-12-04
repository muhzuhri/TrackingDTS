<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function __construct(protected ShipmentService $shipmentService)
    {
    }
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

        return view('public.beranda.beranda', compact('defaultResi', 'sampleResis', 'featuredClients'));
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

        return view('public.tentang.tentang', compact('corporateStats', 'certifications', 'portfolio'));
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

        return view('public.layanan.layanan', compact('services'));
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

        return view('public.cek-tarif.cek-tarif', compact('cityDestinations'));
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

        return view('public.kontak.kontak', compact('offices'));
    }

    /**
     * Lacak Resi (Smart Resi Search & Realtime Database).
     */
    public function tracking(Request $request)
    {
        $trackingNumber = trim((string) ($request->query('resi') ?: $request->query('q') ?: ''));
        $result = $this->shipmentService->smartTrackingLookup($trackingNumber, true);

        return view('public.lacak-resi.lacak-resi', [
            'shipment'       => $result['shipment'],
            'trackingNumber' => $result['trackingNumber'],
            'sampleResiList' => $result['sampleResiList'],
        ]);
    }

    /**
     * Simpan cache koordinat/polyline rute peta ke database untuk menghindari rate-limit API eksternal
     */
    public function cacheRoute(Request $request)
    {
        $validated = $request->validate([
            'shipment_id' => 'required|integer|exists:shipments,id',
            'route_geojson' => 'required|array',
            'route_geojson.origin' => 'required|array|size:2',
            'route_geojson.origin.0' => 'required|numeric|between:-90,90',
            'route_geojson.origin.1' => 'required|numeric|between:-180,180',
            'route_geojson.destination' => 'required|array|size:2',
            'route_geojson.destination.0' => 'required|numeric|between:-90,90',
            'route_geojson.destination.1' => 'required|numeric|between:-180,180',
            'route_geojson.coordinates' => 'required|array|min:2|max:5000',
            'route_geojson.coordinates.*' => 'array|size:2',
            'route_geojson.coordinates.*.0' => 'required|numeric|between:-90,90',
            'route_geojson.coordinates.*.1' => 'required|numeric|between:-180,180',
            'route_geojson.origin_name' => 'nullable|string|max:255',
            'route_geojson.destination_name' => 'nullable|string|max:255',
            'route_geojson.mode' => 'nullable|string|max:50',
        ]);

        $shipment = \App\Models\Shipment::findOrFail($validated['shipment_id']);
        $geojson = $validated['route_geojson'];

        $payload = [
            'origin' => array_map('floatval', $geojson['origin']),
            'destination' => array_map('floatval', $geojson['destination']),
            'coordinates' => array_map(
                fn ($point) => [floatval($point[0]), floatval($point[1])],
                $geojson['coordinates']
            ),
            'origin_name' => $geojson['origin_name'] ?? $shipment->kota_asal,
            'destination_name' => $geojson['destination_name'] ?? $shipment->kota_tujuan,
            'mode' => $geojson['mode'] ?? strtolower((string) $shipment->moda_layanan),
            'cached_at' => now()->toIso8601String(),
        ];

        $shipment->update(['cached_route_geojson' => $payload]);

        return response()->json([
            'status' => 'ok',
            'cached' => true,
        ]);
    }
}
