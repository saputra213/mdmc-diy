<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kebutuhans')) {
            return;
        }

        if (!Schema::hasColumn('kebutuhans', 'lokasi_id')) {
            Schema::table('kebutuhans', function (Blueprint $table) {
                $table->foreignId('lokasi_id')
                    ->nullable()
                    ->after('disaster_event_id')
                    ->constrained('lokasis')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('kebutuhans', 'barang_id')) {
            Schema::table('kebutuhans', function (Blueprint $table) {
                $table->string('barang_id')->nullable()->after('lokasi_id');
                $table->foreign('barang_id')->references('id')->on('barangs')->nullOnDelete();
            });
        }

        if (Schema::hasTable('lokasis') && Schema::hasColumn('kebutuhans', 'lokasi_id') && Schema::hasColumn('kebutuhans', 'nama_lokasi')) {
            try {
                DB::statement("
                    UPDATE kebutuhans k
                    INNER JOIN lokasis l ON l.nama_lokasi = k.nama_lokasi
                    SET k.lokasi_id = l.id
                    WHERE k.lokasi_id IS NULL
                ");
            } catch (\Throwable $e) {
            }
        }

        if (
            Schema::hasTable('barangs')
            && Schema::hasColumn('kebutuhans', 'barang_id')
            && Schema::hasColumn('kebutuhans', 'nama_barang')
            && Schema::hasColumn('kebutuhans', 'disaster_event_id')
        ) {
            try {
                DB::statement("
                    UPDATE kebutuhans k
                    INNER JOIN barangs b ON b.nama_barang = k.nama_barang AND b.disaster_event_id = k.disaster_event_id
                    SET k.barang_id = b.id
                    WHERE k.barang_id IS NULL
                ");
            } catch (\Throwable $e) {
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('kebutuhans')) {
            return;
        }

        if (Schema::hasColumn('kebutuhans', 'barang_id')) {
            Schema::table('kebutuhans', function (Blueprint $table) {
                $table->dropForeign(['barang_id']);
                $table->dropColumn('barang_id');
            });
        }

        if (Schema::hasColumn('kebutuhans', 'lokasi_id')) {
            Schema::table('kebutuhans', function (Blueprint $table) {
                $table->dropConstrainedForeignId('lokasi_id');
            });
        }
    }
};

