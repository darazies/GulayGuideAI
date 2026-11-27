/**
 * WeatherAPIClient
 * 
 * JavaScript helper for fetching weather data and recommendations
 * from the GulayGuideAI Weather API.
 * 
 * Usage:
 *   const weather = await WeatherAPIClient.getWeatherByCity('Manila');
 *   const recommendations = await WeatherAPIClient.getRecommendations('Manila');
 */
class WeatherAPIClient {
  static BASE_URL = '/api/weather';
  static DEFAULT_CITY = 'Manila';

  /**
   * Generic fetch helper with error handling
   * 
   * @param {string} endpoint - API endpoint path
   * @param {object} options - Fetch options
   * @returns {Promise<object>} Response JSON
   */
  static async fetch(endpoint, options = {}) {
    const url = `${this.BASE_URL}${endpoint}`;
    const defaultOptions = {
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        // CSRF token will be automatically added by Laravel
      },
    };

    const fetchOptions = { ...defaultOptions, ...options };

    try {
      const response = await fetch(url, fetchOptions);

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      return await response.json();
    } catch (error) {
      console.error(`API Error at ${endpoint}:`, error);
      throw error;
    }
  }

  /**
   * Get current weather for a city
   * 
   * @param {string} city - City name (default: Manila)
   * @returns {Promise<object>} Weather data object
   */
  static async getWeatherByCity(city = this.DEFAULT_CITY) {
    try {
      const result = await this.fetch(`/current/${city}`);
      return result.data;
    } catch (error) {
      console.error('Failed to fetch weather:', error);
      return this.getFallbackWeather();
    }
  }

  /**
   * Get weather by coordinates
   * 
   * @param {number} latitude - Latitude
   * @param {number} longitude - Longitude
   * @returns {Promise<object>} Weather data object
   */
  static async getWeatherByCoordinates(latitude, longitude) {
    try {
      const result = await this.fetch(
        `/coordinates?lat=${latitude}&lon=${longitude}`
      );
      return result.data;
    } catch (error) {
      console.error('Failed to fetch weather by coordinates:', error);
      return this.getFallbackWeather();
    }
  }

  /**
   * Get weather-based plant recommendations
   * 
   * @param {string} city - City name
   * @param {object} options - { limit: 5, include_plants: true }
   * @returns {Promise<object>} Recommendations response
   */
  static async getRecommendations(
    city = this.DEFAULT_CITY,
    options = {}
  ) {
    try {
      const params = new URLSearchParams({
        limit: options.limit || 5,
        include_plants: options.include_plants !== false,
        force_refresh: options.forceRefresh ? 1 : 0,
      });

      const result = await this.fetch(
        `/recommendations/${city}?${params.toString()}`
      );

      return {
        weather: result.weather,
        recommendations: result.recommendations || [],
        count: result.count || 0,
      };
    } catch (error) {
      console.error('Failed to fetch recommendations:', error);
      return {
        weather: this.getFallbackWeather(),
        recommendations: [],
        count: 0,
        error: error.message,
      };
    }
  }

  /**
   * Get user's location weather
   * 
   * @returns {Promise<object>} User location weather data
   */
  static async getUserLocationWeather() {
    try {
      const result = await this.fetch('/user-location');
      return result.data;
    } catch (error) {
      console.error('Failed to fetch user location weather:', error);
      return this.getFallbackWeather();
    }
  }

  /**
   * Get list of available Philippine cities
   * 
   * @returns {Promise<array>} Array of city names
   */
  static async getPhilippineCities() {
    try {
      const result = await this.fetch('/philippines-cities');
      return result.cities || [];
    } catch (error) {
      console.error('Failed to fetch cities:', error);
      return ['Manila', 'Cebu', 'Davao', 'Quezon City'];
    }
  }

  /**
   * Classify weather condition
   * 
   * @param {object} data - { condition, temperature, humidity }
   * @returns {Promise<object>} Classification result
   */
  static async classifyWeather(data) {
    try {
      const params = new URLSearchParams(data);
      const result = await this.fetch(`/classify?${params.toString()}`);
      return result;
    } catch (error) {
      console.error('Failed to classify weather:', error);
      return {
        condition_class: 'unknown',
        temperature_class: 'moderate',
        humidity_class: 'normal',
      };
    }
  }

  /**
   * Get comprehensive weather report
   * 
   * @param {string} city - City name
   * @returns {Promise<object>} Weather report with recommendations
   */
  static async getWeatherReport(city = this.DEFAULT_CITY) {
    try {
      const result = await this.fetch(`/report/${city}`);
      return result;
    } catch (error) {
      console.error('Failed to fetch weather report:', error);
      return {
        success: false,
        error: error.message,
      };
    }
  }

  // Smart market recommendation API removed

  /**
   * Get fallback weather for offline/error states
   * 
   * @returns {object} Default Philippine weather
   */
  static getFallbackWeather() {
    return {
      success: false,
      city: 'Manila',
      country: 'PH',
      temperature: 28,
      feels_like: 30,
      humidity: 75,
      condition: 'Partly Cloudy',
      description: 'Using default weather',
      icon: '02d',
    };
  }

  /**
   * Format weather data for display
   * 
   * @param {object} weather - Weather data object
   * @returns {string} Formatted weather string
   */
  static formatWeather(weather) {
    if (!weather || !weather.temperature) {
      return 'Weather unavailable';
    }

    const temp = Math.round(weather.temperature);
    const condition = weather.condition || 'Unknown';
    const humidity = weather.humidity || 0;

    return `${temp}°C, ${condition}, ${humidity}% humidity`;
  }

  /**
   * Get weather icon emoji
   * 
   * @param {string} condition - Weather condition
   * @returns {string} Emoji representation
   */
  static getWeatherEmoji(condition = '') {
    const emojis = {
      clear: '☀️',
      sunny: '☀️',
      cloudy: '☁️',
      clouds: '☁️',
      rainy: '🌧️',
      rain: '🌧️',
      stormy: '⛈️',
      thunderstorm: '⛈️',
      hazy: '🌫️',
      fog: '🌫️',
      mist: '🌫️',
      cold: '❄️',
      snow: '❄️',
    };

    const key = condition.toLowerCase();
    return emojis[key] || '🌤️';
  }

  /**
   * Listen for real-time location and fetch weather
   * 
   * @param {function} onSuccess - Callback on success
   * @param {function} onError - Callback on error
   */
  static getLocationAndWeather(onSuccess, onError) {
    if ('geolocation' in navigator) {
      navigator.geolocation.getCurrentPosition(
        async (position) => {
          try {
            const weather = await this.getWeatherByCoordinates(
              position.coords.latitude,
              position.coords.longitude
            );
            onSuccess(weather);
          } catch (error) {
            onError(error);
          }
        },
        (error) => {
          console.warn('Geolocation denied, using default location');
          onError(error);
        }
      );
    } else {
      onError(new Error('Geolocation not supported'));
    }
  }
}

// Example usage in comments
/*
// Get weather for Manila
WeatherAPIClient.getWeatherByCity('Manila')
  .then(weather => {
    console.log('Weather:', weather);
    document.getElementById('temperature').textContent = weather.temperature + '°C';
  })
  .catch(error => console.error('Error:', error));

// Get recommendations based on weather
WeatherAPIClient.getRecommendations('Manila', { limit: 5 })
  .then(result => {
    console.log('Recommendations:', result.recommendations);
    result.recommendations.forEach(rec => {
      console.log(`${rec.plant_name}: ${rec.score}/100`);
      console.log('Reasons:', rec.reasons);
    });
  })
  .catch(error => console.error('Error:', error));

// Get user location weather
WeatherAPIClient.getUserLocationWeather()
  .then(weather => {
    console.log('Your location weather:', weather);
  })
  .catch(error => console.error('Error:', error));

// Use geolocation
WeatherAPIClient.getLocationAndWeather(
  (weather) => console.log('Weather at your location:', weather),
  (error) => console.warn('Could not get location:', error)
);
*/
