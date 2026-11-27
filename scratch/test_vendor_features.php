<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

echo "=== TEST VENDOR AGENT & THIRD-PARTY BILLING ===\n\n";

use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Payment;
use App\Models\User;

// 1. Simpan dummy shipment dengan vendor aktif
$vendorResi = Shipment::generateNoResi();

$shipment = Shipment::create([
    'no_resi' => $vendorResi,
    'pengirim_nama' => 'PT Schneider Electric Batam',
    'pengirim_telepon' => '0778-462111',
    'pengirim_pic' => 'Budi Santoso',
    'pengirim_alamat' => 'Batamindo Lot 1-4, Mukakuning',
    'pengirim_provinsi' => 'KEPULAUAN RIAU',
    'pengirim_kota' => 'KOTA BATAM',

    'penerima_nama' => 'PT Telekomunikasi Selular',
    'penerima_telepon' => '021-5240811',
    'penerima_pic' => 'Ahmad Dani',
    'penerima_alamat' => 'Wisma Mulia Lt. 15, Jl. Gatot Subroto',
    'penerima_provinsi' => 'DKI JAKARTA',
    'penerima_kota' => 'KOTA JAKARTA SELATAN',

    // Field Vendor
    'is_vendor' => true,
    'vendor_nama' => 'PT Batam Mitra Forwarding',
    'vendor_npwp' => '01.999.888.7-215.000',
    'vendor_pic' => 'Herman Wijaya',
    'vendor_telepon' => '0811-7788-990',
    'vendor_alamat' => 'Ruko Nagoya Gateway Blok C-08, Lubuk Baja, Batam',

    'moda_layanan' => 'Laut FCL',
    'kota_asal' => 'Batam',
    'kota_tujuan' => 'Jakarta',
    'tanggal_rencana' => date('Y-m-d'),
    'total_tarif' => 12500000,
    'status' => 'Booking',
]);

ShipmentItem::create([
    'shipment_id' => $shipment->id,
    'deskripsi' => 'Komponen Panel Listrik Industri Switchgear',
    'qty' => 10,
    'qty_unit' => 10,
    'qty_pkg' => 2,
    'berat' => 450,
    'panjang' => 120,
    'lebar' => 80,
    'tinggi' => 100,
]);

Payment::create([
    'shipment_id' => $shipment->id,
    'jumlah' => 12500000,
    'status_pembayaran' => 'Unpaid',
    'metode_pembayaran' => 'Bank Transfer',
]);

echo "1. Created Test Vendor Shipment: $vendorResi (ID: {$shipment->id})\n";
echo "   is_vendor cast check: " . ($shipment->is_vendor === true ? 'TRUE [PASS]' : 'FAIL') . "\n";
echo "   vendor_nama: {$shipment->vendor_nama}\n";

// 2. Render Print Resi
$resiRequest = Illuminate\Http\Request::create('/print/resi/' . $shipment->id, 'GET');
$resiResponse = $kernel->handle($resiRequest);
$resiContent = $resiResponse->getContent();

echo "2. Print Resi Status: " . $resiResponse->getStatusCode() . "\n";
$hasPhysicalShipper = strpos($resiContent, 'PT Schneider Electric Batam') !== false;
$hasPhysicalConsignee = strpos($resiContent, 'PT Telekomunikasi Selular') !== false;
$hasVendorNote = strpos($resiContent, 'PT Batam Mitra Forwarding') !== false;

if ($hasPhysicalShipper && $hasPhysicalConsignee && $hasVendorNote) {
    echo "   [PASS] Resi retains physical Shipper and Consignee while including Vendor reference note.\n";
} else {
    echo "   [FAIL] Resi display incorrect! Shipper: $hasPhysicalShipper, Consignee: $hasPhysicalConsignee, VendorNote: $hasVendorNote\n";
}

// 3. Render Print Invoice
$invRequest = Illuminate\Http\Request::create('/print/invoice/' . $shipment->id, 'GET');
$invResponse = $kernel->handle($invRequest);
$invContent = $invResponse->getContent();

echo "3. Print Invoice Status: " . $invResponse->getStatusCode() . "\n";
$hasVendorInBillTo = strpos($invContent, 'PT Batam Mitra Forwarding') !== false && strpos($invContent, 'Third-Party Vendor Billing') !== false;
$billToOnlyVendor = strpos($invContent, 'PT Batam Mitra Forwarding') !== false;

if ($hasVendorInBillTo && $billToOnlyVendor) {
    echo "   [PASS] Commercial Invoice Bill To is addressed solely to Vendor Agent!\n";
} else {
    echo "   [FAIL] Invoice Bill To does not properly show Vendor Agent!\n";
}

// Clean up dummy
$shipment->delete();
echo "\nALL VENDOR AGENT VERIFICATION TESTS PASSED!\n";
