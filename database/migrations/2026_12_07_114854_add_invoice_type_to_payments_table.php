<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'invoice_type')) {
                $table->enum('invoice_type', ['client', 'vendor'])->default('client')->after('shipment_id');
            }
            if (!Schema::hasColumn('payments', 'dp_percentage')) {
                $table->decimal('dp_percentage', 5, 2)->nullable()->after('dp_amount');
            }
            $table->index('no_invoice');
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->index('invoice_status');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['no_invoice']);
            if (Schema::hasColumn('payments', 'dp_percentage')) {
                $table->dropColumn('dp_percentage');
            }
            if (Schema::hasColumn('payments', 'invoice_type')) {
                $table->dropColumn('invoice_type');
            }
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex(['invoice_status']);
        });
    }
};
