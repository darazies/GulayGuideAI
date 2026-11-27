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
        Schema::table('surveys', function (Blueprint $table) {
            $table->dropColumn([
                'plant_count',
                'growing_methods',
                'confidence',
                'goals_text',
                'advice_style',
                'advice_freq',
                'priority_topics',
                'additional_comments',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->integer('plant_count')->nullable();
            $table->json('growing_methods')->nullable();
            $table->integer('confidence')->nullable();
            $table->text('goals_text')->nullable();
            $table->string('advice_style')->nullable();
            $table->string('advice_freq')->nullable();
            $table->json('priority_topics')->nullable();
            $table->text('additional_comments')->nullable();
        });
    }
};
