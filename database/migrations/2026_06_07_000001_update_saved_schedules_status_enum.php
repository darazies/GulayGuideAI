<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('saved_schedules') && DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `saved_schedules` MODIFY `status` ENUM('active','inactive','archived','completed') NOT NULL DEFAULT 'active' COMMENT 'active: user is working on schedule, inactive: seasonal rest, archived: no notifications, completed: all tasks completed'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('saved_schedules') && DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `saved_schedules` MODIFY `status` ENUM('active','completed') NOT NULL DEFAULT 'active' COMMENT 'active: user is working on schedule, completed: all tasks completed'");
        }
    }
};
