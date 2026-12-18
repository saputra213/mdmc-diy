<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::statement("UPDATE `users` SET `role` = 'admin' WHERE `role` IS NULL OR `role` <> 'admin'");
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin') NOT NULL DEFAULT 'admin'");
    }

    public function down(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin','gudang') NOT NULL DEFAULT 'gudang'");
    }
};

