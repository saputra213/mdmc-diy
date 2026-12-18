<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_masuks', function (Blueprint $table) {
            $table->date('tanggal_kadaluarsa')->nullable()->after('tanggal_masuk');
        });

        DB::statement("
            UPDATE barang_masuks bm
            INNER JOIN barangs b ON b.id = bm.barang_id
            SET bm.tanggal_kadaluarsa = b.tanggal_kadaluarsa
            WHERE bm.tanggal_kadaluarsa IS NULL
              AND b.tanggal_kadaluarsa IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::table('barang_masuks', function (Blueprint $table) {
            $table->dropColumn('tanggal_kadaluarsa');
        });
    }
};
