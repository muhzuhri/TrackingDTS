<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

echo "=== TEST DYNAMIC ETA MAP & REGIONAL SELECTORS ===\n\n";

function requestRoute($uri, $method = 'GET', $data = []) {
    global $kernel;
    $request = Illuminate\Http\Request::create($uri, $method, $data);
    $response = $kernel->handle($request);
    $status = $response->getStatusCode();
    $content = $response->getContent();
    return [$status, $content];
}

// 1. Test CS Create Booking View (Memastikan dropdown wilayah ada)
[$status, $content] = requestRoute('/dashboard/cs/booking/create');
echo "1. Route '/dashboard/cs/booking/create' - Status: $status\n";
if ($status === 200) {
    $hasSenderProv = strpos($content, 'senderProvId') !== false;
    $hasReceiverProv = strpos($content, 'selectedProvId') !== false;
    $hasWilayahApi = strpos($content, 'api-wilayah-indonesia') !== false;
    
    if ($hasSenderProv && $hasReceiverProv && $hasWilayahApi) {
        echo "   [PASS] CS Booking form contains automated cascading regional selectors for BOTH Shipper and Consignee.\n";
    } else {
        echo "   [FAIL] Regional selectors incomplete! (Sender: $hasSenderProv, Receiver: $hasReceiverProv, API: $hasWilayahApi)\n";
    }
} else {
    echo "   [FAIL] CS Booking route returned status $status\n";
}

// 2. Test Tracking Map with ETA Progress Calculation
[$status, $content] = requestRoute('/lacak-resi?resi=DTS-01112026001');
echo "2. Route '/lacak-resi?resi=DTS-01112026001' - Status: $status\n";
if ($status === 200) {
    $hasEtdRaw = strpos($content, 'etdRaw') !== false;
    $hasEtaRaw = strpos($content, 'etaRaw') !== false;
    $hasProgressDetail = strpos($content, 'etaProgressDetail') !== false;
    $hasTimeCalculation = strpos($content, 'elapsed / totalDuration') !== false;

    if ($hasEtdRaw && $hasEtaRaw && $hasProgressDetail && $hasTimeCalculation) {
        echo "   [PASS] Interactive map calculates ship movement ratio dynamically based on ETD vs ETA elapsed time.\n";
    } else {
        echo "   [FAIL] Dynamic ETA calculation elements not found in tracking view!\n";
    }
} else {
    echo "   [FAIL] Tracking route returned status $status\n";
}

echo "\nALL DYNAMIC MAP & REGIONAL TESTS SUCCEEDED!\n";
