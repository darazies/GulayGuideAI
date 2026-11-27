<?php

namespace Database\Seeders;

use App\Models\Plant;
use Illuminate\Database\Seeder;

class MapPlantImagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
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
                $plant->image_path = $relativePath;
                $plant->save();
                $mappedCount++;
                echo "✓ {$plant->plant_name} → {$imageFile}\n";
            } else {
                $unmappedImages[] = $imageFile;
                $failedCount++;
                echo "✗ No match found for: {$imageFile}\n";
            }
        }
        
        echo "\n=== SUMMARY ===\n";
        echo "Total images: " . count($imageFiles) . "\n";
        echo "Mapped: $mappedCount\n";
        echo "Failed: $failedCount\n";
        
        if (count($unmappedImages) > 0) {
            echo "\nUnmapped images:\n";
            foreach ($unmappedImages as $image) {
                echo "  - {$image}\n";
            }
        }
        
        echo "\nImage mapping seeder completed!\n";
    }
}
