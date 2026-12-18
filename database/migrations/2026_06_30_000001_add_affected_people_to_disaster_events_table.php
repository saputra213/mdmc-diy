<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('disaster_events')) {
            return;
        }

        Schema::table('disaster_events', function (Blueprint $table) {
            if (!Schema::hasColumn('disaster_events', 'affected_people')) {
                $table->unsignedInteger('affected_people')->nullable()->after('affected_houses');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('disaster_events')) {
            return;
        }

        Schema::table('disaster_events', function (Blueprint $table) {
            if (Schema::hasColumn('disaster_events', 'affected_people')) {
                $table->dropColumn('affected_people');
            }
        });
    }
};

