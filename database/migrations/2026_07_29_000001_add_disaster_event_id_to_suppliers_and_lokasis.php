<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $eventId = DB::table('disaster_events')
            ->where('status', 'active')
            ->orderByDesc('updated_at')
            ->value('id');

        if (!$eventId) {
            $eventId = DB::table('disaster_events')
                ->orderByDesc('id')
                ->value('id');
        }

        if (!$eventId) {
            $eventId = DB::table('disaster_events')->insertGetId([
                'name' => 'Event Default',
                'location' => null,
                'status' => 'archived',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('suppliers', function (Blueprint $table) use ($eventId) {
            $table->foreignId('disaster_event_id')
                ->after('id')
                ->default((int) $eventId)
                ->constrained('disaster_events')
                ->restrictOnDelete();
        });

        Schema::table('lokasis', function (Blueprint $table) use ($eventId) {
            $table->foreignId('disaster_event_id')
                ->after('id')
                ->default((int) $eventId)
                ->constrained('disaster_events')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disaster_event_id');
        });

        Schema::table('lokasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disaster_event_id');
        });
    }
};

