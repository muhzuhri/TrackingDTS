<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

echo "=== TEST PUBLIC PAGES & FEATURES ===\n\n";

function requestRoute($uri) {
    global $kernel;
    $request = Illuminate\Http\Request::create($uri, 'GET');
    $response = $kernel->handle($request);
    $status = $response->getStatusCode();
    $content = $response->getContent();
    return [$status, $content];
}

// 1. Test Home (/)
[$status, $content] = requestRoute('/');
echo "1. Route '/' - Status: $status\n";
if ($status === 200 && strpos($content, 'Konektivitas Logistik') !== false) {
    echo "   [PASS] Home page loaded with correct hero and quick track.\n";
} else {
    echo "   [FAIL] Home page failed!\n";
}

// 2. Test Lacak Resi (/lacak-resi without query)
[$status, $content] = requestRoute('/lacak-resi');
echo "2. Route '/lacak-resi' (default) - Status: $status\n";
if ($status === 200 && strpos($content, 'Lacak Status Resi, Kontainer & B/L Kargo') !== false) {
    echo "   [PASS] Tracking page loaded successfully.\n";
} else {
    echo "   [FAIL] Tracking page failed!\n";
}

// 3. Test Smart Resi Search (/lacak-resi?resi=DTS-01112026001)
[$status, $content] = requestRoute('/lacak-resi?resi=DTS-01112026001');
echo "3. Route '/lacak-resi?resi=DTS-01112026001' - Status: $status\n";
if ($status === 200 && strpos($content, 'routeMap') !== false && strpos($content, 'unpkg.com/leaflet') !== false) {
    echo "   [PASS] Smart Resi search loaded Leaflet.js and route map container.\n";
} else {
    echo "   [FAIL] Leaflet map container not found!\n";
}

// 4. Test Search Resi without prefix (/lacak-resi?resi=01112026001)
[$status, $content] = requestRoute('/lacak-resi?resi=01112026001');
echo "4. Route '/lacak-resi?resi=01112026001' (Smart Search) - Status: $status\n";
if ($status === 200 && strpos($content, 'DTS-01112026001') !== false) {
    echo "   [PASS] Smart Search successfully resolved prefix-less query to actual shipment.\n";
} else {
    echo "   [FAIL] Smart Search failed to resolve prefix-less query!\n";
}

// 5. Test Cek Tarif (/cek-tarif)
[$status, $content] = requestRoute('/cek-tarif');
echo "5. Route '/cek-tarif' - Status: $status\n";
if ($status === 200 && strpos($content, 'Kalkulator Estimasi Tarif Kargo Batam') !== false && strpos($content, 'wa.me/628117700889') !== false) {
    echo "   [PASS] Rate calculator loaded with WhatsApp hotline link.\n";
} else {
    echo "   [FAIL] Rate calculator or WhatsApp link missing!\n";
}

echo "\nALL PUBLIC ROUTE TESTS COMPLETED!\n";
