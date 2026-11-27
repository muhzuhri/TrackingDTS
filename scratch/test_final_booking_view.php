<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Shipment;

echo "--- 1. Testing CS Create Booking View Rendering ---\n";
try {
    $csUser = User::where('role', 'cs')->first();
    if ($csUser) {
        auth()->login($csUser);
    }
    $view = view('cs.create-booking', [
        'nextResi' => 'DTS-BTM-2611-TEST',
    ])->render();

    $checks = [
        'Provinsi Pengirim *' => str_contains($view, 'Provinsi Pengirim *'),
        'Provinsi Tujuan *' => str_contains($view, 'Provinsi Tujuan *'),
        'KEPULAUAN RIAU in select' => str_contains($view, '<option value="KEPULAUAN RIAU"'),
        'DKI JAKARTA in select' => str_contains($view, '<option value="DKI JAKARTA"'),
        'Status Ketersediaan Invoice' => str_contains($view, 'Status Ketersediaan Invoice / Faktur Klien *'),
        'Spesifikasi & Nomor Kontainer' => str_contains($view, 'Spesifikasi & Nomor Kontainer'),
        'Container 20 Feet' => str_contains($view, 'Container 20 Feet'),
        'items[idx][deskripsi]' => str_contains($view, "items[' + idx + '][deskripsi]"),
        'items[idx][qty]' => str_contains($view, "items[' + idx + '][qty]"),
    ];

    foreach ($checks as $name => $ok) {
        echo ($ok ? " [PASS] " : " [FAIL] ") . "$name\n";
    }

    echo "Create Booking View Rendered Successfully!\n";
} catch (\Throwable $e) {
    echo "ERROR rendering view: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}

echo "\n--- 2. Testing CS Tracking View Rendering (Public Map Feature) ---\n";
try {
    $trackingView = view('cs.tracking', [
        'trackingNumber' => 'DTS-BTM-2611-0001',
        'shipment' => [
            'resi' => 'DTS-BTM-2611-0001',
            'no_bl' => 'BL-DTS-001',
            'no_container' => 'SPIL8821904',
            'container_spec' => '1x Container 20 Feet',
            'status' => 'Sedang Berlayar Menuju Hub Tujuan',
            'status_badge' => 'Sedang Berlayar',
            'service_mode' => 'Laut FCL',
            'fleet_type' => 'Laut',
            'fleet_name' => 'MV. MERATUS JAYAPURA',
            'origin' => 'BATAM',
            'destination' => 'JAKARTA',
            'origin_city' => 'BATAM',
            'destination_city' => 'JAKARTA',
            'sender' => 'PT Schneider Electric Batam',
            'sender_address' => 'Batamindo Industrial Park',
            'receiver' => 'PT Telkom Indonesia',
            'receiver_address' => 'Jl. Gatot Subroto Kav. 52 Jakarta',
            'stages' => [],
            'checkpoints' => [],
            'pkg_total' => '50 Qty / Koli',
            'weight' => '1200 Kg',
            'volume' => '15.5 CBM',
            'items' => [
                ['name' => 'Mesin Kompresor Industri', 'colly' => 50, 'weight' => '1200 Kg', 'desc' => 'Normal Cargo']
            ],
            'pod' => null,
            'pod_foto' => null,
            'current_stage_number' => 3,
            'estimated_arrival' => 'Besok, 18:00 WIB',
            'customs_doc' => 'PPFTZ-03',
            'customs_status' => 'Selesai Bea Cukai',
        ],
        'sampleResiList' => ['DTS-BTM-2611-0001'],
        'search' => 'DTS-BTM-2611-0001'
    ])->render();

    $trackingChecks = [
        'routeMap container exists' => str_contains($trackingView, 'id="routeMap"'),
        'Leaflet CSS included' => str_contains($trackingView, 'leaflet.css'),
        'Leaflet JS included' => str_contains($trackingView, 'leaflet.js'),
        'Pipeline progress' => str_contains($trackingView, 'Logistics Pipeline'),
    ];

    foreach ($trackingChecks as $name => $ok) {
        echo ($ok ? " [PASS] " : " [FAIL] ") . "$name\n";
    }
    echo "CS Tracking View Rendered Successfully with Map & Pipeline!\n";
} catch (\Throwable $e) {
    echo "ERROR rendering tracking view: " . $e->getMessage() . "\n";
}
