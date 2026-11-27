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
        Schema::table('shipments', function (Blueprint $table) {
            // Identitas Pajak & PIC
            $table->string('pengirim_npwp')->nullable()->after('pengirim_telepon');
            $table->string('pengirim_pic')->nullable()->after('pengirim_npwp');
            $table->string('penerima_npwp')->nullable()->after('penerima_telepon');
            $table->string('penerima_pic')->nullable()->after('penerima_npwp');

            // Dokumen Referensi Pelanggan B2B
            $table->string('no_po_pelanggan')->nullable()->after('penerima_kodepos');
            $table->string('no_invoice_pelanggan')->nullable()->after('no_po_pelanggan');

            // Pengapalan & Pelabuhan
            $table->string('no_bl')->nullable()->after('nama_kapal');
            $table->string('no_voyage')->nullable()->after('no_bl');
            $table->string('port_of_loading')->nullable()->after('kota_asal');
            $table->string('port_of_discharge')->nullable()->after('kota_tujuan');
            $table->string('freight_terms')->default('Freight Prepaid')->after('port_of_discharge');
            $table->date('etd')->nullable()->after('freight_terms');
            $table->date('eta')->nullable()->after('etd');

            // Pajak FTZ & Keuangan
            $table->string('no_faktur_pajak')->nullable()->after('status_bea_cukai');
            $table->boolean('fasilitas_ftz')->default(false)->after('no_faktur_pajak');
            $table->decimal('dpp', 15, 2)->default(0)->after('fasilitas_ftz');
            $table->decimal('ppn', 15, 2)->default(0)->after('dpp');
            $table->date('tanggal_jatuh_tempo')->nullable()->after('ppn');
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->string('hs_code')->nullable()->after('deskripsi');
            $table->integer('qty_unit')->default(1)->after('hs_code');
            $table->integer('qty_pkg')->default(1)->after('qty_unit');
            $table->string('jenis_kemasan')->default('PKG')->after('qty_pkg');
            $table->text('shipping_marks')->nullable()->after('volume_cbm');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'pengirim_npwp',
                'pengirim_pic',
                'penerima_npwp',
                'penerima_pic',
                'no_po_pelanggan',
                'no_invoice_pelanggan',
                'no_bl',
                'no_voyage',
                'port_of_loading',
                'port_of_discharge',
                'freight_terms',
                'etd',
                'eta',
                'no_faktur_pajak',
                'fasilitas_ftz',
                'dpp',
                'ppn',
                'tanggal_jatuh_tempo',
            ]);
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropColumn([
                'hs_code',
                'qty_unit',
                'qty_pkg',
                'jenis_kemasan',
                'shipping_marks',
            ]);
        });
    }
};
