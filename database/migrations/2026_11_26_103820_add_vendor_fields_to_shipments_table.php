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
            $table->boolean('is_vendor')->default(false)->after('penerima_kodepos');
            $table->string('vendor_nama')->nullable()->after('is_vendor');
            $table->string('vendor_npwp')->nullable()->after('vendor_nama');
            $table->string('vendor_pic')->nullable()->after('vendor_npwp');
            $table->string('vendor_telepon')->nullable()->after('vendor_pic');
            $table->text('vendor_alamat')->nullable()->after('vendor_telepon');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'is_vendor',
                'vendor_nama',
                'vendor_npwp',
                'vendor_pic',
                'vendor_telepon',
                'vendor_alamat',
            ]);
        });
    }
};
