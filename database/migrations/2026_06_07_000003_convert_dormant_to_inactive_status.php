<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('saved_schedules')) {
            if (DB::getDriverName() !== 'sqlite') {
                // First expand the enum to accept 'inactive' to avoid data truncation warnings,
                // then update legacy 'dormant' rows to 'inactive'.
                DB::statement("ALTER TABLE `saved_schedules` MODIFY `status` ENUM('active','inactive','dormant','archived','completed') NOT NULL DEFAULT 'active' COMMENT 'active: user is working on schedule, inactive: seasonal rest, dormant: legacy, archived: no notifications, completed: all tasks completed'");
            }
            DB::statement("UPDATE `saved_schedules` SET `status` = 'inactive' WHERE `status` = 'dormant'");
            if (DB::getDriverName() !== 'sqlite') {
                // Finally, clean up enum to remove 'dormant' now that rows have been migrated
                DB::statement("ALTER TABLE `saved_schedules` MODIFY `status` ENUM('active','inactive','archived','completed') NOT NULL DEFAULT 'active' COMMENT 'active: user is working on schedule, inactive: seasonal rest, archived: no notifications, completed: all tasks completed'");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('saved_schedules')) {
            if (DB::getDriverName() !== 'sqlite') {
                // Revert: add dormant back, convert inactive -> dormant, then remove inactive
                DB::statement("ALTER TABLE `saved_schedules` MODIFY `status` ENUM('active','inactive','dormant','archived','completed') NOT NULL DEFAULT 'active' COMMENT 'active: user is working on schedule, inactive: seasonal rest, dormant: legacy, archived: no notifications, completed: all tasks completed'");
            }
            DB::statement("UPDATE `saved_schedules` SET `status` = 'dormant' WHERE `status` = 'inactive'");
            if (DB::getDriverName() !== 'sqlite') {
                DB::statement("ALTER TABLE `saved_schedules` MODIFY `status` ENUM('active','dormant','archived','completed') NOT NULL DEFAULT 'active' COMMENT 'active: user is working on schedule, dormant: seasonal rest, archived: no notifications, completed: all tasks completed'");
            }
        }
    }
};
