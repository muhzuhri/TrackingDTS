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
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->string('file_penawaran')->nullable()->after('nomor_penawaran');
            $table->string('file_po')->nullable()->after('nomor_po');
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->string('file_penawaran')->nullable()->after('nomor_penawaran');
            $table->string('file_po_pelanggan')->nullable()->after('no_po_pelanggan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->dropColumn(['file_penawaran', 'file_po']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['file_penawaran', 'file_po_pelanggan']);
        });
    }
};
