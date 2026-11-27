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
            $table->string('vendor_provinsi')->nullable()->after('vendor_alamat');
            $table->string('vendor_kota')->nullable()->after('vendor_provinsi');
            $table->string('vendor_kecamatan')->nullable()->after('vendor_kota');
            $table->string('vendor_kelurahan')->nullable()->after('vendor_kecamatan');
            $table->string('vendor_kodepos')->nullable()->after('vendor_kelurahan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_provinsi',
                'vendor_kota',
                'vendor_kecamatan',
                'vendor_kelurahan',
                'vendor_kodepos',
            ]);
        });
    }
};
