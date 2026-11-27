<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vegetable_plants', function (Blueprint $table) {
            $table->text('indoor_growth_tips')->nullable();
            $table->text('outdoor_growth_tips')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vegetable_plants', function (Blueprint $table) {
            $table->dropColumn(['indoor_growth_tips', 'outdoor_growth_tips']);
        });
    }
};
