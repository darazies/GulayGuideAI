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
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('exp_years')->nullable(); // new, 1yr, 3yr, 5yr
            $table->string('goal_main')->nullable(); // food, hobby, sell, learn
            $table->string('setup')->nullable(); // indoor, outdoor, balcony, mixed
            $table->string('sunlight')->nullable(); // full, partial, shade
            $table->string('watering')->nullable(); // twice, daily, alt, irregular
            $table->json('plants')->nullable(); // array of selected plants
            $table->integer('plant_count')->nullable(); // 1-5 scale
            $table->json('growing_methods')->nullable(); // array of selected methods
            $table->json('challenges')->nullable(); // array of selected challenges
            $table->integer('confidence')->nullable(); // 1-10 scale
            $table->text('goals_text')->nullable(); // textarea for goals/hopes
            $table->string('advice_style')->nullable(); // simple, detailed, visual, schedule
            $table->string('advice_freq')->nullable(); // daily, weekly, seasonal
            $table->json('priority_topics')->nullable(); // array of selected topics
            $table->text('additional_comments')->nullable(); // textarea for additional info
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surveys');
    }
};
