<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Shipment;
use Illuminate\Http\Request;
use App\Http\Controllers\CsController;

echo "--- Testing CsController@storeBooking simulation ---\n";
$csUser = User::where('role', 'cs')->first();
if ($csUser) {
    auth()->login($csUser);
}

$postData = [
    'pengirim_nama' => 'PT Schneider Electric Batam',
    'pengirim_pic' => 'Ahmad Logistik',
    'pengirim_telepon' => '0778-456789',
    'pengirim_alamat' => 'Kawasan Industri Batamindo Kav. 10',
    'pengirim_provinsi' => 'KEPULAUAN RIAU',
    'pengirim_kota' => 'KOTA BATAM',
    'pengirim_kecamatan' => 'Sei Beduk',
    'pengirim_kelurahan' => 'Mukakuning',
    'pengirim_kodepos' => '29433',

    'penerima_nama' => 'PT Telekomunikasi Indonesia Tbk',
    'penerima_pic' => 'Budi Gudang',
    'penerima_telepon' => '021-5215123',
    'penerima_alamat' => 'Jl. Gatot Subroto Kav. 52',
    'penerima_provinsi' => 'DKI JAKARTA',
    'penerima_kota' => 'KOTA JAKARTA SELATAN',
    'penerima_kecamatan' => 'Setiabudi',
    'penerima_kelurahan' => 'Karet Semanggi',
    'penerima_kodepos' => '12930',

    'is_vendor' => 1,
    'vendor_nama' => 'PT Batam Forwarding Logistics',
    'vendor_npwp' => '01.234.567.8-091.000',
    'vendor_pic' => 'Hendra Vendor',
    'vendor_telepon' => '0812-9988-7766',
    'vendor_alamat' => 'Jl. Duyung No. 8, Batu Ampar, Batam',

    'no_po_pelanggan' => 'PO-TELKOM-2026-X',
    'status_invoice_pelanggan' => 'Ada',

    'moda_layanan' => 'Laut FCL (Full Container)',
    'kota_asal' => 'BATAM',
    'kota_tujuan' => 'KOTA JAKARTA SELATAN',
    'nama_kapal' => 'MV. MERATUS JAYAPURA',

    'ukuran_kontainer' => 'Container 20 Feet',
    'jumlah_kontainer' => 2,
    'no_kontainer' => 'SPIL8821904, SPIL8821905',

    'items' => [
        [
            'deskripsi' => 'Komponen Tower Telekomunikasi & Router',
            'qty' => 45,
        ],
        [
            'deskripsi' => 'Kabel Optik Drum 1000m',
            'qty' => 10,
        ]
    ],

    'dpp' => 18000000,
    'total_tarif' => 18000000,
    'fasilitas_ftz' => 1,
];

$request = Request::create('/dashboard/cs/booking', 'POST', $postData);
$controller = new CsController();

try {
    $response = $controller->storeBooking($request);
    echo "Status Code: " . $response->getStatusCode() . "\n";
    echo "Redirect target: " . $response->headers->get('Location') . "\n";

    $latestShipment = Shipment::latest('id')->first();
    echo "Latest Shipment Resi: " . $latestShipment->no_resi . "\n";
    echo "Moda: " . $latestShipment->moda_layanan . "\n";
    echo "Ukuran Kontainer: " . $latestShipment->ukuran_kontainer . "\n";
    echo "Jumlah Kontainer: " . $latestShipment->jumlah_kontainer . "\n";
    echo "No Kontainer: " . $latestShipment->no_kontainer . "\n";
    echo "Kecamatan Pengirim: " . $latestShipment->pengirim_kecamatan . "\n";
    echo "Kecamatan Penerima: " . $latestShipment->penerima_kecamatan . "\n";
    echo "Vendor Nama: " . $latestShipment->vendor_nama . "\n";
    echo "Total Items: " . $latestShipment->items()->count() . "\n";
    echo "Total Koli: " . $latestShipment->koli . "\n";
    echo "SUCCESS: storeBooking created shipment seamlessly!\n";
} catch (\Throwable $e) {
    echo "ERROR in storeBooking: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}
