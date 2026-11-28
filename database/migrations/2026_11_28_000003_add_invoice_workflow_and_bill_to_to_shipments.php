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
            if (!Schema::hasColumn('shipments', 'invoice_bill_to')) {
                // Pilihan penagihan invoice: 'pengirim', 'penerima', 'vendor'
                $table->string('invoice_bill_to')->default('pengirim')->after('dest_lng');
            }

            if (!Schema::hasColumn('shipments', 'invoice_status')) {
                // Status persetujuan dokumen invoice:
                // 'pending_admin'   => baru dibuat, menunggu review Admin
                // 'pending_manager' => admin mereview & eskalasi, menunggu persetujuan Manager
                // 'approved'        => disetujui Manager, invoice resmi dapat dicetak
                // 'rejected'        => ditolak / revisi
                $table->string('invoice_status')->default('pending_admin')->after('invoice_bill_to');
            }

            if (!Schema::hasColumn('shipments', 'invoice_admin_notes')) {
                $table->text('invoice_admin_notes')->nullable()->after('invoice_status');
            }

            if (!Schema::hasColumn('shipments', 'invoice_manager_notes')) {
                $table->text('invoice_manager_notes')->nullable()->after('invoice_admin_notes');
            }

            if (!Schema::hasColumn('shipments', 'invoice_approved_at')) {
                $table->timestamp('invoice_approved_at')->nullable()->after('invoice_manager_notes');
            }
        });

        // Set semua data pengiriman yang sudah ada sebelumnya menjadi 'approved' agar data historis tetap bisa dicetak
        DB::table('shipments')->whereNull('invoice_approved_at')->update([
            'invoice_status' => 'approved',
            'invoice_approved_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_bill_to',
                'invoice_status',
                'invoice_admin_notes',
                'invoice_manager_notes',
                'invoice_approved_at',
            ]);
        });
    }
};
