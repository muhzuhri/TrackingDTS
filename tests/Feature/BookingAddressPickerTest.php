<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingAddressPickerTest extends TestCase
{
    use RefreshDatabase;

    protected ShipmentService $shipmentService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shipmentService = app(ShipmentService::class);
    }

    public function test_booking_stores_precise_coordinates_successfully(): void
    {
        $user = User::factory()->create(['role' => 'cs']);

        $bookingData = [
            'pengirim_nama'      => 'PT Schneider Electric Batam',
            'pengirim_telepon'   => '0778-123456',
            'pengirim_alamat'    => 'Kawasan Industri Batamindo',
            'pengirim_provinsi'  => 'KEPULAUAN RIAU',
            'pengirim_kota'      => 'KOTA BATAM',
            'pengirim_kecamatan' => 'Sei Beduk',
            'pengirim_kelurahan' => 'Mukakuning',
            'pengirim_kodepos'   => '29433',
            'origin_lat'         => 1.0825123,
            'origin_lng'         => 104.0451234,

            'penerima_nama'      => 'PT Telkom Indonesia Tbk',
            'penerima_telepon'   => '021-987654',
            'penerima_alamat'    => 'Jl. Gatot Subroto Kav. 52',
            'penerima_provinsi'  => 'DKI JAKARTA',
            'penerima_kota'      => 'KOTA JAKARTA SELATAN',
            'penerima_kecamatan' => 'Setiabudi',
            'penerima_kelurahan' => 'Kuningan Barat',
            'penerima_kodepos'   => '12710',
            'dest_lat'           => -6.2345678,
            'dest_lng'           => 106.8234567,

            'moda_layanan'       => 'Darat (Land Freight) - Min. 100 Kg',
            'kota_asal'          => 'BATAM',
            'kota_tujuan'        => 'JAKARTA',
            'tanggal_rencana'    => now()->format('Y-m-d'),

            'items' => [
                [
                    'deskripsi' => 'Panel Elektronik Industrial',
                    'qty'       => 5,
                    'panjang'   => 100,
                    'lebar'     => 80,
                    'tinggi'    => 60,
                    'berat'     => 250,
                ],
            ],
        ];

        $shipment = $this->shipmentService->createBooking($bookingData, $user->id, 'CS Unit Test');

        $this->assertNotNull($shipment);
        $this->assertEquals('DTS-', substr($shipment->no_resi, 0, 4));
        $this->assertEquals(1.0825123, round($shipment->origin_lat, 7));
        $this->assertEquals(104.0451234, round($shipment->origin_lng, 7));
        $this->assertEquals(-6.2345678, round($shipment->dest_lat, 7));
        $this->assertEquals(106.8234567, round($shipment->dest_lng, 7));

        // Verifikasi smart tracking lookup memuat koordinat presisi
        $trackingResult = $this->shipmentService->smartTrackingLookup($shipment->no_resi, false);
        $this->assertNotNull($trackingResult['shipment']);
        $this->assertEquals(1.0825123, round($trackingResult['shipment']['origin_lat'], 7));
        $this->assertEquals(104.0451234, round($trackingResult['shipment']['origin_lng'], 7));
        $this->assertEquals(-6.2345678, round($trackingResult['shipment']['dest_lat'], 7));
        $this->assertEquals(106.8234567, round($trackingResult['shipment']['dest_lng'], 7));
    }

    public function test_batam_local_delivery_auto_assigns_batu_ampar_port_coordinates(): void
    {
        $user = User::factory()->create(['role' => 'cs']);

        $bookingData = [
            'is_batam_local'     => true,
            'pengirim_nama'      => 'PT Galangan Kapal Batam',
            'pengirim_telepon'   => '0778-555666',
            'pengirim_alamat'    => 'Kawasan Industri Sekupang',
            // origin_lat dan origin_lng sengaja dikosongkan untuk menguji auto-assign Batu Ampar
            'origin_lat'         => null,
            'origin_lng'         => null,

            'penerima_nama'      => 'PT Citra Mas Batam',
            'penerima_telepon'   => '0778-777888',
            'penerima_alamat'    => 'Kawasan Industri Kabil',
            'dest_lat'           => 1.1301234,
            'dest_lng'           => 104.1405678,

            'moda_layanan'       => 'Laut FCL (Full Container)',
            'zona_batam'         => 'Zona 1',
            'ukuran_kontainer'   => 'Container 20 Feet',
            'jumlah_kontainer'   => 1,
            'kota_asal'          => 'BATAM',
            'kota_tujuan'        => 'BATAM',
            'tanggal_rencana'    => now()->format('Y-m-d'),

            'items' => [
                [
                    'deskripsi' => 'Pipa Baja Konstruksi',
                    'qty'       => 1,
                    'panjang'   => 600,
                    'lebar'     => 240,
                    'tinggi'    => 260,
                    'berat'     => 5000,
                ],
            ],
        ];

        $shipment = $this->shipmentService->createBooking($bookingData, $user->id, 'CS Unit Test');

        $this->assertTrue((bool) $shipment->is_batam_local);
        // Otomatis mengunci ke Pelabuhan Batu Ampar (1.1611, 104.0044)
        $this->assertEquals(1.1611, round($shipment->origin_lat, 4));
        $this->assertEquals(104.0044, round($shipment->origin_lng, 4));
        $this->assertEquals(1.1301234, round($shipment->dest_lat, 7));
        $this->assertEquals(104.1405678, round($shipment->dest_lng, 7));
    }
}
