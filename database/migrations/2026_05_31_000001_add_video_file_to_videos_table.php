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
        Schema::table('videos', function (Blueprint $table) {
            $table->string('video_file_path')->nullable()->after('video_embed_url');
            $table->string('subtitle_file_path')->nullable()->after('bisindo_embed_url');
            $table->text('subtitle_text')->nullable()->after('subtitle_file_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn([
                'video_file_path',
                'subtitle_file_path',
                'subtitle_text',
            ]);
        });
    }
};
