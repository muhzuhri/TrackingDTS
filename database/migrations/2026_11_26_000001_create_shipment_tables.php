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
        // 1. Table Shipments
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('no_resi')->unique(); // DTS-01MMYYYY###
            
            // Pengirim
            $table->string('pengirim_nama');
            $table->string('pengirim_telepon');
            $table->text('pengirim_alamat');
            $table->string('pengirim_provinsi')->nullable();
            $table->string('pengirim_kota')->nullable();
            $table->string('pengirim_kecamatan')->nullable();
            $table->string('pengirim_kelurahan')->nullable();
            $table->string('pengirim_kodepos')->nullable();

            // Penerima
            $table->string('penerima_nama');
            $table->string('penerima_telepon');
            $table->text('penerima_alamat');
            $table->string('penerima_provinsi')->nullable();
            $table->string('penerima_kota')->nullable();
            $table->string('penerima_kecamatan')->nullable();
            $table->string('penerima_kelurahan')->nullable();
            $table->string('penerima_kodepos')->nullable();

            // Layanan & Armada
            $table->string('moda_layanan'); // Darat, Laut LCL, Laut FCL, Udara, Kombinasi
            $table->string('kota_asal');
            $table->string('kota_tujuan');
            $table->string('nama_kapal')->nullable();
            $table->text('no_kontainer')->nullable(); // Multi container dipisah koma

            // Kalkulasi Kargo
            $table->integer('total_pcs')->default(1);
            $table->decimal('total_berat', 10, 2)->default(0); // Kg
            $table->decimal('total_volume', 10, 3)->default(0); // CBM
            $table->decimal('total_tarif', 15, 2)->default(0); // Rp
            $table->date('tanggal_rencana');

            // Status Operasional & Pabean
            $table->string('status')->default('Booking'); // Booking, Diproses, Dalam Perjalanan, Terkirim, Dibatalkan
            $table->string('status_bea_cukai')->default('Pending'); // Pending, PPFTZ-03 Selesai (Jalur Hijau), Jalur Merah, dll
            
            // Proof of Delivery
            $table->string('pod_foto')->nullable();
            $table->string('pod_penerima')->nullable();

            // Created By
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });

        // 2. Table Shipment Items
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('deskripsi');
            $table->integer('qty')->default(1);
            $table->decimal('panjang', 8, 2)->default(0); // cm
            $table->decimal('lebar', 8, 2)->default(0);   // cm
            $table->decimal('tinggi', 8, 2)->default(0);  // cm
            $table->decimal('berat', 10, 2)->default(0);  // kg
            $table->decimal('volume_cbm', 10, 3)->default(0); // CBM
            $table->timestamps();
        });

        // 3. Table Payments
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->decimal('jumlah', 15, 2)->default(0);
            $table->enum('status_pembayaran', ['Unpaid', 'Paid'])->default('Unpaid');
            $table->timestamps();
        });

        // 4. Table Shipment History
        Schema::create('shipment_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('status');
            $table->string('lokasi');
            $table->text('keterangan')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_history');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
