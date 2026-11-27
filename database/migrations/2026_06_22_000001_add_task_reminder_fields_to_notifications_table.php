<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('saved_schedule_tasks')->cascadeOnDelete();
            $table->string('notification_type')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->date('scheduled_date')->nullable();

            $table->unique(['user_id', 'task_id', 'notification_type'], 'notifications_user_task_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['task_id']);
            $table->dropUnique('notifications_user_task_type_unique');
            $table->dropColumn([
                'user_id',
                'task_id',
                'notification_type',
                'title',
                'message',
                'scheduled_date',
            ]);
        });
    }
};
