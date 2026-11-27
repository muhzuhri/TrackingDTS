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
            $table->decimal('tarif_freight', 15, 2)->default(0)->after('ppn');
            $table->decimal('jasa_dokumen', 15, 2)->default(0)->after('tarif_freight');
            $table->decimal('harga_bm', 15, 2)->default(0)->after('jasa_dokumen');
            $table->decimal('persen_bm', 5, 2)->default(0)->after('harga_bm');
            $table->decimal('total_bm', 15, 2)->default(0)->after('persen_bm');
            $table->decimal('harga_pph', 15, 2)->default(0)->after('total_bm');
            $table->decimal('persen_pph', 5, 2)->default(0)->after('harga_pph');
            $table->decimal('total_pph', 15, 2)->default(0)->after('persen_pph');
            $table->decimal('harga_ppn', 15, 2)->default(0)->after('total_pph');
            $table->decimal('persen_ppn', 5, 2)->default(0)->after('harga_ppn');
            $table->decimal('total_ppn', 15, 2)->default(0)->after('persen_ppn');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'tarif_freight',
                'jasa_dokumen',
                'harga_bm',
                'persen_bm',
                'total_bm',
                'harga_pph',
                'persen_pph',
                'total_pph',
                'harga_ppn',
                'persen_ppn',
                'total_ppn',
            ]);
        });
    }
};
