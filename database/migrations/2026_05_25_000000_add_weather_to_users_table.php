<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add weather and location preferences to users table
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Location for weather data
            $table->string('location')->nullable()->default('Manila')->after('remember_token')->comment('City name for weather API');
            
            // Latitude/Longitude for precise weather data
            $table->decimal('latitude', 10, 8)->nullable()->after('location');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            
            // Weather preference settings
            $table->boolean('use_weather_for_recommendations')->default(true)->after('longitude')->comment('Toggle weather-based plant recommendations');
            $table->boolean('receive_weather_alerts')->default(false)->after('use_weather_for_recommendations')->comment('Receive alerts for extreme weather');
            
            // Timezone for accurate weather interpretation
            $table->string('timezone')->nullable()->default('Asia/Manila')->after('receive_weather_alerts');
            
            // Weather data last updated timestamp
            $table->timestamp('weather_last_checked')->nullable()->after('timezone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'location',
                'latitude',
                'longitude',
                'use_weather_for_recommendations',
                'receive_weather_alerts',
                'timezone',
                'weather_last_checked',
            ]);
        });
    }
};
