<?php

namespace App\Console\Commands;

use App\Models\Plant;
use Illuminate\Console\Command;

class MapPlantImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:map-plant-images';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Map vegetable images from the gulayimage folder to plants in the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $imageFolder = 'C:\\Users\\sanda\\OneDrive\\Desktop\\gulayimage';
        
        // Get all image files
        $imageFiles = array_filter(scandir($imageFolder), function ($file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            return in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
        });
        
        sort($imageFiles);
        
        $this->info('Found ' . count($imageFiles) . ' images');
        $this->newLine();
        
        // Get all plants
        $plants = Plant::all();
        $mappedCount = 0;
        $failedCount = 0;
        $unmappedImages = [];
        
        foreach ($imageFiles as $imageFile) {
            $imageName = pathinfo($imageFile, PATHINFO_FILENAME);
            
            // Try to find a matching plant
            $plant = null;
            
            // Strategy 1: Exact match with plant_name
            $plant = $plants->firstWhere('plant_name', $imageName);
            
            // Strategy 2: Match by removing parentheses content
            if (!$plant) {
                $cleanImageName = preg_replace('/\(.*?\)/', '', $imageName);
                $cleanImageName = trim($cleanImageName);
                $plant = $plants->first(function ($p) use ($cleanImageName) {
                    $cleanPlantName = preg_replace('/\(.*?\)/', '', $p->plant_name);
                    $cleanPlantName = trim($cleanPlantName);
                    return strtolower($cleanImageName) === strtolower($cleanPlantName);
                });
            }
            
            // Strategy 3: Fuzzy match using significant words
            if (!$plant) {
                $imageWords = array_filter(str_word_count($imageName, 1));
                $plant = $plants->first(function ($p) use ($imageWords) {
                    $plantWords = array_filter(str_word_count($p->plant_name, 1));
                    $matches = array_filter($imageWords, function ($word) use ($plantWords) {
                        return in_array($word, $plantWords, true);
                    });
                    return count($matches) >= 1;
                });
            }
            
            if ($plant) {
                $relativePath = "images/plants/{$imageFile}";
                $plant->update(['image_path' => $relativePath]);
                $mappedCount++;
                $this->line("✓ <fg=green>{$plant->plant_name}</> → {$imageFile}");
            } else {
                $unmappedImages[] = $imageFile;
                $failedCount++;
                $this->line("✗ <fg=yellow>No match found for: {$imageFile}</>");
            }
        }
        
        $this->newLine();
        $this->line('=== SUMMARY ===');
        $this->line("Total images: " . count($imageFiles));
        $this->line("<fg=green>Mapped: $mappedCount</>");
        $this->line("<fg=yellow>Failed: $failedCount</>");
        
        if (count($unmappedImages) > 0) {
            $this->newLine();
            $this->line('Unmapped images:');
            foreach ($unmappedImages as $image) {
                $this->line("  - {$image}");
            }
        }
        
        $this->newLine();
        $this->info('Image mapping completed!');
    }
}
