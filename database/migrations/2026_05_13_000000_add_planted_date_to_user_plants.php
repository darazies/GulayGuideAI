<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_plants', function (Blueprint $table) {
            $table->date('planted_date')->nullable()->after('plant_id')
                ->comment('The date when the plant was planted or planning to plant');
            $table->date('expected_harvest_date')->nullable()->after('planted_date')
                ->comment('Calculated expected harvest date based on plant maturity timeline');
        });
    }

    public function down(): void
    {
        Schema::table('user_plants', function (Blueprint $table) {
            $table->dropColumn(['planted_date', 'expected_harvest_date']);
        });
    }
};
