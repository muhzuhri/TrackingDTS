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
        Schema::create('fleets', function (Blueprint $table) {
            $table->id();
            $table->string('plat_nomor')->nullable();
            $table->enum('jenis_layanan', ['Darat', 'Laut', 'Udara'])->default('Darat');
            $table->string('jenis_armada'); // Wingbox, Trailer 40ft, Kapal Kargo, Kargo Udara
            $table->string('nama_kapal_maskapai')->nullable();
            $table->string('rute'); // misal: Batam - Jakarta
            $table->string('kapasitas'); // misal: 20 Ton / 33 CBM
            $table->enum('status_armada', ['Tersedia', 'Bertugas', 'Maintenance'])->default('Tersedia');
            $table->timestamps();
        });

        Schema::create('shipment_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');
            $table->string('jenis_dokumen'); // Bill of Lading (B/L), Commercial Invoice, Packing List, Customs Document (PPFTZ-03)
            $table->string('nomor_dokumen');
            $table->string('nama_file')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('uploaded_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_documents');
        Schema::dropIfExists('fleets');
    }
};
