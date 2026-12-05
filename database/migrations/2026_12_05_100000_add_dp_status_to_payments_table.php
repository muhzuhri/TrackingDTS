<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE payments MODIFY status_pembayaran ENUM('Unpaid', 'DP', 'Paid') NOT NULL DEFAULT 'Unpaid'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("UPDATE payments SET status_pembayaran = 'Unpaid' WHERE status_pembayaran = 'DP'");
        DB::statement("ALTER TABLE payments MODIFY status_pembayaran ENUM('Unpaid', 'Paid') NOT NULL DEFAULT 'Unpaid'");
    }
};
