<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plant_id')->constrained('vegetable_plants')->cascadeOnDelete();
            $table->string('plant_name');
            $table->date('planted_date')->nullable();
            $table->date('expected_harvest_date')->nullable();
            $table->longText('schedule_data')->comment('JSON array of dates and their tasks');
            $table->longText('ai_insights')->nullable()->comment('AI insights from schedule generation');
            $table->enum('status', ['active', 'completed'])->default('active')->comment('active: user is working on schedule, completed: all tasks completed');
            $table->timestamp('completed_at')->nullable()->comment('When all tasks were marked as completed');
            $table->timestamps();

            $table->unique(['user_id', 'plant_id'], 'ss_user_plant_unique');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_schedules');
    }
};
