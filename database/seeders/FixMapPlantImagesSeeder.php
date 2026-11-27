<?php

namespace Database\Seeders;

use App\Models\Plant;
use Illuminate\Database\Seeder;

class FixMapPlantImagesSeeder extends Seeder
{
    /**
     * Run the database seeds - Fix missing and duplicate image mappings.
     */
    public function run(): void
    {
        $imageFolder = 'C:\\Users\\sanda\\OneDrive\\Desktop\\gulayimage';
        
        // Get all image files
        $imageFiles = array_filter(scandir($imageFolder), function ($file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            return in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
        });
        
        sort($imageFiles);
        
        // Get all plants
        $plants = Plant::all();
        $mappedPlants = collect();
        $imageMapping = [];
        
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
            
            // Strategy 3: Fuzzy match using significant words (BUT ONLY IF NOT ALREADY MAPPED)
            if (!$plant) {
                $imageWords = array_filter(str_word_count($imageName, 1));
                $plant = $plants->first(function ($p) use ($imageWords, $mappedPlants) {
                    // Skip if already mapped
                    if ($mappedPlants->contains($p->id)) {
                        return false;
                    }
                    
                    $plantWords = array_filter(str_word_count($p->plant_name, 1));
                    $matches = array_filter($imageWords, function ($word) use ($plantWords) {
                        return in_array($word, $plantWords, true);
                    });
                    return count($matches) >= 1;
                });
            }
            
            if ($plant) {
                // Only map if not already mapped to prevent duplicates
                if (!$mappedPlants->contains($plant->id)) {
                    $relativePath = "images/plants/{$imageFile}";
                    $imageMapping[$plant->id] = $relativePath;
                    $mappedPlants->push($plant->id);
                    echo "✓ {$plant->plant_name} → {$imageFile}\n";
                } else {
                    echo "⊘ Already mapped: {$imageName}\n";
                }
            } else {
                echo "✗ No match found for: {$imageFile}\n";
            }
        }
        
        // Now update all plants with their image paths
        foreach ($imageMapping as $plantId => $imagePath) {
            Plant::find($plantId)->update(['image_path' => $imagePath]);
        }
        
        echo "\n=== SUMMARY ===\n";
        echo "Total images: " . count($imageFiles) . "\n";
        echo "Mapped: " . count($imageMapping) . "\n";
        echo "Failed: " . (count($imageFiles) - count($imageMapping)) . "\n";
        
        // Show which plants still have no images
        $plantsWithoutImages = Plant::whereNull('image_path')->pluck('plant_name');
        if ($plantsWithoutImages->count() > 0) {
            echo "\nPlants still without images:\n";
            foreach ($plantsWithoutImages as $name) {
                echo "  - {$name}\n";
            }
        }
        
        echo "\nImage mapping fix completed!\n";
    }
}
