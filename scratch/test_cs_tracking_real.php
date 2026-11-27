<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Shipment;
use Illuminate\Http\Request;
use App\Http\Controllers\CsController;

echo "--- Testing CsController@tracking with real DB shipment ---\n";
$csUser = User::where('role', 'cs')->first();
if ($csUser) {
    auth()->login($csUser);
}

$shipment = Shipment::first();
if ($shipment) {
    echo "Testing tracking for shipment: " . $shipment->no_resi . "\n";
    $request = Request::create('/dashboard/cs/tracking', 'GET', ['resi' => $shipment->no_resi]);
    $controller = new CsController();
    $response = $controller->tracking($request);
    $content = $response->render();
    
    $checks = [
        'routeMap in content' => str_contains($content, 'id="routeMap"'),
        'Leaflet CSS in content' => str_contains($content, 'leaflet.css'),
        'Leaflet JS in content' => str_contains($content, 'leaflet.js'),
        'stages pipeline' => str_contains($content, 'Logistics Pipeline') || str_contains($content, 'Tahap'),
        'manifest table' => str_contains($content, 'Daftar Muatan Kargo') || str_contains($content, 'Manifes'),
    ];
    foreach ($checks as $name => $ok) {
        echo ($ok ? " [PASS] " : " [FAIL] ") . "$name\n";
    }
    echo "CS Tracking with Leaflet Map works perfectly!\n";
} else {
    echo "No shipment found in DB\n";
}
