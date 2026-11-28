<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by_admin');
            $table->json('previous_data')->nullable()->after('admin_notes');
            $table->json('changed_fields')->nullable()->after('proposed_data');
            $table->timestamp('approved_at')->nullable()->after('approved_by_manager');
        });
    }

    public function down(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->dropColumn(['reviewed_at', 'previous_data', 'changed_fields', 'approved_at']);
        });
    }
};
