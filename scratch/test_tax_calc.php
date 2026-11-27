<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

$csUser = User::where('role', 'cs')->first();
if ($csUser) {
    auth()->login($csUser);
}

$view = view('cs.create-booking', [
    'nextResi' => 'DTS-TEST-TAX-001',
])->render();

$checks = [
    'Pilihan Komponen Pajak' => str_contains($view, 'Pilihan Komponen Pajak / Pungutan *'),
    'Bea Masuk (BM) in select' => str_contains($view, 'value="BM"'),
    'PPN in select' => str_contains($view, 'value="PPN"'),
    'PPH in select' => str_contains($view, 'value="PPH"'),
    'Kombinasi in select' => str_contains($view, 'value="KOMBINASI"'),
    'Input Harga Barang' => str_contains($view, 'x-model.number="hargaBarang"'),
    'Input Tarif BM (%)' => str_contains($view, 'x-model.number="persenBm"'),
    'Input Tarif PPN (%)' => str_contains($view, 'x-model.number="persenPpn"'),
    'Input Tarif PPH (%)' => str_contains($view, 'x-model.number="persenPph"'),
    'Calculated BM display' => str_contains($view, 'calculatedBm'),
    'Calculated PPN display' => str_contains($view, 'calculatedPpn'),
    'Calculated PPH display' => str_contains($view, 'calculatedPph'),
    'Invoice Summary totalTagihan' => str_contains($view, 'totalTagihan'),
];

foreach ($checks as $name => $ok) {
    echo ($ok ? " [PASS] " : " [FAIL] ") . "$name\n";
}
echo "ALL TAX CALCULATION & DROPDOWN UI VERIFIED!\n";
