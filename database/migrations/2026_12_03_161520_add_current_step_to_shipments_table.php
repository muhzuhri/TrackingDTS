<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'current_step')) {
                $table->unsignedInteger('current_step')->nullable()->after('status');
            }
            if (!Schema::hasColumn('shipments', 'current_step_label')) {
                $table->string('current_step_label')->nullable()->after('current_step');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['current_step', 'current_step_label']);
        });
    }
};
