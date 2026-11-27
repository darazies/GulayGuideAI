<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlantSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = database_path('seeders/data/vegetable_plants.csv');

        if (! file_exists($csvPath)) {
            $this->command->error("CSV file not found at: {$csvPath}");
            return;
        }

        // Disable foreign key checks to allow truncating
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('vegetable_plants')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $handle = fopen($csvPath, 'r');
        $headers = fgetcsv($handle);
        $now = now();
        $batch = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row))) continue;

            $values = array_combine($headers, array_pad($row, count($headers), ''));

            $batch[] = [
                'id'                   => (int) $values['id'],
                'category'             => $values['category'],
                'plant_name'           => $values['plant_name'],
                'scientific_name'      => $values['scientific_name'] ?: null,
                'spacing'              => $values['spacing'] ?: null,
                'sowing_depth'         => $values['sowing_depth'] ?: null,
                'soil_type_ph'         => $values['soil_type_ph'] ?: null,
                'season_ph'            => $values['season_ph'] ?: null,
                'watering_tasks'       => $values['watering_tasks'] ?: null,
                'fertilization_tasks'  => $values['fertilization_tasks'] ?: null,
                'pruning_tasks'        => $values['pruning_tasks'] ?: null,
                'harvesting_guide'     => $values['harvesting_guide'] ?: null,
                'pest_control'         => $values['pest_control'] ?: null,
                'planting_timeline_ph' => $values['planting_timeline_ph'] ?: null,
                'nutritional_content'  => $values['nutritional_content'] ?: null,
                'health_benefits'      => $values['health_benefits'] ?: null,
                'indoor_growth_tips'   => $values['indoor_growth_tips'] ?: null,
                'outdoor_growth_tips'  => $values['outdoor_growth_tips'] ?: null,
                'image_path'           => ($values['image_path'] ?? '') ?: null,
                'created_at'           => $now,
                'updated_at'           => $now,
            ];

            // Insert in batches of 50
            if (count($batch) === 50) {
                DB::table('vegetable_plants')->insert($batch);
                $batch = [];
            }
        }

        // Insert any remaining rows
        if (! empty($batch)) {
            DB::table('vegetable_plants')->insert($batch);
        }

        fclose($handle);

        $this->command->info('Vegetable plants seeded successfully.');
    }
}
