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
        // 1. Tambah kolom bukti foto pick-up & pod pada tabel shipments
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'pickup_photo')) {
                $table->string('pickup_photo')->nullable()->after('pod_penerima');
            }
            if (!Schema::hasColumn('shipments', 'pickup_at')) {
                $table->timestamp('pickup_at')->nullable()->after('pickup_photo');
            }
            if (!Schema::hasColumn('shipments', 'pod_photo')) {
                $table->string('pod_photo')->nullable()->after('pickup_at');
            }
            if (!Schema::hasColumn('shipments', 'pod_at')) {
                $table->timestamp('pod_at')->nullable()->after('pod_photo');
            }
        });

        // 2. Tabel Segmen Rute Multimodal (shipment_legs)
        if (!Schema::hasTable('shipment_legs')) {
            Schema::create('shipment_legs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
                $table->unsignedInteger('leg_order')->default(1);
                $table->string('moda', 50)->default('darat'); // darat, laut, udara
                $table->string('origin_name');
                $table->decimal('origin_lat', 10, 7)->nullable();
                $table->decimal('origin_lng', 10, 7)->nullable();
                $table->string('destination_name');
                $table->decimal('destination_lat', 10, 7)->nullable();
                $table->decimal('destination_lng', 10, 7)->nullable();
                $table->string('armada_name')->nullable();
                $table->string('status', 30)->default('pending'); // pending, in_transit, completed
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['shipment_id', 'leg_order']);
            });
        }

        // 3. Tabel Riwayat Checkpoints Dinamis (shipment_checkpoints)
        if (!Schema::hasTable('shipment_checkpoints')) {
            Schema::create('shipment_checkpoints', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
                $table->foreignId('shipment_leg_id')->nullable()->constrained('shipment_legs')->nullOnDelete();
                $table->string('macro_status', 100)->nullable(); // Booking Diterima, Pick Up / Penjemputan, Dalam Perjalanan & Transit, Proses Pengantaran Akhir, Selesai (POD)
                $table->string('title');
                $table->string('location_name');
                $table->text('description')->nullable();
                $table->timestamp('happened_at');
                $table->string('created_by')->nullable();
                $table->timestamps();

                $table->index(['shipment_id', 'happened_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_checkpoints');
        Schema::dropIfExists('shipment_legs');

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['pickup_photo', 'pickup_at', 'pod_photo', 'pod_at']);
        });
    }
};
