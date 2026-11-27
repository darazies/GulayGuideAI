<?php
/**
 * Image Mapping Script
 * Maps vegetable images to plants in the database
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../bootstrap/app.php';

use App\Models\Plant;
use Illuminate\Support\Facades\DB;

$imageFolder = 'c:\\Users\\sanda\\OneDrive\\Desktop\\gulayimage';
$publicFolder = 'c:\\xampp\\htdocs\\dashboard\\VeggieAI\\public\\images\\plants';

// Get all image files
$imageFiles = array_filter(scandir($imageFolder), function ($file) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    return $ext === 'jpg' || $ext === 'jpeg' || $ext === 'png' || $ext === 'webp';
});

sort($imageFiles);

echo "Found " . count($imageFiles) . " images\n\n";

// Get all plants
$plants = Plant::all();
$mappingResults = [];
$unmappedImages = [];
$mappedCount = 0;
$failedCount = 0;

foreach ($imageFiles as $imageFile) {
    $imageName = pathinfo($imageFile, PATHINFO_FILENAME);
    $imageExt = pathinfo($imageFile, PATHINFO_EXTENSION);
    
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
    
    // Strategy 3: Fuzzy match using first part before parenthesis
    if (!$plant) {
        $imageParts = explode(' ', preg_replace('/[^a-zA-Z\s]/', '', $imageName));
        $plant = $plants->first(function ($p) use ($imageParts) {
            $plantParts = explode(' ', preg_replace('/[^a-zA-Z\s]/', '', $p->plant_name));
            $matches = array_intersect($imageParts, $plantParts);
            return count($matches) >= 2;
        });
    }
    
    if ($plant) {
        $relativePath = "images/plants/{$imageFile}";
        $plant->update(['image_path' => $relativePath]);
        $mappingResults[] = [
            'plant' => $plant->plant_name,
            'image' => $imageFile,
            'path' => $relativePath,
            'status' => 'mapped'
        ];
        $mappedCount++;
        echo "✓ {$plant->plant_name} -> {$imageFile}\n";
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

// Save mapping to JSON for reference
file_put_contents(
    __DIR__ . '/../storage/mapping_results.json',
    json_encode($mappingResults, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
);

echo "\nMapping results saved to storage/mapping_results.json\n";
?>
