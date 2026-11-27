<?php

namespace App\Services;

use App\Models\Plant;
use App\Models\User;

/**
 * WeatherRecommendationService
 * 
 * Combines weather data with survey answers and plant characteristics
 * to generate weather-aware vegetable recommendations.
 * 
 * Recommendation Logic:
 * - Rainy weather → recommend moisture-loving plants (Kangkong, Pechay)
 * - Temperature above 32°C → recommend heat-tolerant plants (Okra, Eggplant)
 * - Cloudy weather → recommend shade-tolerant plants (Lettuce, Spinach)
 * - High humidity → recommend plants resistant to fungal issues
 * - Temperature below 15°C → recommend cool-season crops
 * - Clear, sunny → recommend sun-loving plants
 * 
 * Each recommendation includes a compatibility score based on multiple factors.
 */
class WeatherRecommendationService
{
    private $weather;
    private $user;
    private $survey;

    public function __construct(array $weather, ?User $user = null)
    {
        $this->weather = $weather;
        $this->user = $user;
        $this->survey = $user?->survey;
    }

    /**
     * Generate weather-aware plant recommendations
     * Scores all plants based on current weather and user profile
     * 
     * @return array Array of plant recommendations with scores
     */
    public function getRecommendations(): array
    {
        // Get all plants from database
        $plants = Plant::orderBy('plant_name')->get();

        // Score each plant
        $recommendations = $plants->map(function ($plant) {
            return [
                'plant' => $plant,
                'score' => $this->calculateCompatibilityScore($plant),
                'reasons' => $this->getRecommendationReasons($plant),
                'warnings' => $this->getWeatherWarnings($plant),
            ];
        })->toArray();

        // Sort by score (highest first)
        usort($recommendations, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return $recommendations;
    }

    /**
     * Calculate compatibility score for a plant (0-100)
     * 
     * Factors considered:
     * 1. Weather condition match (25 points)
     * 2. Temperature range (25 points)
     * 3. Humidity preference (20 points)
     * 4. User experience level (15 points)
     * 5. User setup compatibility (15 points)
     * 
     * @param Plant $plant
     * @return float Score from 0 to 100
     */
    private function calculateCompatibilityScore(Plant $plant): float
    {
        $score = 0.0;

        // 1. Weather condition match (25 points max)
        $score += $this->scoreWeatherConditionMatch($plant) * 25;

        // 2. Temperature range match (25 points max)
        $score += $this->scoreTemperatureMatch($plant) * 25;

        // 3. Humidity preference match (20 points max)
        $score += $this->scoreHumidityMatch($plant) * 20;

        // 4. User experience level (15 points max)
        if ($this->survey) {
            $score += $this->scoreExperienceLevel($plant) * 15;
        } else {
            $score += 0.7 * 15; // Default moderate score if no survey
        }

        // 5. User setup compatibility (15 points max)
        if ($this->survey) {
            $score += $this->scoreSetupCompatibility($plant) * 15;
        } else {
            $score += 0.7 * 15; // Default moderate score if no survey
        }

        return round(min(100, max(0, $score)), 1);
    }

    /**
     * Score weather condition match (0.0 to 1.0)
     * 
     * @param Plant $plant
     * @return float
     */
    private function scoreWeatherConditionMatch(Plant $plant): float
    {
        $condition = WeatherService::classifyWeatherCondition($this->weather['condition'] ?? '');
        $plantCategory = strtolower($plant->category ?? '');

        // Define weather preferences for different plant types
        $preferences = [
            'clear' => [
                'tomato' => 0.95,
                'eggplant' => 0.95,
                'okra' => 0.95,
                'pepper' => 0.90,
                'squash' => 0.90,
                'melon' => 0.90,
                'cabbage' => 0.70,
                'lettuce' => 0.50,
                'spinach' => 0.40,
                'kangkong' => 0.60,
                'pechay' => 0.60,
            ],
            'cloudy' => [
                'lettuce' => 0.95,
                'spinach' => 0.90,
                'cabbage' => 0.85,
                'kangkong' => 0.85,
                'pechay' => 0.80,
                'broccoli' => 0.80,
                'cauliflower' => 0.75,
                'radish' => 0.70,
                'okra' => 0.60,
                'eggplant' => 0.60,
            ],
            'rainy' => [
                'kangkong' => 0.95,
                'pechay' => 0.90,
                'lettuce' => 0.70,
                'spinach' => 0.70,
                'radish' => 0.65,
                'taro' => 0.85,
                'ginger' => 0.80,
                'carrot' => 0.60,
                'okra' => 0.50,
                'eggplant' => 0.45,
            ],
            'stormy' => [
                // Most plants suffer in storms
                'kangkong' => 0.70,
                'pechay' => 0.65,
                'radish' => 0.60,
                'lettuce' => 0.50,
                'spinach' => 0.50,
            ],
            'hazy' => [
                'lettuce' => 0.70,
                'kangkong' => 0.75,
                'pechay' => 0.75,
                'spinach' => 0.65,
                'cabbage' => 0.60,
            ],
        ];

        // Get plant name and category for matching
        $plantName = strtolower($plant->plant_name ?? '');
        $conditionPrefs = $preferences[$condition] ?? [];

        // Try exact name match first
        if (isset($conditionPrefs[$plantName])) {
            return $conditionPrefs[$plantName];
        }

        // Try category match
        foreach ($conditionPrefs as $key => $score) {
            if (str_contains($plantCategory, $key) || str_contains($plantName, $key)) {
                return $score;
            }
        }

        // Default: moderate score
        return 0.65;
    }

    /**
     * Score temperature suitability (0.0 to 1.0)
     * 
     * @param Plant $plant
     * @return float
     */
    private function scoreTemperatureMatch(Plant $plant): float
    {
        $temp = $this->weather['temperature'] ?? 25;
        $plantName = strtolower($plant->plant_name ?? '');
        $plantCategory = strtolower($plant->category ?? '');

        // Define ideal temperature ranges
        $temperatureRanges = [
            'okra' => ['min' => 25, 'max' => 35, 'ideal' => 30],
            'eggplant' => ['min' => 25, 'max' => 32, 'ideal' => 28],
            'tomato' => ['min' => 20, 'max' => 30, 'ideal' => 25],
            'lettuce' => ['min' => 15, 'max' => 22, 'ideal' => 18],
            'spinach' => ['min' => 15, 'max' => 20, 'ideal' => 18],
            'cabbage' => ['min' => 15, 'max' => 25, 'ideal' => 20],
            'carrot' => ['min' => 15, 'max' => 25, 'ideal' => 18],
            'kangkong' => ['min' => 20, 'max' => 32, 'ideal' => 26],
            'pechay' => ['min' => 15, 'max' => 28, 'ideal' => 22],
            'squash' => ['min' => 20, 'max' => 30, 'ideal' => 25],
            'radish' => ['min' => 10, 'max' => 25, 'ideal' => 18],
            'pepper' => ['min' => 20, 'max' => 30, 'ideal' => 25],
        ];

        // Check plant-specific ranges
        if (isset($temperatureRanges[$plantName])) {
            return $this->calculateTemperatureScore($temp, $temperatureRanges[$plantName]);
        }

        // Check category-based ranges
        $categoryRanges = [
            'heat-tolerant' => ['min' => 25, 'max' => 35, 'ideal' => 30],
            'cool-season' => ['min' => 10, 'max' => 22, 'ideal' => 18],
            'warm-season' => ['min' => 20, 'max' => 30, 'ideal' => 25],
        ];

        // Try to infer from category or season
        if (str_contains($plant->season_ph ?? '', 'cool') || str_contains($plantCategory, 'leafy')) {
            return $this->calculateTemperatureScore($temp, $categoryRanges['cool-season']);
        } elseif (str_contains($plant->season_ph ?? '', 'dry') || str_contains($plantCategory, 'fruit')) {
            return $this->calculateTemperatureScore($temp, $categoryRanges['heat-tolerant']);
        }

        // Default warm-season scoring
        return $this->calculateTemperatureScore($temp, $categoryRanges['warm-season']);
    }

    /**
     * Calculate temperature compatibility score based on range
     * 
     * @param float $currentTemp
     * @param array $range ['min' => x, 'max' => y, 'ideal' => z]
     * @return float Score 0.0-1.0
     */
    private function calculateTemperatureScore(float $currentTemp, array $range): float
    {
        $min = $range['min'] ?? 15;
        $max = $range['max'] ?? 30;
        $ideal = $range['ideal'] ?? (($min + $max) / 2);

        // Outside acceptable range
        if ($currentTemp < $min || $currentTemp > $max) {
            return 0.3;
        }

        // In acceptable range, score based on distance from ideal
        $distance = abs($currentTemp - $ideal);
        $maxDistance = max(($ideal - $min), ($max - $ideal));

        return max(0.5, 1.0 - ($distance / $maxDistance) * 0.5);
    }

    /**
     * Score humidity match (0.0 to 1.0)
     * 
     * @param Plant $plant
     * @return float
     */
    private function scoreHumidityMatch(Plant $plant): float
    {
        $humidity = $this->weather['humidity'] ?? 70;
        $plantName = strtolower($plant->plant_name ?? '');
        $plantCategory = strtolower($plant->category ?? '');

        // Define humidity preferences
        $humidityPrefs = [
            'high' => ['taro', 'ginger', 'kangkong', 'pechay', 'spinach', 'lettuce'], // 70%+
            'moderate' => ['tomato', 'eggplant', 'pepper', 'okra', 'cabbage', 'carrot'], // 50-70%
            'low' => ['squash', 'melon', 'radish'], // <50%
        ];

        // Classify humidity level
        $humidityClass = match (true) {
            $humidity >= 70 => 'high',
            $humidity >= 50 => 'moderate',
            default => 'low'
        };

        // Check if plant prefers current humidity level
        foreach ($humidityPrefs as $pref => $plants) {
            foreach ($plants as $p) {
                if (str_contains($plantName, $p) || str_contains($plantCategory, $p)) {
                    // Plant found in preferences
                    if ($pref === $humidityClass) {
                        return 0.95; // Perfect match
                    } elseif (($pref === 'high' && $humidityClass === 'moderate') ||
                              ($pref === 'moderate' && ($humidityClass === 'high' || $humidityClass === 'low')) ||
                              ($pref === 'low' && $humidityClass === 'moderate')) {
                        return 0.70; // Acceptable
                    } else {
                        return 0.40; // Not ideal
                    }
                }
            }
        }

        return 0.65; // Default moderate score
    }

    /**
     * Score experience level match (0.0 to 1.0)
     * 
     * @param Plant $plant
     * @return float
     */
    private function scoreExperienceLevel(Plant $plant): float
    {
        if (!$this->survey) {
            return 0.7;
        }

        $experience = $this->survey->exp_years ?? 'new';
        $plantCategory = strtolower($plant->category ?? '');
        $plantName = strtolower($plant->plant_name ?? '');

        // Define difficulty levels
        $easyPlants = ['kangkong', 'pechay', 'lettuce', 'spinach', 'radish', 'herbs'];
        $mediumPlants = ['cabbage', 'broccoli', 'carrot', 'okra', 'squash', 'melon'];
        $hardPlants = ['tomato', 'eggplant', 'pepper', 'ginger', 'taro'];

        $plantDifficulty = 'medium';
        foreach ($easyPlants as $p) {
            if (str_contains($plantName, $p) || str_contains($plantCategory, $p)) {
                $plantDifficulty = 'easy';
                break;
            }
        }
        foreach ($hardPlants as $p) {
            if (str_contains($plantName, $p) || str_contains($plantCategory, $p)) {
                $plantDifficulty = 'hard';
                break;
            }
        }

        // Score based on experience level
        return match ($experience) {
            'new' => [
                'easy' => 0.95,
                'medium' => 0.60,
                'hard' => 0.30,
            ][$plantDifficulty],
            '1yr' => [
                'easy' => 0.90,
                'medium' => 0.80,
                'hard' => 0.50,
            ][$plantDifficulty],
            '3yr' => [
                'easy' => 0.85,
                'medium' => 0.90,
                'hard' => 0.75,
            ][$plantDifficulty],
            '5yr' => [
                'easy' => 0.80,
                'medium' => 0.85,
                'hard' => 0.95,
            ][$plantDifficulty],
            default => 0.70,
        };
    }

    /**
     * Score setup compatibility (0.0 to 1.0)
     * 
     * @param Plant $plant
     * @return float
     */
    private function scoreSetupCompatibility(Plant $plant): float
    {
        if (!$this->survey) {
            return 0.7;
        }

        $setup = $this->survey->setup ?? 'outdoor';
        $plantName = strtolower($plant->plant_name ?? '');
        $plantCategory = strtolower($plant->category ?? '');

        // Define setup preferences
        $indoorFriendly = ['lettuce', 'spinach', 'herbs', 'kangkong', 'pechay', 'leafy'];
        $balconyFriendly = ['lettuce', 'spinach', 'herbs', 'radish', 'leafy', 'container'];
        $outdoorNeeded = ['tomato', 'eggplant', 'pepper', 'squash', 'melon', 'root', 'tuber', 'legume', 'fruit'];

        $isIndoorFriendly = false;
        $isBalconyFriendly = false;
        $needsOutdoor = false;

        foreach ($indoorFriendly as $p) {
            if (str_contains($plantName, $p) || str_contains($plantCategory, $p)) {
                $isIndoorFriendly = true;
                break;
            }
        }

        foreach ($balconyFriendly as $p) {
            if (str_contains($plantName, $p) || str_contains($plantCategory, $p)) {
                $isBalconyFriendly = true;
                break;
            }
        }

        foreach ($outdoorNeeded as $p) {
            if (str_contains($plantName, $p) || str_contains($plantCategory, $p)) {
                $needsOutdoor = true;
                break;
            }
        }

        // Score based on setup match
        return match ($setup) {
            'indoor' => $isIndoorFriendly ? 0.90 : 0.40,
            'outdoor' => 0.85,
            'balcony' => $isBalconyFriendly ? 0.85 : 0.50,
            'mixed' => 0.80,
            default => 0.70,
        };
    }

    /**
     * Get human-readable reasons for a recommendation
     * 
     * @param Plant $plant
     * @return array Array of recommendation reasons
     */
    private function getRecommendationReasons(Plant $plant): array
    {
        $reasons = [];

        $condition = WeatherService::classifyWeatherCondition($this->weather['condition'] ?? '');
        $temp = $this->weather['temperature'] ?? 25;
        $humidity = $this->weather['humidity'] ?? 70;

        // Weather-based reasons
        if ($condition === 'rainy') {
            $plantName = strtolower($plant->plant_name ?? '');
            if (str_contains($plantName, 'kangkong') || str_contains($plantName, 'pechay')) {
                $reasons[] = '🌧️ Perfect for rainy weather - loves moisture';
            }
        }

        if ($temp > 32) {
            $plantName = strtolower($plant->plant_name ?? '');
            if (str_contains($plantName, 'okra') || str_contains($plantName, 'eggplant')) {
                $reasons[] = '🔥 Excellent heat tolerance for current temperatures';
            }
        }

        if ($condition === 'cloudy') {
            $plantCategory = strtolower($plant->category ?? '');
            if (str_contains($plantCategory, 'leafy')) {
                $reasons[] = '☁️ Shade-tolerant - ideal for cloudy conditions';
            }
        }

        if ($humidity > 75) {
            $reasons[] = '💧 Thrives in high humidity conditions';
        }

        // Survey-based reasons
        if ($this->survey) {
            $setupMatch = $this->scoreSetupCompatibility($plant);
            if ($setupMatch >= 0.85) {
                $setup = $this->survey->setup ?? '';
                $reasons[] = "✓ Well-suited for {$setup} setup";
            }

            $expMatch = $this->scoreExperienceLevel($plant);
            $experience = match ($this->survey->exp_years ?? 'new') {
                'new' => 'beginner',
                '1yr' => 'intermediate',
                '3yr' => 'experienced',
                '5yr' => 'expert',
                default => 'general'
            };
            if ($expMatch >= 0.80) {
                $reasons[] = "✓ Great choice for {$experience} gardeners";
            }
        }

        if (empty($reasons)) {
            $reasons[] = '✓ Generally suitable for current conditions';
        }

        return $reasons;
    }

    /**
     * Get weather-related warnings for a plant
     * 
     * @param Plant $plant
     * @return array Array of warning messages
     */
    private function getWeatherWarnings(Plant $plant): array
    {
        $warnings = [];

        $condition = WeatherService::classifyWeatherCondition($this->weather['condition'] ?? '');
        $temp = $this->weather['temperature'] ?? 25;
        $humidity = $this->weather['humidity'] ?? 70;
        $plantName = strtolower($plant->plant_name ?? '');
        $plantCategory = strtolower($plant->category ?? '');

        // Temperature warnings
        if ($temp > 35) {
            if (!in_array(strtolower($plantName), ['okra', 'eggplant'])) {
                $warnings[] = '⚠️ Very hot conditions - may stress most plants';
            }
        }

        if ($temp < 15) {
            if (!str_contains($plantCategory, 'leafy')) {
                $warnings[] = '❄️ Cool conditions - not ideal for most warm-season crops';
            }
        }

        // Humidity warnings
        if ($humidity > 85 && str_contains($plantCategory, 'fruit')) {
            $warnings[] = '⚠️ Very high humidity increases fungal disease risk';
        }

        if ($humidity < 30 && !str_contains($plantCategory, 'root')) {
            $warnings[] = '⚠️ Very dry conditions - may require frequent watering';
        }

        // Weather condition warnings
        if ($condition === 'stormy') {
            $warnings[] = '⚠️ Extreme weather - provide shelter and protection';
        }

        if ($condition === 'rainy' && str_contains($plantCategory, 'fruit')) {
            $warnings[] = '⚠️ Excessive rain may lead to root rot - ensure good drainage';
        }

        return $warnings;
    }

    /**
     * Get top N recommendations
     * 
     * @param int $limit Number of recommendations to return
     * @return array Top recommendations
     */
    public function getTopRecommendations(int $limit = 5): array
    {
        $recommendations = $this->getRecommendations();
        return array_slice($recommendations, 0, $limit);
    }

    /**
     * Get weather-based recommendation summary
     * 
     * @return array Summary data
     */
    public function getWeatherSummary(): array
    {
        return [
            'temperature' => $this->weather['temperature'] ?? null,
            'condition' => $this->weather['condition'] ?? 'Unknown',
            'humidity' => $this->weather['humidity'] ?? null,
            'city' => $this->weather['city'] ?? 'Unknown Location',
            'description' => WeatherService::getWeatherSummary($this->weather),
            'isFavorable' => WeatherService::isFavorableWeather($this->weather),
            'tempClass' => WeatherService::classifyTemperature($this->weather['temperature'] ?? 25),
            'humidityClass' => WeatherService::classifyHumidity($this->weather['humidity'] ?? 70),
            'conditionClass' => WeatherService::classifyWeatherCondition($this->weather['condition'] ?? ''),
        ];
    }

    /**
     * Generate weather-specific care tips for existing plants
     * 
     * @param array $existingPlants Array of Plant models user already has
     * @return array Care tips indexed by plant ID
     */
    public function generateCareTipsForExistingPlants(array $existingPlants): array
    {
        $tips = [];
        $condition = WeatherService::classifyWeatherCondition($this->weather['condition'] ?? '');
        $temp = $this->weather['temperature'] ?? 25;
        $humidity = $this->weather['humidity'] ?? 70;
        $windSpeed = $this->weather['wind_speed'] ?? 0;

        foreach ($existingPlants as $plant) {
            $plantTips = [];
            $plantName = strtolower($plant->plant_name ?? '');

            // Watering tips
            if ($condition === 'rainy') {
                $plantTips['watering'] = '🌧️ Reduce watering - rainfall is providing moisture. Watch for waterlogging.';
            } elseif ($humidity < 40) {
                $plantTips['watering'] = '💧 Increase watering frequency - dry conditions need more regular hydration.';
            } else {
                $plantTips['watering'] = '💧 Water moderately. Check soil moisture before watering.';
            }

            // Temperature-specific care
            if ($temp > 32) {
                $plantTips['temperature'] = '🔥 High heat - provide shade cloth or afternoon shade to prevent leaf scorch. Water early morning.';
            } elseif ($temp < 15) {
                $plantTips['temperature'] = '❄️ Cool weather - reduce watering, ensure good drainage to prevent root rot.';
            } else {
                $plantTips['temperature'] = '🌡️ Optimal temperature range - maintain normal care routine.';
            }

            // Wind protection
            if ($windSpeed > 5) {
                $plantTips['wind'] = '💨 Windy conditions - stake tall plants, mulch to retain soil moisture.';
            }

            // Humidity management
            if ($humidity > 80) {
                $plantTips['humidity'] = '💧 High humidity - ensure good air circulation to prevent fungal diseases. Avoid overhead watering.';
            } elseif ($humidity < 40) {
                $plantTips['humidity'] = '🌵 Low humidity - mist foliage and mulch soil to retain moisture.';
            }

            // Weather-specific actions
            if ($condition === 'stormy' || $condition === 'rainy') {
                $plantTips['weather_action'] = '⚠️ Heavy rain - check drainage, stake vulnerable plants, inspect for pest/disease.';
            } elseif ($condition === 'clear') {
                $plantTips['weather_action'] = '☀️ Clear skies - good time for pest/disease inspection, pruning, and fertilizing.';
            }

            $tips[$plant->id] = $plantTips;
        }

        return $tips;
    }

    /**
     * Generate general weather-based gardening tips
     * 
     * @return array Array of actionable gardening tips
     */
    public function generateWeatherGardeningTips(): array
    {
        $tips = [];
        $condition = WeatherService::classifyWeatherCondition($this->weather['condition'] ?? '');
        $temp = $this->weather['temperature'] ?? 25;
        $humidity = $this->weather['humidity'] ?? 70;
        $windSpeed = $this->weather['wind_speed'] ?? 0;
        $rain = $this->weather['rain'] ?? 0;

        // Temperature tips
        if ($temp > 35) {
            $tips[] = [
                'icon' => '🔥',
                'title' => 'Extreme Heat Alert',
                'advice' => 'Very hot conditions. Provide shade cloth for sensitive plants. Water early morning and late afternoon. Mulch heavily to keep soil cool.'
            ];
        } elseif ($temp > 30) {
            $tips[] = [
                'icon' => '☀️',
                'title' => 'Warm Days',
                'advice' => 'Good growing season. Water consistently, monitor for heat stress, and ensure adequate mulch.'
            ];
        } elseif ($temp < 15) {
            $tips[] = [
                'icon' => '❄️',
                'title' => 'Cool Temperatures',
                'advice' => 'Perfect for cool-season crops. Cold-season vegetables like cabbage, lettuce, and spinach thrive now. Reduce watering.'
            ];
        }

        // Rainfall tips
        if ($condition === 'rainy') {
            $tips[] = [
                'icon' => '🌧️',
                'title' => 'Rainy Weather',
                'advice' => 'Perfect conditions for moisture-loving plants like Kangkong and Pechay. Check drainage to prevent waterlogging. Avoid overhead watering.'
            ];
        } elseif ($humidity < 40) {
            $tips[] = [
                'icon' => '🌵',
                'title' => 'Dry Conditions',
                'advice' => 'Water more frequently. Apply mulch (2-3 inches) around plants. Water deeply but less frequently to encourage root depth.'
            ];
        }

        // Humidity management
        if ($humidity > 80) {
            $tips[] = [
                'icon' => '💨',
                'title' => 'High Humidity',
                'advice' => 'Fungal disease risk is high. Ensure good air circulation between plants. Water at soil level, avoid foliage. Remove dead leaves.'
            ];
        }

        // Wind conditions
        if ($windSpeed > 6) {
            $tips[] = [
                'icon' => '💨',
                'title' => 'Windy Conditions',
                'advice' => 'Stake tall plants. Mulch soil to prevent drying. Be cautious with young seedlings - provide windbreaks if needed.'
            ];
        }

        // Pest and disease monitoring
        if ($condition === 'clear' && $temp > 25 && $humidity > 60) {
            $tips[] = [
                'icon' => '🐛',
                'title' => 'Pest Alert',
                'advice' => 'Warm, humid weather favors pests. Scout plants daily. Use organic controls like neem oil or insecticidal soap if needed.'
            ];
        }

        // Optimal conditions
        if ($temp >= 20 && $temp <= 28 && $humidity >= 50 && $humidity <= 75 && $condition === 'clear') {
            $tips[] = [
                'icon' => '✨',
                'title' => 'Optimal Growing Conditions',
                'advice' => 'Perfect weather for most vegetables. This is an ideal time for planting, fertilizing, and pruning. Enjoy your gardening!'
            ];
        }

        return $tips;
    }

    /**
     * Get plants recommended for planting NOW based on all factors
     * 
     * @param int $limit Number of recommendations
     * @return array Detailed recommendations with planting guides
     */
    public function getPlantsToPlantNow(int $limit = 10): array
    {
        $recommendations = $this->getRecommendations();
        $plantingGuide = [];

        foreach (array_slice($recommendations, 0, $limit) as $rec) {
            if ($rec['score'] >= 60) { // Only recommend plants with decent score
                $plant = $rec['plant'];
                $plantingGuide[] = [
                    'id' => $plant->id,
                    'name' => $plant->plant_name,
                    'category' => $plant->category,
                    'score' => $rec['score'],
                    'reasons' => $rec['reasons'],
                    'warnings' => $rec['warnings'],
                    'spacing' => $plant->spacing,
                    'sowing_depth' => $plant->sowing_depth,
                    'season' => $plant->season_ph,
                    'timeline' => $this->formatPlantingTimeline($plant->planting_timeline_ph_array ?? []),
                    'ideal_conditions' => $this->getIdealConditionsForPlant($plant),
                    'current_suitability' => $this->getCurrentSuitability($plant),
                ];
            }
        }

        return $plantingGuide;
    }

    /**
     * Format planting timeline into readable steps
     * 
     * @param array $timeline Timeline array
     * @return array Formatted timeline
     */
    private function formatPlantingTimeline(array $timeline): array
    {
        return array_map(fn($step) => trim($step), $timeline);
    }

    /**
     * Get ideal growing conditions for a plant
     * 
     * @param \App\Models\Plant $plant
     * @return array Ideal conditions
     */
    private function getIdealConditionsForPlant($plant): array
    {
        return [
            'season' => $plant->season_ph ?? 'Year-round',
            'soil' => $plant->soil_type_ph ?? 'Well-drained soil',
            'spacing' => $plant->spacing ?? 'Follow seed packet',
            'depth' => $plant->sowing_depth ?? 'Follow seed packet',
            'watering' => $this->extractFromText($plant->watering_tasks ?? '', 'watering'),
            'sunlight' => $this->extractFromText($plant->season_ph ?? '', 'sun'),
        ];
    }

    /**
     * Get current weather suitability assessment for a plant
     * 
     * @param \App\Models\Plant $plant
     * @return array Suitability assessment
     */
    private function getCurrentSuitability($plant): array
    {
        $temp = $this->weather['temperature'] ?? 25;
        $humidity = $this->weather['humidity'] ?? 70;
        $condition = WeatherService::classifyWeatherCondition($this->weather['condition'] ?? '');

        return [
            'temperature_ok' => $this->isTemperatureSuitable($plant, $temp),
            'humidity_ok' => $this->isHumiditySuitable($plant, $humidity),
            'condition_ok' => $this->isWeatherConditionSuitable($plant, $condition),
            'ready_to_plant' => true, // If score is high enough, it's ready
        ];
    }

    /**
     * Check if current temperature is suitable
     * 
     * @param \App\Models\Plant $plant
     * @param float $temp
     * @return bool
     */
    private function isTemperatureSuitable($plant, $temp): bool
    {
        $seasonInfo = strtolower($plant->season_ph ?? '');
        
        if (str_contains($seasonInfo, 'cool')) {
            return $temp < 25;
        } elseif (str_contains($seasonInfo, 'hot') || str_contains($seasonInfo, 'warm')) {
            return $temp > 20;
        }
        
        return true;
    }

    /**
     * Check if current humidity is suitable
     * 
     * @param \App\Models\Plant $plant
     * @param float $humidity
     * @return bool
     */
    private function isHumiditySuitable($plant, $humidity): bool
    {
        $category = strtolower($plant->category ?? '');
        $name = strtolower($plant->plant_name ?? '');
        
        $highHumidityPlants = ['kangkong', 'pechay', 'taro', 'ginger', 'leafy'];
        $lowHumidityTolerant = ['squash', 'melon', 'okra', 'eggplant'];
        
        foreach ($highHumidityPlants as $p) {
            if (str_contains($name, $p) || str_contains($category, $p)) {
                return $humidity > 50;
            }
        }
        
        foreach ($lowHumidityTolerant as $p) {
            if (str_contains($name, $p) || str_contains($category, $p)) {
                return $humidity < 80;
            }
        }
        
        return true;
    }

    /**
     * Check if current weather condition is suitable
     * 
     * @param \App\Models\Plant $plant
     * @param string $condition
     * @return bool
     */
    private function isWeatherConditionSuitable($plant, $condition): bool
    {
        if ($condition === 'stormy') {
            return false; // Don't plant in storms
        }
        
        return true;
    }

    /**
     * Extract useful information from text fields
     * 
     * @param string $text
     * @param string $keyword
     * @return string
     */
    private function extractFromText($text, $keyword): string
    {
        $lines = explode('|', $text);
        
        foreach ($lines as $line) {
            if (stripos($line, $keyword) !== false) {
                return trim($line);
            }
        }
        
        return 'Consult plant guide for details.';
    }
}
