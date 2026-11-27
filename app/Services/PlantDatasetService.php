<?php

namespace App\Services;

use App\Models\Plant;
use RuntimeException;

class PlantDatasetService
{
    public const COLUMNS = [
        'id',
        'category',
        'plant_name',
        'scientific_name',
        'spacing',
        'sowing_depth',
        'soil_type_ph',
        'season_ph',
        'watering_tasks',
        'fertilization_tasks',
        'pruning_tasks',
        'harvesting_guide',
        'pest_control',
        'planting_timeline_ph',
        'nutritional_content',
        'health_benefits',
        'indoor_growth_tips',
        'outdoor_growth_tips',
        'image_path',
    ];

    public function path(): string
    {
        return database_path('seeders/data/vegetable_plants.csv');
    }

    /**
     * Atomically replace the portable seed dataset with the current plant records.
     */
    public function export(): void
    {
        $path = $this->path();
        $temporaryPath = $path.'.tmp';
        $backupPath = $path.'.bak';
        $handle = fopen($temporaryPath, 'wb');

        if ($handle === false) {
            throw new RuntimeException("Unable to write the plant dataset at {$path}.");
        }

        try {
            fputcsv($handle, self::COLUMNS);

            Plant::query()
                ->orderBy('id')
                ->select(self::COLUMNS)
                ->chunkById(200, function ($plants) use ($handle): void {
                    foreach ($plants as $plant) {
                        fputcsv($handle, array_map(
                            fn (string $column) => $plant->getAttribute($column) ?? '',
                            self::COLUMNS
                        ));
                    }
                });
        } finally {
            fclose($handle);
        }

        @unlink($backupPath);

        if (file_exists($path) && ! rename($path, $backupPath)) {
            @unlink($temporaryPath);
            throw new RuntimeException("Unable to prepare the plant dataset at {$path} for replacement.");
        }

        if (! rename($temporaryPath, $path)) {
            if (file_exists($backupPath)) {
                @rename($backupPath, $path);
            }

            @unlink($temporaryPath);
            throw new RuntimeException("Unable to replace the plant dataset at {$path}.");
        }

        @unlink($backupPath);
    }
}
