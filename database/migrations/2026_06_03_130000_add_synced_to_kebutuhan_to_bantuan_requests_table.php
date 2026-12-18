<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bantuan_requests') || Schema::hasColumn('bantuan_requests', 'synced_to_kebutuhan')) {
            return;
        }

        Schema::table('bantuan_requests', function (Blueprint $table) {
            $table->boolean('synced_to_kebutuhan')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('bantuan_requests') || !Schema::hasColumn('bantuan_requests', 'synced_to_kebutuhan')) {
            return;
        }

        Schema::table('bantuan_requests', function (Blueprint $table) {
            $table->dropColumn('synced_to_kebutuhan');
        });
    }
};

