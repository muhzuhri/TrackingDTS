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
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'no_invoice')) {
                $table->string('no_invoice')->nullable()->after('shipment_id');
            }
            if (!Schema::hasColumn('payments', 'metode_pembayaran')) {
                $table->string('metode_pembayaran')->nullable()->after('jumlah');
            }
            if (!Schema::hasColumn('payments', 'tanggal_pembayaran')) {
                $table->timestamp('tanggal_pembayaran')->nullable()->after('status_pembayaran');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['no_invoice', 'metode_pembayaran', 'tanggal_pembayaran']);
        });
    }
};
