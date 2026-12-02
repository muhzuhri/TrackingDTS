<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('no_sipdec', 100)->nullable()->after('no_invoice_pelanggan');
            $table->string('no_surat_dishub', 100)->nullable()->after('no_sipdec');
            $table->string('no_sppb', 100)->nullable()->after('no_surat_dishub');
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->string('jenis_barang', 50)->default('Non Dangerous Goods')->after('deskripsi');
            $table->string('dg_class', 100)->nullable()->after('jenis_barang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['no_sipdec', 'no_surat_dishub', 'no_sppb']);
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropColumn(['jenis_barang', 'dg_class']);
        });
    }
};
