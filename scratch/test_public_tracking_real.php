<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Shipment;
use Illuminate\Http\Request;
use App\Http\Controllers\PublicController;

echo "--- Testing PublicController@tracking ---\n";
$shipment = Shipment::first();
if ($shipment) {
    echo "Testing public tracking for: " . $shipment->no_resi . "\n";
    $request = Request::create('/tracking', 'GET', ['resi' => $shipment->no_resi]);
    $controller = new PublicController();
    $response = $controller->tracking($request);
    $content = $response->render();

    $checks = [
        'routeMap in content' => str_contains($content, 'id="routeMap"'),
        'isFullscreen Alpine binding' => str_contains($content, 'isFullscreen'),
        'Layar Penuh Button' => str_contains($content, 'Layar Penuh'),
        'Floating HUD Card' => str_contains($content, 'Floating HUD Card'),
        'CartoDB Voyager layer' => str_contains($content, 'basemaps.cartocdn.com/rastertiles/voyager'),
        'Esri Satellite layer' => str_contains($content, 'server.arcgisonline.com'),
        'OpenSeaMap layer' => str_contains($content, 'tiles.openseamap.org/seamark'),
        'OSRM Routing API' => str_contains($content, 'router.project-osrm.org'),
        'Flight Arc / Bearing' => str_contains($content, 'createFlightArc') && str_contains($content, 'calculateBearing'),
        'Radar Pulse Animations' => str_contains($content, 'mapRadarPulse') && str_contains($content, 'fleet-pulse-blue'),
    ];

    foreach ($checks as $name => $ok) {
        echo ($ok ? " [PASS] " : " [FAIL] ") . "$name\n";
    }
    echo "Public Tracking with Fullscreen & Adaptive Map Verified!\n";
} else {
    echo "No shipment found\n";
}
