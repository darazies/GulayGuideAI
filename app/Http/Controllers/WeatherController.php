<?php

namespace App\Http\Controllers;

use App\Services\WeatherService;
use App\Services\WeatherRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * WeatherController
 * 
 * Handles all weather API endpoints:
 * - Fetch current weather for a location
 * - Get weather-based recommendations
 * - Manage user location preferences
 * - Provide weather forecast data
 */
class WeatherController extends Controller
{
    /**
     * Get current weather for a city
     * 
     * Route: GET /api/weather/current/{city}
     * 
     * @param Request $request
     * @param string $city City name (e.g., "Manila", "Cebu")
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCurrentWeather(Request $request, string $city = 'Manila')
    {
        try {
            $weatherService = new WeatherService();
            $weather = $weatherService->getCurrentWeatherByCity($city);

            return response()->json([
                'success' => $weather['success'] ?? false,
                'data' => $weather,
                'message' => $weather['success'] 
                    ? "Weather data for {$weather['city']}" 
                    : $weather['error'] ?? 'Unable to fetch weather data'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error fetching weather data'
            ], 500);
        }
    }

    /**
     * Get current weather by coordinates
     * 
     * Route: GET /api/weather/coordinates
     * Query params: lat={latitude}&lon={longitude}
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWeatherByCoordinates(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        try {
            $weatherService = new WeatherService();
            $weather = $weatherService->getCurrentWeatherByCoordinates(
                $request->input('lat'),
                $request->input('lon')
            );

            return response()->json([
                'success' => $weather['success'] ?? false,
                'data' => $weather,
                'message' => $weather['success'] 
                    ? "Weather data for {$weather['city']}" 
                    : $weather['error'] ?? 'Unable to fetch weather data'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error fetching weather data'
            ], 500);
        }
    }

    /**
     * Get weather-based plant recommendations
     * 
     * Route: GET /api/weather/recommendations/{city}
     * Optional query params: limit={5}, include_plants={true}
     * 
     * @param Request $request
     * @param string $city City name
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWeatherRecommendations(Request $request, string $city = 'Manila')
    {
        try {
            $user = Auth::user();
            $limit = (int) $request->input('limit', 5);
            $includePlants = $request->boolean('include_plants', true);

            // Fetch weather data
            $weatherService = new WeatherService();

            if ($request->boolean('force_refresh', false)) {
                WeatherService::clearWeatherCache($city);
            }

            $weather = $weatherService->getCurrentWeatherByCity($city);

            if (!$weather['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $weather['error'] ?? 'Unable to fetch weather',
                    'message' => 'Cannot generate recommendations without weather data'
                ], 400);
            }

            // Generate recommendations based on weather
            $recommendationService = new WeatherRecommendationService($weather, $user);
            $recommendations = $recommendationService->getTopRecommendations($limit);
            $weatherSummary = $recommendationService->getWeatherSummary();

            // Format response
            $formattedRecommendations = collect($recommendations)->map(function ($rec) use ($includePlants) {
                $data = [
                    'plant_id' => $rec['plant']->id,
                    'plant_name' => $rec['plant']->plant_name,
                    'category' => $rec['plant']->category,
                    'score' => $rec['score'],
                    'reasons' => $rec['reasons'],
                    'warnings' => $rec['warnings'],
                ];

                if ($includePlants) {
                    $data['plant_details'] = [
                        'scientific_name' => $rec['plant']->scientific_name,
                        'season' => $rec['plant']->season_ph,
                        'soil' => $rec['plant']->soil_type_ph,
                        'image' => $rec['plant']->image_path ? asset($rec['plant']->image_path) : null,
                    ];
                }

                return $data;
            })->toArray();

            return response()->json([
                'success' => true,
                'weather' => $weatherSummary,
                'recommendations' => $formattedRecommendations,
                'count' => count($formattedRecommendations),
                'message' => "Generated {$limit} recommendations based on weather in {$weather['city']}"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error generating recommendations'
            ], 500);
        }
    }

    /**
     * Get user's saved location weather
     * 
     * Route: GET /api/weather/user-location
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUserLocationWeather(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get user's location from profile (if stored)
            $userLocation = $user->location ?? 'Manila'; // Default to Manila

            $weatherService = new WeatherService();
            $weather = $weatherService->getCurrentWeatherByCity($userLocation);

            return response()->json([
                'success' => $weather['success'] ?? false,
                'data' => $weather,
                'userLocation' => $userLocation,
                'message' => $weather['success'] 
                    ? "Weather data for your location" 
                    : $weather['error'] ?? 'Unable to fetch weather data'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error fetching user location weather'
            ], 500);
        }
    }

    /**
     * Get available Philippine cities for weather selection
     * 
     * Route: GET /api/weather/philippines-cities
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPhilippineCities()
    {
        try {
            $cities = WeatherService::getPhilippineCities();

            return response()->json([
                'success' => true,
                'cities' => array_keys($cities),
                'count' => count($cities),
                'message' => 'Available Philippine cities for weather data'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error fetching Philippine cities'
            ], 500);
        }
    }

    /**
     * Get weather classification for decision-making
     * 
     * Route: GET /api/weather/classify
     * Query params: condition={condition}&temperature={temp}&humidity={humidity}
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function classifyWeather(Request $request)
    {
        try {
            $condition = $request->input('condition', 'Clear');
            $temperature = $request->input('temperature', 25);
            $humidity = $request->input('humidity', 70);

            $conditionClass = WeatherService::classifyWeatherCondition($condition);
            $tempClass = WeatherService::classifyTemperature($temperature);
            $humidityClass = WeatherService::classifyHumidity($humidity);
            $isFavorable = WeatherService::isFavorableWeather([
                'condition' => $condition,
                'temperature' => $temperature,
                'humidity' => $humidity,
            ]);

            return response()->json([
                'success' => true,
                'condition' => $condition,
                'condition_class' => $conditionClass,
                'temperature' => $temperature,
                'temperature_class' => $tempClass,
                'humidity' => $humidity,
                'humidity_class' => $humidityClass,
                'is_favorable' => $isFavorable,
                'message' => 'Weather classification completed'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error classifying weather'
            ], 500);
        }
    }

    /**
     * Clear weather cache for testing/forcing refresh
     * 
     * Route: POST /api/weather/clear-cache
     * Admin only
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clearWeatherCache(Request $request)
    {
        try {
            $user = Auth::user();

            // Optional: Check if user is admin (adjust based on your auth structure)
            if (!$user || $user->role !== 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            WeatherService::clearAllWeatherCache();

            return response()->json([
                'success' => true,
                'message' => 'Weather cache cleared successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error clearing cache'
            ], 500);
        }
    }

    /**
     * Get comprehensive weather and recommendation report
     * 
     * Route: GET /api/weather/report/{city}
     * 
     * @param Request $request
     * @param string $city City name
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWeatherReport(Request $request, string $city = 'Manila')
    {
        try {
            $user = Auth::user();

            // Fetch weather
            $weatherService = new WeatherService();
            $weather = $weatherService->getCurrentWeatherByCity($city);

            if (!$weather['success']) {
                return response()->json([
                    'success' => false,
                    'error' => 'Unable to fetch weather data'
                ], 400);
            }

            // Generate recommendations
            $recommendationService = new WeatherRecommendationService($weather, $user);
            $allRecommendations = $recommendationService->getRecommendations();
            $weatherSummary = $recommendationService->getWeatherSummary();

            // Get top 5 and bottom 5 recommendations
            $topRecommendations = array_slice($allRecommendations, 0, 5);
            $bottomRecommendations = array_slice($allRecommendations, -5);

            return response()->json([
                'success' => true,
                'weather' => $weatherSummary,
                'top_recommendations' => collect($topRecommendations)->map(function ($rec) {
                    return [
                        'plant_name' => $rec['plant']->plant_name,
                        'score' => $rec['score'],
                        'reasons' => $rec['reasons'],
                        'category' => $rec['plant']->category,
                    ];
                })->toArray(),
                'bottom_recommendations' => collect($bottomRecommendations)->map(function ($rec) {
                    return [
                        'plant_name' => $rec['plant']->plant_name,
                        'score' => $rec['score'],
                        'warnings' => $rec['warnings'],
                    ];
                })->toArray(),
                'message' => "Weather report for {$weather['city']}"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Error generating weather report'
            ], 500);
        }
    }
}
