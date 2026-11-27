<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_schedule_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saved_schedule_id')
                ->constrained('saved_schedules')
                ->cascadeOnDelete();
            $table->date('task_date');
            $table->string('task_name');
            $table->string('task_type')->comment('watering, fertilization, pruning, harvesting, etc');
            $table->text('task_description')->nullable();
            $table->string('task_icon')->default('🌱');
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['saved_schedule_id', 'task_date', 'task_name'], 'sst_unique_task');
            $table->index(['saved_schedule_id', 'is_completed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_schedule_tasks');
    }
};
