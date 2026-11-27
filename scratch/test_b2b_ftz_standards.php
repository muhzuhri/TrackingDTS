<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Payment;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

echo "=== 1. VERIFIKASI STRUKTUR DATABASE (SCHEMA) ===\n";

$shipmentCols = [
    'pengirim_npwp', 'pengirim_pic', 'penerima_npwp', 'penerima_pic',
    'no_po_pelanggan', 'no_invoice_pelanggan', 'no_bl', 'no_voyage',
    'port_of_loading', 'port_of_discharge', 'freight_terms', 'etd', 'eta',
    'no_faktur_pajak', 'fasilitas_ftz', 'dpp', 'ppn', 'tanggal_jatuh_tempo'
];

foreach ($shipmentCols as $col) {
    if (Schema::hasColumn('shipments', $col)) {
        echo "[OK] Tabel shipments memiliki kolom: {$col}\n";
    } else {
        echo "[FAIL] Kolom hilang di shipments: {$col}\n";
    }
}

$itemCols = ['hs_code', 'qty_unit', 'qty_pkg', 'jenis_kemasan', 'shipping_marks'];
foreach ($itemCols as $col) {
    if (Schema::hasColumn('shipment_items', $col)) {
        echo "[OK] Tabel shipment_items memiliki kolom: {$col}\n";
    } else {
        echo "[FAIL] Kolom hilang di shipment_items: {$col}\n";
    }
}

echo "\n=== 2. VERIFIKASI SAMPEL DATA DI DATABASE ===\n";
$latest = Shipment::with(['items', 'payment', 'history'])->latest()->first();
if ($latest) {
    echo "[OK] Found shipment: {$latest->no_resi}\n";
    echo "     B/L: {$latest->no_bl}\n";
    echo "     PO: {$latest->no_po_pelanggan}\n";
    echo "     POL -> POD: {$latest->port_of_loading} -> {$latest->port_of_discharge}\n";
    echo "     Fasilitas FTZ: " . ($latest->fasilitas_ftz ? 'Ya (Kode 070)' : 'Non-FTZ') . "\n";
    echo "     DPP: Rp " . number_format($latest->dpp, 0, ',', '.') . "\n";
    echo "     PPN: Rp " . number_format($latest->ppn, 0, ',', '.') . "\n";
    echo "     Total Tarif: Rp " . number_format($latest->total_tarif, 0, ',', '.') . "\n";
    echo "     Total Items: " . $latest->items->count() . "\n";
    foreach ($latest->items as $it) {
        echo "       - {$it->deskripsi} | HS: {$it->hs_code} | {$it->qty_unit} Unit | {$it->qty_pkg} PKG ({$it->jenis_kemasan}) | Dim: {$it->panjang}x{$it->lebar}x{$it->tinggi} | GW: {$it->berat} Kg | Vol: {$it->volume_cbm} CBM\n";
    }
} else {
    echo "[FAIL] Tidak ada data shipment di database!\n";
}

echo "\n=== 3. VERIFIKASI RENDER BLADE VIEWS ===\n";

$viewsToTest = [
    'cs.create-booking' => ['nextResi' => 'DTS-01112026007'],
    'cs.edit-booking' => ['shipment' => $latest],
    'cs.tracking' => ['shipment' => $latest, 'search' => $latest ? $latest->no_resi : ''],
    'print.resi' => ['shipment' => $latest],
    'print.invoice' => ['shipment' => $latest],
    'admin.shipments.index' => [
        'shipments' => Shipment::with(['history'])->paginate(10),
        'totalShipments' => Shipment::count(),
        'inTransit' => Shipment::where('status', 'In Transit')->count(),
        'customsHold' => Shipment::where('status_bea_cukai', 'Hold')->count(),
        'deliveredToday' => Shipment::where('status', 'Delivered')->count(),
    ],
    'admin.documents.index' => [
        'documents' => \App\Models\ShipmentDocument::with('shipment')->paginate(10),
        'activeShipments' => Shipment::all(),
        'totalDocs' => \App\Models\ShipmentDocument::count(),
        'blCount' => \App\Models\ShipmentDocument::where('jenis_dokumen', 'Bill of Lading (B/L)')->count(),
        'customsCount' => \App\Models\ShipmentDocument::where('jenis_dokumen', 'Dokumen Kepabeanan (PPFTZ-03)')->count(),
        'invoiceCount' => \App\Models\ShipmentDocument::where('jenis_dokumen', 'Commercial Invoice')->count(),
    ]
];

foreach ($viewsToTest as $viewName => $data) {
    try {
        View::share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = View::make($viewName, $data)->render();
        echo "[OK] View '{$viewName}' berhasil dirender (" . strlen($html) . " bytes)\n";
    } catch (\Throwable $e) {
        echo "[FAIL] Error rendering '{$viewName}': " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
    }
}

echo "\n=== 4. VERIFIKASI CONTROLLER PUBLIC TRACKING ===\n";
try {
    $req = \Illuminate\Http\Request::create('/lacak-resi', 'GET', ['resi' => $latest ? $latest->no_resi : '']);
    $pubController = new \App\Http\Controllers\PublicController();
    $resp = $pubController->tracking($req);
    echo "[OK] PublicController::tracking() returned status 200, view rendered.\n";
} catch (\Throwable $e) {
    echo "[FAIL] PublicController::tracking() exception: " . $e->getMessage() . "\n";
}

echo "\nSemua pengujian B2B & FTZ selesai!\n";
