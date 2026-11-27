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
        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('requested_by_cs')->constrained('users')->cascadeOnDelete();
            $table->enum('cs_request_type', ['update', 'delete'])->default('update');
            $table->text('cs_message');
            $table->foreignId('reviewed_by_admin')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_notes')->nullable();
            $table->json('proposed_data')->nullable();
            $table->foreignId('approved_by_manager')->nullable()->constrained('users')->nullOnDelete();
            $table->text('manager_notes')->nullable();
            $table->enum('status', ['pending_admin', 'pending_manager', 'approved', 'rejected'])->default('pending_admin');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('change_requests');
    }
};
