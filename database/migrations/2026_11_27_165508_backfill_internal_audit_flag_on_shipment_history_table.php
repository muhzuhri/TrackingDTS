<?php

use App\Models\ShipmentHistory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tandai seluruh riwayat audit persetujuan/revisi internal lama agar tidak tampil di Lacak Resi.
     */
    public function up(): void
    {
        if (!Schema::hasTable('shipment_history') || !Schema::hasColumn('shipment_history', 'is_internal_audit')) {
            return;
        }

        DB::table('shipment_history')
            ->where(function ($q) {
                $q->whereIn('status', ShipmentHistory::INTERNAL_AUDIT_STATUSES)
                    ->orWhere('keterangan', 'like', 'Tiket #%')
                    ->orWhere('keterangan', 'like', 'Admin memverifikasi%')
                    ->orWhere('keterangan', 'like', 'Manager menyetujui%')
                    ->orWhere('keterangan', 'like', 'Manager menolak%');
            })
            ->update(['is_internal_audit' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data backfill does not alter schema.
    }
};
