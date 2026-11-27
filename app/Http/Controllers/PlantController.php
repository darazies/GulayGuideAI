<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\SavedSchedule;
use App\Services\WeatherService;
use App\Services\WeatherRecommendationService;
use Illuminate\Http\Request;

class PlantController extends Controller
{
    public function index()
    {
        $split = fn($value) => array_values(array_filter(array_map('trim', explode('|', $value ?? ''))));

        $plants = Plant::orderBy('plant_name')->get()->map(function ($plant) use ($split) {
            $cat = $plant->category ?? '';
            if (str_contains($cat, 'Leafy')) {
                $cat = 'Leafy';
            } elseif (str_contains($cat, 'Root')) {
                $cat = 'Root';
            } elseif (str_contains($cat, 'Legume')) {
                $cat = 'Legume';
            } elseif (str_contains($cat, 'Fruit')) {
                $cat = 'Fruit';
            } elseif (str_contains($cat, 'Tuber')) {
                $cat = 'Tuber';
            } elseif (str_contains($cat, 'Cabbage')) {
                $cat = 'Cabbage';
            } elseif (str_contains($cat, 'Herb')) {
                $cat = 'Herb';
            }

            return [
                'id' => $plant->id,
                'local' => $plant->plant_name,
                'english' => $plant->plant_name,
                'scientific' => $plant->scientific_name,
                'cat' => $cat,
                'season' => $plant->season_ph,
                'soil' => $plant->soil_type_ph,
                'spacing' => $plant->spacing,
                'depth' => $plant->sowing_depth,
                'watering' => $split($plant->watering_tasks),
                'fertilization' => $split($plant->fertilization_tasks),
                'pruning' => $split($plant->pruning_tasks),
                'harvesting' => $split($plant->harvesting_guide),
                'pest' => $split($plant->pest_control),
                'timeline' => $split($plant->planting_timeline_ph),
                'nutrients' => $split($plant->nutritional_content),
                'benefits' => $split($plant->health_benefits),
                'environment' => $plant->environment_class,
                'environment_note' => $plant->environment_note,
                'indoor_tips' => $plant->indoor_growth_tips,
                'outdoor_tips' => $plant->outdoor_growth_tips,
                'image' => $plant->image_path ? asset($plant->image_path) : null,
            ];
        });

        $myPlantIds = auth()->user()->myPlants()->pluck('vegetable_plants.id')->toArray();

        return view('plant_information', [
            'plants' => $plants,
            'myPlantIds' => $myPlantIds,
        ]);
    }

    public function myPlants(Request $request)
    {
        $user = auth()->user();
        $query = $user->myPlants();

        // ─── FILTERING ───────────────────────────────────────────
        // Filter by category
        if ($request->filled('category')) {
            $query->where('vegetable_plants.category', $request->get('category'));
        }

        // ─── SORTING ─────────────────────────────────────────────
        $sortBy = $request->get('sort_by', 'name_asc');
        switch ($sortBy) {
            case 'name_desc':
                $query->orderByDesc('vegetable_plants.plant_name');
                break;
            case 'date_added_newest':
                $query->orderByDesc('user_plants.planted_date');
                break;
            case 'date_added_oldest':
                $query->orderBy('user_plants.planted_date');
                break;
            case 'harvest_date_soonest':
                $query->orderBy('user_plants.expected_harvest_date');
                break;
            case 'harvest_date_latest':
                $query->orderByDesc('user_plants.expected_harvest_date');
                break;
            default: // name_asc
                $query->orderBy('vegetable_plants.plant_name');
                break;
        }

        $plants = $query->get()->map(function ($plant) {
            // Ensure pivot dates are Carbon instances
            if ($plant->pivot->planted_date && is_string($plant->pivot->planted_date)) {
                $plant->pivot->planted_date = \Carbon\Carbon::parse($plant->pivot->planted_date);
            }
            if ($plant->pivot->expected_harvest_date && is_string($plant->pivot->expected_harvest_date)) {
                $plant->pivot->expected_harvest_date = \Carbon\Carbon::parse($plant->pivot->expected_harvest_date);
            }
            return $plant;
        });

        // Get active schedules for each plant
        $activeSchedules = $user->activeSavedSchedules()
            ->pluck('plant_id')
            ->toArray();

        // Get unique categories for filter dropdowns
        $allCategories = Plant::distinct()->pluck('category')->filter()->sort();

        $currentFilters = [
            'category' => $request->get('category'),
            'sort_by' => $sortBy,
        ];

        return view('my_plants', compact('plants', 'activeSchedules', 'allCategories', 'currentFilters'));
    }

    public function advice(Request $request)
    {
        $user = auth()->user();
        $survey = $user->survey;
        $plants = $user->myPlants()->orderBy('plant_name')->get();

        $experienceMap = [
            'new' => 'You are just starting out. Focus on steady routines, simple tasks, and learning your plants’ signals.',
            '1yr' => 'With some experience, you can build consistency and refine your watering and feeding habits.',
            '3yr' => 'Your gardening foundation is strong — now focus on timing, soil health, and disease prevention.',
            '5yr' => 'You are an experienced grower. Use this time to optimize productivity and sustainability.',
        ];

        $goalMap = [
            'food' => 'Grow nutrient-rich vegetables for your kitchen. Keep harvest timing and fertility top of mind.',
            'hobby' => 'Enjoy gardening as a relaxing, rewarding hobby with low-stress routines and fun experiments.',
            'sell' => 'Prioritize uniform growth, pest control, and reliable harvest windows for best results.',
            'learn' => 'Use each plant as a learning opportunity: observe, test small changes, and keep notes.',
        ];

        $setupMap = [
            'indoor' => 'Your setup is indoor-focused, so prioritize container-friendly plants and stable humidity.',
            'outdoor' => 'Outdoor plants need good airflow, drainage, and protection during extremes.',
            'balcony' => 'Balcony gardening works best with compact, sun-tolerant plants and regular pot checks.',
            'mixed' => 'Mixed setups give you flexibility — match plant needs to their best microclimate when you can.',
        ];

        $sunlightMap = [
            'full' => 'Your area gets strong sun, so choose plants that tolerate direct light and keep soil moist.',
            'partial' => 'Partial sunlight is balanced and great for many vegetables; avoid overwatering in shaded spots.',
            'shade' => 'Shade-friendly plants need gentle watering and richer soil to compensate for lower light.',
        ];

        $wateringMap = [
            'daily' => 'Daily watering works for thirsty plants; check soil moisture so you do not overwater.',
            'twice' => 'Watering twice a week is a good rhythm for most vegetables in warm weather.',
            'alt' => 'Alternate-day watering gives roots time to breathe, especially in well-draining soil.',
            'irregular' => 'Aim to build a more consistent schedule to reduce stress on your plants.',
        ];

        $challengeNotes = [];
        if ($survey && is_array($survey->challenges)) {
            foreach ($survey->challenges as $challenge) {
                $lower = strtolower($challenge);
                if (str_contains($lower, 'pest')) {
                    $challengeNotes[] = 'Watch closely for pests and use natural barriers or sprays when needed.';
                } elseif (str_contains($lower, 'water')) {
                    $challengeNotes[] = 'Keep soil moisture steady with mulch and regular checks to avoid dry spells.';
                } elseif (str_contains($lower, 'sun')) {
                    $challengeNotes[] = 'Match each plant to the sun exposure you have and adjust placement as needed.';
                } elseif (str_contains($lower, 'space')) {
                    $challengeNotes[] = 'Choose compact or vertical plants, and leave room for air circulation.';
                } else {
                    $challengeNotes[] = 'Pay special attention to ' . $challenge . ' and adjust your care routine accordingly.';
                }
            }
        }

        $surveySummary = $survey ? [
            'experience' => $experienceMap[$survey->exp_years] ?? 'You have a unique experience level — focus on steady improvement.',
            'goal' => $goalMap[$survey->goal_main] ?? 'Keep your main goal in mind while choosing plant care tasks.',
            'setup' => $setupMap[$survey->setup] ?? 'Use the best spot available and adjust to your conditions.',
            'sunlight' => $sunlightMap[$survey->sunlight] ?? 'Track light levels and choose plants to match them.',
            'watering' => $wateringMap[$survey->watering] ?? 'Consistency is key when watering your plants.',
            'challenges' => $challengeNotes,
        ] : null;

        $plantAdvice = $plants->map(function ($plant) use ($surveySummary, $survey, $goalMap) {
            $category = str_replace('Fruity Vegetables', 'Fruit Vegetables', $plant->category);
            $focus = 'Follow the plant’s basic care tasks and use its natural strengths.';

            if ($survey) {
                $focus = 'Combine your survey insights with this plant’s specific needs for the best results.';
                if (str_contains(strtolower($category), 'leafy')) {
                    $focus = 'Leafy greens thrive with steady moisture, nutrient-rich soil, and partial to full sunlight.';
                } elseif (str_contains(strtolower($category), 'root')) {
                    $focus = 'Root crops need loose, well-drained soil and even watering to develop strong roots.';
                } elseif (str_contains(strtolower($category), 'legume')) {
                    $focus = 'Legumes like steady moisture and good airflow; they also benefit from soil enrichment.';
                } elseif (str_contains(strtolower($category), 'herb')) {
                    $focus = 'Herbs are forgiving but prefer regular pruning, good drainage, and bright light.';
                }
            }

            return [
                'id' => $plant->id,
                'name' => $plant->plant_name,
                'category' => $category,
                'season' => $plant->season_ph,
                'soil' => $plant->soil_type_ph,
                'waterTasks' => $plant->watering_tasks_array,
                'fertilizationTasks' => $plant->fertilization_tasks_array,
                'pestTasks' => $plant->pest_control_array,
                'harvestingTasks' => $plant->harvesting_guide_array,
                'timeline' => $plant->planting_timeline_ph_array,
                'focus' => $focus,
                'goalPhrase' => $survey ? ($goalMap[$survey->goal_main] ?? null) : null,
            ];
        });

        // ═══════════════════════════════════════════════════════════
        // FETCH WEATHER DATA AND GENERATE RECOMMENDATIONS
        // ═══════════════════════════════════════════════════════════
        
        $weatherData = null;
        $weatherRecommendations = [];
        $plantsToPlantNow = [];
        $weatherGardeningTips = [];
        $existingPlantCareTips = [];
        
        try {
            // Get user location from profile (city selection)
            $userLocation = $user->city ?? 'Manila';
            $weatherService = new WeatherService();

            if ($request->boolean('force_refresh', false)) {
                WeatherService::clearWeatherCache($userLocation);
            }

            $weatherData = $weatherService->getCurrentWeatherByCity($userLocation);
        } catch (\Exception $e) {
            // Silently fail - weather is optional for plant advice
            \Log::warning('Weather fetch failed in plant advice: ' . $e->getMessage());
            $weatherData = [
                'success' => false,
                'city' => $user->city ?? 'Manila',
                'condition' => 'Unknown',
                'temperature' => 25,
                'humidity' => 70,
                'rain' => 0,
                'description' => 'Fallback weather data',
            ];
        }

        try {
            // Generate weather recommendations and care tips when weather is available
            $recommendationService = new WeatherRecommendationService($weatherData, $user);
            $allRecommendations = $recommendationService->getRecommendations();

            // If the user selected preferred categories in the survey, boost those
            // categories so they appear earlier in the recommendations list.
            $preferredCats = [];
            if ($survey && is_array($survey->plants) && count($survey->plants) > 0) {
                $preferredCats = array_map(fn($p) => strtolower(trim($p)), $survey->plants);
                usort($allRecommendations, function ($a, $b) use ($preferredCats) {
                    $aName = strtolower($a['plant']->plant_name ?? '');
                    $bName = strtolower($b['plant']->plant_name ?? '');
                    $aCat = strtolower($a['plant']->category ?? '');
                    $bCat = strtolower($b['plant']->category ?? '');

                    $aPref = false; $bPref = false;
                    foreach ($preferredCats as $pc) {
                        if ($pc === '') continue;
                        if (str_contains($aName, $pc) || str_contains($aCat, $pc)) { $aPref = true; }
                        if (str_contains($bName, $pc) || str_contains($bCat, $pc)) { $bPref = true; }
                    }

                    if ($aPref && ! $bPref) return -1;
                    if ($bPref && ! $aPref) return 1;

                    // Otherwise fall back to score ordering
                    return $b['score'] <=> $a['score'];
                });
            }

            // Diversify recommendations by category: pick top from each category first,
            // then fill remaining slots from overall top-scored plants. This prevents
            // the top-N list from being dominated by a single category (e.g., Herbs).
            $limit = 5;
            $byCategory = [];
            foreach ($allRecommendations as $rec) {
                $cat = strtolower(trim($rec['plant']->category ?? 'other')) ?: 'other';
                if (!isset($byCategory[$cat])) {
                    $byCategory[$cat] = $rec;
                }
            }

            $diverse = [];
            // Add one top plant per category until we reach the limit
            foreach ($byCategory as $rec) {
                if (count($diverse) >= $limit) break;
                $diverse[] = $rec;
            }

            // If still short, fill with highest-scored remaining plants
            if (count($diverse) < $limit) {
                foreach ($allRecommendations as $rec) {
                    if (count($diverse) >= $limit) break;
                    // avoid duplicates
                    $already = array_filter($diverse, fn($d) => $d['plant']->id === $rec['plant']->id);
                    if (empty($already)) {
                        $diverse[] = $rec;
                    }
                }
            }

            $weatherRecommendations = array_map(function ($rec) {
                return [
                    'plant_id' => $rec['plant']->id,
                    'plant_name' => $rec['plant']->plant_name,
                    'category' => $rec['plant']->category,
                    'score' => round($rec['score'], 1),
                    'reasons' => $rec['reasons'],
                    'warnings' => $rec['warnings'],
                ];
            }, $diverse);
            $plantsToPlantNow = $recommendationService->getPlantsToPlantNow(8);
            $weatherGardeningTips = $recommendationService->generateWeatherGardeningTips();
            if (!$plants->isEmpty()) {
                $existingPlantCareTips = $recommendationService->generateCareTipsForExistingPlants($plants->all());
            }
        } catch (\Exception $e) {
            \Log::warning('Weather recommendation generation failed: ' . $e->getMessage());
        }

        // Smart market recommendation removed

        return view('planting-recommendation', compact(
            'survey',
            'plants',
            'surveySummary',
            'plantAdvice',
            'weatherData',
            'weatherRecommendations',
            'plantsToPlantNow',
            'weatherGardeningTips',
            'existingPlantCareTips'
        ));
    }

    public function addToMyPlants(Request $request, Plant $plant)
    {
        $validated = $request->validate([
            'planted_date' => 'nullable|date_format:Y-m-d',
        ]);

        $user = $request->user();
        $plantedDate = $validated['planted_date'] ?? null;
        
        // Calculate expected harvest date from plant timeline if planted date is set
        $expectedHarvestDate = null;
        if ($plantedDate) {
            $expectedHarvestDate = $this->calculateExpectedHarvestDate($plant, $plantedDate);
        }
        
        // Sync the plant with the planted_date and calculated expected_harvest_date
        $user->myPlants()->syncWithoutDetaching([
            $plant->id => [
                'planted_date' => $plantedDate,
                'expected_harvest_date' => $expectedHarvestDate,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Plant added with schedule!']);
        }

        return redirect()->route('my-plants')->with('success', 'Plant added with schedule!');
    }
    
    /**
     * Calculate expected harvest date from plant timeline
     */
    private function calculateExpectedHarvestDate(Plant $plant, string $plantedDate): ?string
    {
        try {
            $timelineDays = $this->extractTimelineDays($plant->planting_timeline_ph, $plant->harvesting_guide);
            if ($timelineDays) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $plantedDate)
                    ->addDays($timelineDays)
                    ->format('Y-m-d');
            }
        } catch (\Exception $e) {
            // Return null if extraction fails
        }
        return null;
    }
    
    /**
     * Extract timeline days from plant data
     */
    private function extractTimelineDays(?string $timeline, ?string $harvestingGuide): ?int
    {
        $maxCap = 180;
        $timelineText = '';
        
        if (!empty($timeline)) {
            $timelineText = is_array($timeline) ? implode(' | ', $timeline) : (string)$timeline;
        }
        
        if (!empty($harvestingGuide)) {
            $timelineText .= ' | ' . (is_array($harvestingGuide) ? implode(' | ', $harvestingGuide) : (string)$harvestingGuide);
        }
        
        $timelineText = trim(str_replace(['–', '—'], '-', $timelineText));
        if ($timelineText === '') {
            return null;
        }

        $found = [];
        
        // First, look for explicit "Week X" or "Week X-Y" patterns (most specific)
        if (preg_match_all('/week\s*(\d{1,2})(?:\s*-\s*(\d{1,2}))?/i', $timelineText, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $start = (int)$m[1];
                $end = isset($m[2]) && !empty($m[2]) ? (int)$m[2] : $start;
                // Use the max of the range and convert weeks to days
                $found[] = max($start, $end) * 7;
            }
        }
        
        // If no week patterns found, look for "number-number days" or "number days" patterns
        if (empty($found) && preg_match_all('/(\d{1,4})\s*(?:-\s*(\d{1,4}))?\s*(days?)/i', $timelineText, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $a = (int)$m[1];
                $b = isset($m[2]) && !empty($m[2]) ? (int)$m[2] : null;
                if ($b !== null) {
                    $found[] = max($a, $b);
                } else {
                    $found[] = $a;
                }
            }
        }

        // Final fallback: extract any number pattern with units
        if (empty($found) && preg_match_all('/(\d{1,4})\s*(?:-\s*(\d{1,4}))?\s*(days?|day|weeks?|week)/i', $timelineText, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $a = (int)$m[1];
                $b = isset($m[2]) && !empty($m[2]) ? (int)$m[2] : null;
                // Multiply by 7 if weeks
                if (stripos($m[3] ?? '', 'week') !== false) {
                    $a *= 7;
                    if ($b !== null) {
                        $b *= 7;
                    }
                }
                if ($b !== null) {
                    $found[] = max($a, $b);
                } else {
                    $found[] = $a;
                }
            }
        }

        if (empty($found)) {
            return null;
        }

        $days = max($found);
        return (int) min(max($days, 7), $maxCap);
    }

    public function removeFromMyPlants(Request $request, Plant $plant)
    {
        $user = $request->user();
        
        // Delete all schedules associated with this plant for this user
        SavedSchedule::where('user_id', $user->id)
            ->where('plant_id', $plant->id)
            ->delete();
        
        // Remove the plant from the user's myPlants
        $user->myPlants()->detach($plant->id);

        return redirect()->route('my-plants')->with('success', 'Plant and its schedules have been removed');
    }

    /**
     * Prepare plant data for safe JSON encoding in Blade templates
     * 
     * @param Plant $plant - The plant model with pivot data
     * @return array - Safe array for JSON encoding
     */
    public function preparePlantDataForButton($plant)
    {
        try {
            $plantArray = $plant->toArray();
            
            // Ensure pivot dates are strings
            $plantedDate = null;
            $expectedHarvestDate = null;
            
            if ($plant->pivot && $plant->pivot->planted_date) {
                $plantedDate = $plant->pivot->planted_date instanceof \Carbon\Carbon 
                    ? $plant->pivot->planted_date->format('Y-m-d')
                    : (string)$plant->pivot->planted_date;
            }
            
            if ($plant->pivot && $plant->pivot->expected_harvest_date) {
                $expectedHarvestDate = $plant->pivot->expected_harvest_date instanceof \Carbon\Carbon
                    ? $plant->pivot->expected_harvest_date->format('Y-m-d')
                    : (string)$plant->pivot->expected_harvest_date;
            }
            
            // Merge with safe dates
            return array_merge($plantArray, [
                'planted_date' => $plantedDate,
                'expected_harvest_date' => $expectedHarvestDate,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error preparing plant data for button', [
                'plant_id' => $plant->id,
                'error' => $e->getMessage(),
            ]);
            
            // Return minimal safe data
            return [
                'id' => $plant->id,
                'plant_name' => $plant->plant_name,
                'planted_date' => null,
                'expected_harvest_date' => null,
            ];
        }
    }

    /**
     * Bulk delete multiple plants for the authenticated user
     */
    public function bulkDeletePlants(Request $request)
    {
        $user = $request->user();
        
        // Validate that plant_ids is provided and is an array
        $validated = $request->validate([
            'plant_ids' => 'required|array|min:1',
            'plant_ids.*' => 'integer|exists:vegetable_plants,id',
        ]);

        $plantIds = $validated['plant_ids'];
        $deletedCount = 0;

        // Delete all schedules and plant relationships for each plant
        foreach ($plantIds as $plantId) {
            // Verify the plant belongs to the user
            $hasPlant = $user->myPlants()->where('vegetable_plants.id', $plantId)->exists();
            
            if ($hasPlant) {
                // Delete all schedules associated with this plant for this user
                SavedSchedule::where('user_id', $user->id)
                    ->where('plant_id', $plantId)
                    ->delete();
                
                // Remove the plant from the user's myPlants
                $user->myPlants()->detach($plantId);
                $deletedCount++;
            }
        }

        $message = $deletedCount === 1 
            ? 'Plant and its schedules have been removed'
            : "$deletedCount plants and their schedules have been removed";

        return redirect()->route('my-plants')->with('success', $message);
    }
}
