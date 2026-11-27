<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'ukuran_kontainer')) {
                $table->string('ukuran_kontainer')->nullable()->after('no_kontainer');
            }
            if (!Schema::hasColumn('shipments', 'jumlah_kontainer')) {
                $table->integer('jumlah_kontainer')->default(0)->after('ukuran_kontainer');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['ukuran_kontainer', 'jumlah_kontainer']);
        });
    }
};
