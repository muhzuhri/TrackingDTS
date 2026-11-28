<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom pengiriman lokal Batam & pilihan zona FCL ke tabel shipments.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'is_batam_local')) {
                $table->boolean('is_batam_local')->default(false);
            }
            if (!Schema::hasColumn('shipments', 'zona_batam')) {
                $table->string('zona_batam', 150)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'zona_batam')) {
                $table->dropColumn('zona_batam');
            }
            if (Schema::hasColumn('shipments', 'is_batam_local')) {
                $table->dropColumn('is_batam_local');
            }
        });
    }
};
