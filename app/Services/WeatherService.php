<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

/**
 * WeatherService
 * 
 * Integrates with OpenWeatherMap API to fetch real-time weather data
 * for Philippine locations to improve vegetable recommendations.
 * 
 * Features:
 * - Fetch current weather by city name
 * - Fetch weather by coordinates (latitude, longitude)
 * - Cache results for 30 minutes to reduce API calls
 * - Extract relevant data: temperature, humidity, condition
 * - Error handling with fallback data
 */
class WeatherService
{
    private $apiKey;
    private $apiUrl = 'https://api.openweathermap.org/data/2.5/weather';
    private $cacheMinutes = 30;
    private $defaultLocation = 'Manila';
    private $defaultCountry = 'PH';

    public function __construct()
    {
        $this->apiKey = config('services.openweathermap.key', env('OPENWEATHERMAP_API_KEY'));
    }

    /**
     * Fetch current weather data by city name
     * 
     * @param string $city City name (e.g., "Manila", "Cebu", "Davao")
     * @param string $country Country code (default: PH for Philippines)
     * @return array Weather data with keys: temp, humidity, condition, feels_like, pressure, etc.
     */
    public function getCurrentWeatherByCity(string $city, string $country = 'PH'): array
    {
        if (empty($this->apiKey)) {
            return $this->getFallbackWeather("No API key configured");
        }

        $cacheKey = "weather:city:{$city}:{$country}";

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($city, $country) {
            try {
                $response = Http::timeout(10)->get($this->apiUrl, [
                    'q' => "{$city},{$country}",
                    'appid' => $this->apiKey,
                    'units' => 'metric', // Use Celsius for Philippines
                ]);

                if ($response->failed()) {
                    return $this->getFallbackWeather("API request failed: " . $response->status());
                }

                return $this->parseWeatherResponse($response->json());
            } catch (\Exception $e) {
                return $this->getFallbackWeather($e->getMessage());
            }
        });
    }

    /**
     * Fetch current weather data by coordinates
     * 
     * @param float $latitude
     * @param float $longitude
     * @return array Weather data
     */
    public function getCurrentWeatherByCoordinates(float $latitude, float $longitude): array
    {
        if (empty($this->apiKey)) {
            return $this->getFallbackWeather("No API key configured");
        }

        $cacheKey = "weather:coords:{$latitude}:{$longitude}";

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($latitude, $longitude) {
            try {
                $response = Http::timeout(10)->get($this->apiUrl, [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'appid' => $this->apiKey,
                    'units' => 'metric',
                ]);

                if ($response->failed()) {
                    return $this->getFallbackWeather("API request failed: " . $response->status());
                }

                return $this->parseWeatherResponse($response->json());
            } catch (\Exception $e) {
                return $this->getFallbackWeather($e->getMessage());
            }
        });
    }

    /**
     * Parse OpenWeatherMap API response into application format
     * 
     * @param array $data Raw API response
     * @return array Formatted weather data
     */
    private function parseWeatherResponse(array $data): array
    {
        try {
            $main = $data['main'] ?? [];
            $weather = $data['weather'][0] ?? [];
            $wind = $data['wind'] ?? [];

            return [
                'success' => true,
                'city' => $data['name'] ?? 'Unknown',
                'country' => $data['sys']['country'] ?? 'PH',
                'temperature' => $main['temp'] ?? null,
                'feels_like' => $main['feels_like'] ?? null,
                'temp_min' => $main['temp_min'] ?? null,
                'temp_max' => $main['temp_max'] ?? null,
                'humidity' => $main['humidity'] ?? null, // 0-100%
                'pressure' => $main['pressure'] ?? null, // hPa
                'condition' => $weather['main'] ?? 'Unknown', // Clear, Clouds, Rain, etc.
                'description' => $weather['description'] ?? '', // More detailed description
                'icon' => $weather['icon'] ?? '01d', // Weather icon code
                'wind_speed' => $wind['speed'] ?? null, // m/s
                'wind_deg' => $wind['deg'] ?? null, // Wind direction in degrees
                'clouds' => $data['clouds']['all'] ?? null, // Cloud coverage %
                'visibility' => $data['visibility'] ?? null, // meters
                'rain' => $data['rain']['1h'] ?? null, // Rain volume in last 1 hour
                'timezone' => $data['timezone'] ?? 0, // Timezone offset in seconds
                'error' => null,
            ];
        } catch (\Exception $e) {
            return $this->getFallbackWeather("Parse error: " . $e->getMessage());
        }
    }

    /**
     * Get fallback/default weather data when API is unavailable
     * 
     * @param string $error Error message
     * @return array Fallback weather data
     */
    private function getFallbackWeather(string $error = ''): array
    {
        return [
            'success' => false,
            'city' => $this->defaultLocation,
            'country' => $this->defaultCountry,
            'temperature' => 28,
            'feels_like' => 30,
            'temp_min' => 25,
            'temp_max' => 32,
            'humidity' => 75,
            'pressure' => 1013,
            'condition' => 'Partly Cloudy',
            'description' => 'Using default Philippines weather',
            'icon' => '02d',
            'wind_speed' => 3.5,
            'wind_deg' => 180,
            'clouds' => 50,
            'visibility' => 10000,
            'rain' => 0,
            'timezone' => 28800, // UTC+8 for Philippines
            'error' => $error,
        ];
    }

    /**
     * Classify weather condition into broader categories
     * Useful for decision-making in recommendation system
     * 
     * @param string $condition Weather condition from API
     * @return string Classified condition: 'clear', 'cloudy', 'rainy', 'stormy'
     */
    public static function classifyWeatherCondition(string $condition): string
    {
        $condition = strtolower($condition);

        if (in_array($condition, ['clear', 'sunny', 'sunny and clear'])) {
            return 'clear';
        } elseif (in_array($condition, ['clouds', 'overcast', 'cloudy', 'partly cloudy'])) {
            return 'cloudy';
        } elseif (in_array($condition, ['rain', 'rainy', 'light rain', 'moderate rain', 'heavy rain', 'drizzle'])) {
            return 'rainy';
        } elseif (in_array($condition, ['thunderstorm', 'storm', 'thunderstorm with rain', 'thunderstorm with heavy rain'])) {
            return 'stormy';
        } elseif (in_array($condition, ['snow', 'snowy', 'sleet'])) {
            return 'cold';
        } elseif (in_array($condition, ['mist', 'fog', 'smoke', 'haze', 'dust'])) {
            return 'hazy';
        }

        return 'unknown';
    }

    /**
     * Classify temperature into categories
     * Useful for crop recommendation system
     * 
     * @param float $temperature Temperature in Celsius
     * @return string Temperature category: 'cold', 'cool', 'moderate', 'warm', 'hot', 'very_hot'
     */
    public static function classifyTemperature(float $temperature): string
    {
        if ($temperature < 10) {
            return 'cold'; // Unsuitable for most tropical crops
        } elseif ($temperature < 15) {
            return 'cool'; // Early morning/late evening
        } elseif ($temperature < 20) {
            return 'moderate'; // Better for cool-season crops
        } elseif ($temperature < 28) {
            return 'warm'; // Ideal for most crops
        } elseif ($temperature < 32) {
            return 'hot'; // Challenging, choose heat-tolerant crops
        } else {
            return 'very_hot'; // Extreme heat, limited crop options
        }
    }

    /**
     * Classify humidity level
     * 
     * @param int $humidity Humidity percentage (0-100)
     * @return string Humidity category: 'dry', 'normal', 'humid', 'very_humid'
     */
    public static function classifyHumidity(int $humidity): string
    {
        if ($humidity < 30) {
            return 'dry';
        } elseif ($humidity < 50) {
            return 'normal';
        } elseif ($humidity < 70) {
            return 'humid';
        } else {
            return 'very_humid';
        }
    }

    /**
     * Check if weather is favorable for most vegetables
     * 
     * @param array $weather Weather data from API
     * @return bool True if conditions are good
     */
    public static function isFavorableWeather(array $weather): bool
    {
        $temp = $weather['temperature'] ?? 0;
        $humidity = $weather['humidity'] ?? 0;
        $condition = $weather['condition'] ?? '';

        // Ideal conditions: 20-28°C, 50-80% humidity, no extreme weather
        $tempOk = $temp >= 20 && $temp <= 28;
        $humidityOk = $humidity >= 50 && $humidity <= 80;
        $conditionOk = !in_array(strtolower($condition), ['thunderstorm', 'heavy rain']);

        return $tempOk && $humidityOk && $conditionOk;
    }

    /**
     * Get weather summary string for display
     * 
     * @param array $weather Weather data
     * @return string Human-readable weather description
     */
    public static function getWeatherSummary(array $weather): string
    {
        if (!$weather['success']) {
            return "Weather data unavailable";
        }

        $temp = round($weather['temperature'] ?? 0);
        $condition = $weather['description'] ?? $weather['condition'] ?? 'Unknown';
        $humidity = $weather['humidity'] ?? 0;

        return "{$temp}°C, {$condition}, {$humidity}% humidity";
    }

    /**
     * Clear weather cache for a location
     * Useful for testing or forcing refresh
     * 
     * @param string $city City name
     * @param string $country Country code
     */
    public static function clearWeatherCache(string $city, string $country = 'PH'): void
    {
        $cacheKey = "weather:city:{$city}:{$country}";
        Cache::forget($cacheKey);
    }

    /**
     * Clear all weather caches
     */
    public static function clearAllWeatherCache(): void
    {
        Cache::tags(['weather'])->flush();
    }

    /**
     * Get Philippine cities' common coordinates
     * Useful for preset locations
     * 
     * @return array Array of cities with coordinates
     */
    public static function getPhilippineCities(): array
    {
        return [
            'Manila' => ['lat' => 14.5995, 'lon' => 120.9842],
            'Cebu' => ['lat' => 10.3157, 'lon' => 123.8854],
            'Davao' => ['lat' => 7.0731, 'lon' => 125.6121],
            'Quezon City' => ['lat' => 14.6759, 'lon' => 121.0411],
            'Makati' => ['lat' => 14.5560, 'lon' => 121.0055],
            'Cagayan de Oro' => ['lat' => 8.4866, 'lon' => 124.6328],
            'Iloilo City' => ['lat' => 10.6900, 'lon' => 122.5632],
            'Zamboanga City' => ['lat' => 6.9271, 'lon' => 122.0726],
            'Cavite' => ['lat' => 14.3574, 'lon' => 120.8928],
            'Laguna' => ['lat' => 14.3780, 'lon' => 121.2831],
            'Batangas' => ['lat' => 13.7590, 'lon' => 121.0032],
            'Bukidnon' => ['lat' => 8.1380, 'lon' => 125.0418],
            'Nueva Ecija' => ['lat' => 15.3348, 'lon' => 121.0603],
        ];
    }
}
