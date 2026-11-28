<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('shipments')) {
            if (Schema::hasColumn('shipments', 'no_kontainer') && !Schema::hasIndex('shipments', 'shipments_no_kontainer_index')) {
                if (DB::getDriverName() === 'mysql') {
                    // no_kontainer bertipe TEXT di MySQL sehingga wajib memakai prefix length
                    DB::statement('CREATE INDEX shipments_no_kontainer_index ON shipments (no_kontainer(100))');
                } else {
                    Schema::table('shipments', function (Blueprint $table) {
                        $table->index('no_kontainer', 'shipments_no_kontainer_index');
                    });
                }
            }

            Schema::table('shipments', function (Blueprint $table) {
                if (Schema::hasColumn('shipments', 'no_resi') && !Schema::hasIndex('shipments', ['no_resi'])) {
                    $table->unique('no_resi', 'shipments_no_resi_unique');
                }

                foreach (['status', 'moda_layanan', 'tanggal_rencana', 'created_at'] as $column) {
                    if (Schema::hasColumn('shipments', $column) && !Schema::hasIndex('shipments', [$column])) {
                        $table->index($column, "shipments_{$column}_index");
                    }
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (Schema::hasColumn('payments', 'status_pembayaran') && !Schema::hasIndex('payments', ['status_pembayaran'])) {
                    $table->index('status_pembayaran', 'payments_status_pembayaran_index');
                }
            });
        }

        if (Schema::hasTable('shipment_history')) {
            if (!Schema::hasColumn('shipment_history', 'is_internal_audit')) {
                Schema::table('shipment_history', function (Blueprint $table) {
                    if (Schema::hasColumn('shipment_history', 'updated_by')) {
                        $table->boolean('is_internal_audit')->default(false)->after('updated_by');
                    } else {
                        $table->boolean('is_internal_audit')->default(false);
                    }
                });
            }

            Schema::table('shipment_history', function (Blueprint $table) {
                if (Schema::hasColumn('shipment_history', 'shipment_id') && !Schema::hasIndex('shipment_history', ['shipment_id'])) {
                    $table->index('shipment_id', 'shipment_history_shipment_id_index');
                }
                if (Schema::hasColumn('shipment_history', 'is_internal_audit') && !Schema::hasIndex('shipment_history', ['is_internal_audit'])) {
                    $table->index('is_internal_audit', 'shipment_history_is_internal_audit_index');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('shipments')) {
            if (Schema::hasIndex('shipments', 'shipments_no_kontainer_index')) {
                if (DB::getDriverName() === 'mysql') {
                    DB::statement('DROP INDEX shipments_no_kontainer_index ON shipments');
                } else {
                    Schema::table('shipments', function (Blueprint $table) {
                        $table->dropIndex('shipments_no_kontainer_index');
                    });
                }
            }

            Schema::table('shipments', function (Blueprint $table) {
                foreach (['status', 'moda_layanan', 'tanggal_rencana', 'created_at'] as $column) {
                    $indexName = "shipments_{$column}_index";
                    if (Schema::hasIndex('shipments', $indexName)) {
                        $table->dropIndex($indexName);
                    }
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (Schema::hasIndex('payments', 'payments_status_pembayaran_index')) {
                    $table->dropIndex('payments_status_pembayaran_index');
                }
            });
        }

        if (Schema::hasTable('shipment_history')) {
            Schema::table('shipment_history', function (Blueprint $table) {
                if (Schema::hasIndex('shipment_history', 'shipment_history_is_internal_audit_index')) {
                    $table->dropIndex('shipment_history_is_internal_audit_index');
                }
                if (Schema::hasIndex('shipment_history', 'shipment_history_shipment_id_index')) {
                    $table->dropIndex('shipment_history_shipment_id_index');
                }
                if (Schema::hasColumn('shipment_history', 'is_internal_audit')) {
                    $table->dropColumn('is_internal_audit');
                }
            });
        }
    }
};
