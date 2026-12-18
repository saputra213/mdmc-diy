<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bantuan_requests')) {
            return;
        }

        Schema::table('bantuan_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('bantuan_requests', 'jumlah_korban')) {
                $table->unsignedInteger('jumlah_korban')->default(0)->after('no_hp');
            }
            if (!Schema::hasColumn('bantuan_requests', 'jumlah_barang')) {
                $table->unsignedInteger('jumlah_barang')->default(1)->after('jenis_bantuan');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('bantuan_requests')) {
            return;
        }

        Schema::table('bantuan_requests', function (Blueprint $table) {
            if (Schema::hasColumn('bantuan_requests', 'jumlah_barang')) {
                $table->dropColumn('jumlah_barang');
            }
            if (Schema::hasColumn('bantuan_requests', 'jumlah_korban')) {
                $table->dropColumn('jumlah_korban');
            }
        });
    }
};

