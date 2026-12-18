<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kebutuhans') || Schema::hasColumn('kebutuhans', 'status_penyaluran')) {
            return;
        }

        Schema::table('kebutuhans', function (Blueprint $table) {
            $table->boolean('status_penyaluran')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('kebutuhans') || !Schema::hasColumn('kebutuhans', 'status_penyaluran')) {
            return;
        }

        Schema::table('kebutuhans', function (Blueprint $table) {
            $table->dropColumn('status_penyaluran');
        });
    }
};

