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
            if (!Schema::hasColumn('shipments', 'no_sipdec')) {
                $table->string('no_sipdec')->nullable();
            }
            if (!Schema::hasColumn('shipments', 'no_ijin_dishub')) {
                $table->string('no_ijin_dishub')->nullable();
            }
            if (!Schema::hasColumn('shipments', 'no_sppb')) {
                $table->string('no_sppb')->nullable();
            }
            if (!Schema::hasColumn('shipments', 'sistem_pembayaran')) {
                $table->string('sistem_pembayaran')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $cols = array_filter(
                ['no_sipdec', 'no_ijin_dishub', 'no_sppb', 'sistem_pembayaran'],
                fn ($col) => Schema::hasColumn('shipments', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
