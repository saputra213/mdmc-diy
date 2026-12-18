<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->string('file_name')->nullable()->after('id');
            $table->string('status')->default('pending')->after('subtitle_text');
            $table->text('error_message')->nullable()->after('status');
            $table->string('subtitle_format')->default('srt')->after('subtitle_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['file_name', 'status', 'error_message', 'subtitle_format']);
        });
    }
};