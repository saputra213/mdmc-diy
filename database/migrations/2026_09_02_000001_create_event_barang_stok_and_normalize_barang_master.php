<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_barang_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disaster_event_id')->constrained('disaster_events')->cascadeOnDelete();
            $table->string('barang_id');
            $table->foreign('barang_id')->references('id')->on('barangs')->cascadeOnDelete();
            $table->integer('stok_awal')->default(0);
            $table->integer('total_masuk')->default(0);
            $table->integer('total_keluar')->default(0);
            $table->integer('total_rusak')->default(0);
            $table->integer('sisa_stok')->default(0);
            $table->string('status_stok', 20)->default('Habis');
            $table->unique(['disaster_event_id', 'barang_id']);
            $table->timestamps();
        });

        if (Schema::hasTable('barangs')) {
            if (Schema::hasColumn('barangs', 'stok')) {
                Schema::table('barangs', function (Blueprint $table) {
                    $table->dropColumn('stok');
                });
            }
            if (Schema::hasColumn('barangs', 'disaster_event_id')) {
                Schema::table('barangs', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('disaster_event_id');
                });
            }
        }

        if (Schema::hasTable('barangs') && Schema::hasTable('disaster_events')) {
            try {
                $eventIds = DB::table('disaster_events')->pluck('id');
                $barangIds = DB::table('barangs')->pluck('id');
                $now = now();
                $rows = [];
                foreach ($eventIds as $eid) {
                    foreach ($barangIds as $bid) {
                        $rows[] = [
                            'disaster_event_id' => $eid,
                            'barang_id' => $bid,
                            'stok_awal' => 0,
                            'total_masuk' => 0,
                            'total_keluar' => 0,
                            'total_rusak' => 0,
                            'sisa_stok' => 0,
                            'status_stok' => 'Habis',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
                if (count($rows)) {
                    foreach (array_chunk($rows, 100) as $chunk) {
                        DB::table('event_barang_stok')->insertOrIgnore($chunk);
                    }
                }
            } catch (\Throwable $e) {
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('event_barang_stok')) {
            Schema::dropIfExists('event_barang_stok');
        }
        if (Schema::hasTable('barangs') && !Schema::hasColumn('barangs', 'stok')) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->integer('stok')->default(0)->after('nama_barang');
            });
        }
        if (Schema::hasTable('barangs') && !Schema::hasColumn('barangs', 'disaster_event_id')) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->foreignId('disaster_event_id')->nullable()->after('id')->constrained('disaster_events')->cascadeOnDelete();
            });
        }
    }
};
