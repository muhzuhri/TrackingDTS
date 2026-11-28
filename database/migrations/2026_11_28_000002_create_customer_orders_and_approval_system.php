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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('approved')->after('role'); // pending, approved, rejected
            }
        });

        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'nomor_penawaran')) {
                $table->string('nomor_penawaran')->nullable()->after('no_po_pelanggan');
            }
        });

        Schema::create('customer_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->onDelete('set null');
            
            // Referensi Kesepakatan
            $table->string('nomor_penawaran');
            $table->string('nomor_po');
            
            // Penerima / Consignee
            $table->string('penerima_nama');
            $table->string('penerima_pic')->nullable();
            $table->string('penerima_telepon');
            $table->text('penerima_alamat');
            
            // Titik Koordinat Peta
            $table->decimal('penerima_lat', 10, 7)->nullable();
            $table->decimal('penerima_lng', 10, 7)->nullable();
            
            // Wilayah Administratif
            $table->string('penerima_provinsi');
            $table->string('penerima_kota');
            $table->string('penerima_kecamatan');
            $table->string('penerima_kelurahan')->nullable();
            $table->string('penerima_kode_pos', 10)->nullable();
            
            // Catatan Pengiriman
            $table->text('catatan')->nullable();
            
            // Status: menunggu_cs, diproses, ditolak, selesai
            $table->string('status')->default('menunggu_cs');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_orders');

        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'nomor_penawaran')) {
                $table->dropColumn('nomor_penawaran');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
