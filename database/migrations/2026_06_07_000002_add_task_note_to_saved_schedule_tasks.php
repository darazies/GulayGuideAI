<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_schedule_tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('saved_schedule_tasks', 'task_note')) {
                $table->text('task_note')->nullable()->after('task_image_data');
            }
        });
    }

    public function down(): void
    {
        Schema::table('saved_schedule_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('saved_schedule_tasks', 'task_note')) {
                $table->dropColumn('task_note');
            }
        });
    }
};
