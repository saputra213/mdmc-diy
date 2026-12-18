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
            // Make video_embed_url nullable
            $table->string('video_embed_url')->nullable()->change();
            
            // Add video_file_path if it doesn't exist
            if (!Schema::hasColumn('videos', 'video_file_path')) {
                $table->string('video_file_path')->nullable()->after('video_embed_url');
            }
            
            // Add subtitle_file_path if it doesn't exist
            if (!Schema::hasColumn('videos', 'subtitle_file_path')) {
                $table->string('subtitle_file_path')->nullable()->after('bisindo_embed_url');
            }
            
            // Add subtitle_text if it doesn't exist
            if (!Schema::hasColumn('videos', 'subtitle_text')) {
                $table->text('subtitle_text')->nullable()->after('subtitle_file_path');
            }
            
            // Add subtitle_format if it doesn't exist
            if (!Schema::hasColumn('videos', 'subtitle_format')) {
                $table->string('subtitle_format')->default('srt')->after('subtitle_file_path');
            }
            
            // Add file_name if it doesn't exist
            if (!Schema::hasColumn('videos', 'file_name')) {
                $table->string('file_name')->nullable()->after('id');
            }
            
            // Add status if it doesn't exist
            if (!Schema::hasColumn('videos', 'status')) {
                $table->string('status')->default('pending')->after('subtitle_text');
            }
            
            // Add error_message if it doesn't exist
            if (!Schema::hasColumn('videos', 'error_message')) {
                $table->text('error_message')->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->string('video_embed_url')->nullable(false)->change();
            
            // Drop columns if they exist
            if (Schema::hasColumn('videos', 'video_file_path')) {
                $table->dropColumn('video_file_path');
            }
            if (Schema::hasColumn('videos', 'subtitle_file_path')) {
                $table->dropColumn('subtitle_file_path');
            }
            if (Schema::hasColumn('videos', 'subtitle_text')) {
                $table->dropColumn('subtitle_text');
            }
            if (Schema::hasColumn('videos', 'subtitle_format')) {
                $table->dropColumn('subtitle_format');
            }
            if (Schema::hasColumn('videos', 'file_name')) {
                $table->dropColumn('file_name');
            }
            if (Schema::hasColumn('videos', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('videos', 'error_message')) {
                $table->dropColumn('error_message');
            }
        });
    }
};
