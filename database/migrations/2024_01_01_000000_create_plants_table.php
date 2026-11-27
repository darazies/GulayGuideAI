<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vegetable_plants', function (Blueprint $table) {
            $table->id();

            // Classification
            $table->string('category');          // e.g. "Leafy Vegetables"
            $table->string('plant_name');
            $table->string('scientific_name')->nullable();

            // Planting info
            $table->string('spacing')->nullable();
            $table->string('sowing_depth')->nullable();
            $table->string('soil_type_ph')->nullable();
            $table->string('season_ph')->nullable();

            // Care instructions (stored as plain text / bullet points)
            $table->text('watering_tasks')->nullable();
            $table->text('fertilization_tasks')->nullable();
            $table->text('pruning_tasks')->nullable();
            $table->text('harvesting_guide')->nullable();
            $table->text('pest_control')->nullable();
            $table->text('planting_timeline_ph')->nullable();

            // Nutrition & health
            $table->text('nutritional_content')->nullable();
            $table->text('health_benefits')->nullable();

            $table->timestamps();

            // Useful indexes
            $table->index('category');
            $table->index('plant_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vegetable_plants');
    }
};
