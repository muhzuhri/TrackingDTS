<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Shipment;
use Illuminate\Support\Facades\Schema;

echo "=== TEST CONTAINER & MODA LAYANAN FEATURES ===\n\n";

// 1. Check Schema
echo "[1] Testing Schema columns... ";
if (Schema::hasColumn('shipments', 'ukuran_kontainer') && Schema::hasColumn('shipments', 'jumlah_kontainer')) {
    echo "PASS (ukuran_kontainer & jumlah_kontainer exist in shipments table)\n";
} else {
    echo "FAIL (columns missing)\n";
    exit(1);
}

// 2. Test Container Normalization method
echo "[2] Testing normalizeContainerNos method... ";
$controller = new \App\Http\Controllers\CsController();
$refMethod = new ReflectionMethod($controller, 'normalizeContainerNos');
$refMethod->setAccessible(true);

$raw = "  spil8821904,   spil8821905\n SPIL8821906;  DTSU1234567 ";
$normalized = $refMethod->invoke($controller, $raw);
if ($normalized === "SPIL8821904, SPIL8821905, SPIL8821906, DTSU1234567") {
    echo "PASS (Normalized: $normalized)\n";
} else {
    echo "FAIL (Got: $normalized)\n";
    exit(1);
}

// 3. Test Blade Views compilation
echo "[3] Testing Blade Views compilation...\n";
$viewsToTest = [
    'cs.create-booking',
    'print.resi',
    'print.invoice',
    'cs.tracking',
    'cs.shipments',
    'admin.shipments',
];

$dummyShipment = Shipment::first() ?? new Shipment([
    'no_resi' => 'DTS-01112026999',
    'pengirim_nama' => 'PT Test Shipper',
    'penerima_nama' => 'PT Test Consignee',
    'moda_layanan' => 'Laut FCL (Full Container)',
    'kota_asal' => 'Batam',
    'kota_tujuan' => 'Jakarta',
    'ukuran_kontainer' => 'Container 20 Feet',
    'jumlah_kontainer' => 2,
    'no_kontainer' => 'SPIL8821904, SPIL8821905',
    'total_tarif' => 15000000,
    'total_berat' => 12000,
    'total_pcs' => 20,
    'total_volume' => 33.2,
    'fasilitas_ftz' => true,
    'status' => 'Booking',
]);

foreach ($viewsToTest as $v) {
    try {
        if ($v === 'cs.create-booking') {
            $rendered = view($v, ['nextResi' => 'DTS-99999999999'])->render();
        } elseif (in_array($v, ['print.resi', 'print.invoice'])) {
            $rendered = view($v, ['shipment' => $dummyShipment])->render();
        } elseif ($v === 'cs.tracking') {
            $rendered = view($v, ['shipment' => $dummyShipment, 'search' => 'DTS-01112026999', 'recentShipments' => collect([$dummyShipment])])->render();
        } elseif ($v === 'cs.shipments') {
            $rendered = view($v, ['shipments' => new \Illuminate\Pagination\LengthAwarePaginator([$dummyShipment], 1, 10), 'search' => '', 'status' => ''])->render();
        } elseif ($v === 'admin.shipments') {
            $rendered = view($v, ['shipments' => new \Illuminate\Pagination\LengthAwarePaginator([$dummyShipment], 1, 10), 'search' => '', 'statusFilter' => ''])->render();
        }
        echo "   - View '$v': OK\n";
    } catch (\Throwable $e) {
        echo "   - View '$v': ERROR - " . $e->getMessage() . "\n";
        exit(1);
    }
}

// 4. Verify 7 Moda Options in create-booking
echo "[4] Checking 7 Moda Options in create-booking.blade.php... ";
$bookingViewContent = file_get_contents(__DIR__ . '/../resources/views/cs/create-booking.blade.php');
$expectedModas = [
    'Darat (Land Freight) - Min. 100 Kg',
    'Laut LCL (Sea Freight) - Min. 2 CBM',
    'Laut FCL (Full Container)',
    'Udara (Air Freight) - Min. 10 Kg',
    'Darat + Laut (Kombinasi)',
    'Darat + Udara (Kombinasi)',
    'Laut + Udara (Kombinasi)',
];

foreach ($expectedModas as $moda) {
    if (strpos($bookingViewContent, $moda) === false) {
        echo "FAIL (Missing moda: $moda)\n";
        exit(1);
    }
}
echo "PASS (All 7 modas present)\n";

// 5. Verify Container Specification Panel components
echo "[5] Checking Container Panel components in create-booking.blade.php... ";
$expectedComponents = [
    'Spesifikasi & Nomor Kontainer',
    'Container 20 Feet',
    'Container 40 Feet',
    'Container 40 Feet High Cube (HC)',
    'Reefer Container 20/40 Feet',
    'jumlah_kontainer',
    'ukuran_kontainer',
    'no_kontainer',
    'DAFTAR ISI BARANG DALAM KONTAINER',
];

foreach ($expectedComponents as $comp) {
    if (stripos($bookingViewContent, $comp) === false) {
        echo "FAIL (Missing component: $comp)\n";
        exit(1);
    }
}
echo "PASS (All container panel components present)\n";

echo "\n>>> ALL TESTS PASSED SUCCESSFULLY! <<<\n";
