<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

echo "=== TEST OFFLINE INDONESIAN REGIONS & INVOICE STATUS ===\n\n";

$request = Illuminate\Http\Request::create('/dashboard/cs/booking/create', 'GET');
$response = $kernel->handle($request);
$status = $response->getStatusCode();
$content = $response->getContent();

echo "1. Status: $status\n";
if ($status === 200) {
    // Cek keberadaan kamus offline
    $hasOfflineProvinces = strpos($content, 'KEPULAUAN RIAU') !== false && strpos($content, 'SUMATERA SELATAN') !== false && strpos($content, 'allProvinces') !== false;
    // Cek dropdown kota pengirim & penerima
    $hasSenderReg = strpos($content, 'senderRegName') !== false;
    $hasReceiverReg = strpos($content, 'receiverRegName') !== false;
    // Cek status invoice (Ada / Tidak Ada select)
    $hasInvoiceSelect = strpos($content, 'status_invoice_pelanggan') !== false && strpos($content, 'Ada (Invoice Klien Tersedia / Terlampir)') !== false;

    echo "2. Kamus 38 Provinsi & Kota Terpasang: " . ($hasOfflineProvinces ? 'YES [PASS]' : 'NO [FAIL]') . "\n";
    echo "3. Dropdown Kota Terkoneksi: " . ($hasSenderReg && $hasReceiverReg ? 'YES [PASS]' : 'NO [FAIL]') . "\n";
    echo "4. Opsi Status Invoice (Ada / Tidak Ada): " . ($hasInvoiceSelect ? 'YES [PASS]' : 'NO [FAIL]') . "\n";
} else {
    echo "Route failed with status $status\n";
}
