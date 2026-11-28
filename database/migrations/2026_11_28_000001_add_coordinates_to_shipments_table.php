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
            if (!Schema::hasColumn('shipments', 'origin_lat')) {
                $table->decimal('origin_lat', 10, 7)->nullable()->after('pengirim_kodepos');
            }
            if (!Schema::hasColumn('shipments', 'origin_lng')) {
                $table->decimal('origin_lng', 11, 7)->nullable()->after('origin_lat');
            }
            if (!Schema::hasColumn('shipments', 'dest_lat')) {
                $table->decimal('dest_lat', 10, 7)->nullable()->after('penerima_kodepos');
            }
            if (!Schema::hasColumn('shipments', 'dest_lng')) {
                $table->decimal('dest_lng', 11, 7)->nullable()->after('dest_lat');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'dest_lng')) {
                $table->dropColumn('dest_lng');
            }
            if (Schema::hasColumn('shipments', 'dest_lat')) {
                $table->dropColumn('dest_lat');
            }
            if (Schema::hasColumn('shipments', 'origin_lng')) {
                $table->dropColumn('origin_lng');
            }
            if (Schema::hasColumn('shipments', 'origin_lat')) {
                $table->dropColumn('origin_lat');
            }
        });
    }
};
