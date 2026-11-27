<!DOCTYPE html>
@php
    if (!function_exists('WeatherIconHelper')) {
        function WeatherIconHelper($condition = '') {
            return match(strtolower($condition)) {
                'clear', 'sunny' => '☀️',
                'cloudy', 'clouds', 'overcast' => '☁️',
                'rainy', 'rain', 'drizzle', 'light rain' => '🌧️',
                'thunderstorm', 'storm' => '⛈️',
                'snow', 'snowy' => '❄️',
                'fog', 'mist', 'haze' => '🌫️',
                default => '🌤️',
            };
        }
    }
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Personalized Planting Recommendation - GulayGuideAI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-my-plants.css') }}">
    <link rel="stylesheet" href="{{ asset('css/weather-recommendations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/planting-recommendation.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search-filter-ui.css') }}?v={{ filemtime(public_path('css/search-filter-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <style>
        .weather-widget {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 14px;
            width: 100%;
            box-sizing: border-box;
        }

        .weather-info {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 0.9rem;
        }

        .weather-icon {
            font-size: 2.2rem;
            padding: 0.6rem;
            background: rgba(74, 94, 70, 0.06);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .weather-data {
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }

        .weather-city {
            font-size: 1.05rem;
            font-weight: 700;
            color: #1a2818;
        }

        .weather-temp {
            font-size: 1.6rem;
            font-weight: 700;
            color: #2d5a3d;
            line-height: 1;
        }

        .weather-condition,
        .weather-details {
            color: #4a5e46;
        }

        .weather-badges,
        .weather-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-weather-action {
            border: 1px solid rgba(34, 62, 40, 0.14);
            background: white;
            color: #234324;
            border-radius: 12px;
            padding: 0.8rem 1.1rem;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-weather-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 25px rgba(25, 45, 36, 0.08);
        }

        .btn-weather-action.primary {
            background: linear-gradient(135deg, #2d5a3d, #3d7a50);
            color: white;
            border-color: transparent;
        }

        .weather-recommendations-grid,
        .plant-care-grid,
        .tips-grid,
        .plant-now-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            width: 100%;
        }

        .recommendation-card {
            background: white;
            border: 1px solid #e1e7de;
            border-radius: 18px;
            padding: 1.25rem;
            box-shadow: 0 10px 26px rgba(31, 55, 34, 0.06);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .recommendation-header {
            display: grid;
            gap: 0.5rem;
        }

        /* Recommendation score styling moved to public/css/weather-recommendations.css */

        .recommendation-plant-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1a2818;
        }

        .recommendation-category {
            color: #4a5e46;
            font-size: 0.95rem;
        }

        .recommendation-reasons,
        .recommendation-warnings {
            border-top: 1px solid #f0f2ef;
            padding-top: 1rem;
        }

        .recommendation-reasons-title,
        .recommendation-warnings-title {
            font-weight: 700;
            color: #1a2818;
            margin-bottom: 0.5rem;
        }

        .reason-list,
        .warning-list {
            display: grid;
            gap: 0.5rem;
        }

        .recommendation-footer {
            margin-top: auto;
            display: flex;
            justify-content: flex-end;
        }

        .market-grid,
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.5rem;
            width: 100%;
        }

        .market-card,
        .chart-card {
            background: white;
            border: 1px solid #e2ebdd;
            border-radius: 20px;
            padding: 1.35rem;
            box-shadow: 0 16px 34px rgba(35, 63, 40, 0.06);
            display: flex;
            flex-direction: column;
            gap: 1rem;
            min-height: 240px;
        }

        .market-card h3,
        .chart-card h3 {
            margin: 0;
            font-size: 1.05rem;
            color: #1a2818;
        }

        .metric-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.5rem 0.8rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            color: white;
        }

        .metric-pill.success { background: #2e7d32; }
        .metric-pill.warning { background: #ffb300; }
        .metric-pill.danger { background: #d32f2f; }

        .market-list {
            display: grid;
            gap: 0.75rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .market-list-item {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            background: #f7fbf6;
            border-radius: 14px;
            border: 1px solid #edece8;
        }

        .market-list-item .label {
            color: #424f3f;
            font-weight: 600;
        }

        .market-list-item .value {
            color: #1a2818;
            font-weight: 700;
        }

        .chart-section {
            width: 100%;
            margin-top: 1rem;
        }

        .chart-card canvas {
            width: 100% !important;
            height: 260px !important;
        }

        .btn-recommendation {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            border: 1px solid transparent;
            transition: opacity 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-recommendation.primary {
            background: linear-gradient(135deg, var(--green-mid) 0%, var(--green-deep) 100%);
            color: #fff;
            box-shadow: 0 6px 20px rgba(45, 106, 79, 0.35);
        }

        .btn-recommendation.secondary {
            background: #f0f9f0;
            color: #2d6a4f;
            border: 1.5px solid #d0e8d8;
        }

        .btn-recommendation.secondary:hover {
            background: #e8f5e9;
            border-color: #b8dcc8;
        }

        .btn-recommendation.primary:hover,
        .btn-recommendation:hover {
            transform: translateY(-1px);
        }

        .plant-advice-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.04);
        }

        .plant-advice-card h3 {
            margin: 0 0 1rem;
            font-size: 1.15rem;
            color: #1a3a28;
        }

        .plant-advice-card > div {
            gap: 0.85rem;
        }

        .tip-card,
        .plant-now-card {
            background: white;
            border-radius: 16px;
            padding: 1.35rem;
            box-shadow: 0 8px 22px rgba(25, 45, 36, 0.06);
            border: 1px solid #e9efe5;
        }

        .tip-card > div,
        .plant-now-card > div {
            gap: 0.75rem;
        }

        .plant-now-card {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .plant-now-card .plant-header {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: flex-start;
            color: var(--text-dark);
            padding: 1.75rem 1.25rem 1.5rem;
        }

        .plant-now-card .plant-header h3 {
            margin: 0;
            font-size: 1.25rem;
            color: var(--text-dark) !important;
            line-height: 1.2;
        }

        .plant-now-card .plant-header .plant-category {
            color: var(--text-mid) !important;
            margin-top: 0.4rem;
        }

        .recommendation-header .recommendation-plant-name {
            color: var(--text-dark) !important;
        }

        .recommendation-header .recommendation-category {
            background: rgba(0,0,0,0.04) !important;
            color: var(--text-mid) !important;
        }

        .plant-now-card .plant-score {
            background: linear-gradient(135deg, #4caf50, #2e7d32);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            font-weight: 700;
            font-size: 1.2rem;
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.18);
        }

        .plant-now-card .plant-section {
            margin-bottom: 1rem;
        }

        .plant-now-card .plant-section:last-child {
            margin-bottom: 0;
        }

        .plant-now-card .plant-section-title {
            font-weight: 600;
            color: #1a2818;
            margin-bottom: 0.45rem;
            font-size: 0.95rem;
        }

        .plant-now-card .plant-section-content {
            color: #444;
            line-height: 1.65;
            font-size: 0.9rem;
        }

        .plant-now-card .plant-footer {
            gap: 0.75rem;
            display: flex;
            flex-wrap: wrap;
        }

        .plant-now-card .plant-footer a,
        .plant-now-card .plant-footer button {
            flex: 1;
            min-width: 144px;
        }

        .plant-now-card .plant-footer button {
            border: none;
            cursor: pointer;
        }

        .no-results p {
            max-width: 900px;
            margin: 0 auto;
            color: #425740;
            line-height: 1.7;
        }

        #dashboardApp .survey-link {
            color: #1b5e30;
            font-weight: 600;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">
</head>
<body class="planting-recommendation-page dark-app-page">
    <div class="wrapper" id="dashboardApp">
        <svg class="leaf-deco tl" viewBox="0 0 100 100" width="120" height="120" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.15"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.08"/>
        </svg>
        <svg class="leaf-deco br" viewBox="0 0 100 100" width="140" height="140" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.12"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.06"/>
        </svg>
        @include('components.sidebar')

        <main class="right-panel">
            <x-page-header
                title="Personalized Planting Recommendation"
                subtitle="Get planting recommendations tailored to your survey answers, current weather conditions, and the plants you’ve added."
            />

            <div class="page-container">
            @if(session('success'))
                <div class="notification success">{{ session('success') }}</div>
            @endif

            @if(!$survey)
                <div class="notification error">
                    Complete your survey first to make this advice fully personalized.
                    <a class="survey-link" href="{{ route('survey') }}">Take the survey now</a>.
                </div>
            @endif

            @if($plants->isEmpty())
                <div class="no-results">
                    <p>You haven’t added any plants yet.</p>
                    <p><a href="{{ route('plant-information') }}">Browse the Plant Catalog</a> to add your first plant and receive care guidance.</p>
                </div>
            @else
                @if($surveySummary)
                    <div class="advice-summary">
                        <div class="summary-card">
                            <h3>Experience</h3>
                            <p>{{ $surveySummary['experience'] }}</p>
                        </div>
                        <div class="summary-card">
                            <h3>Main Goal</h3>
                            <p>{{ $surveySummary['goal'] }}</p>
                        </div>
                        <div class="summary-card">
                            <h3>Growing space</h3>
                            <p>{{ $surveySummary['setup'] }}</p>
                        </div>
                        <div class="summary-card">
                            <h3>Sunlight</h3>
                            <p>{{ $surveySummary['sunlight'] }}</p>
                        </div>
                        <div class="summary-card">
                            <h3>Water routine</h3>
                            <p>{{ $surveySummary['watering'] }}</p>
                        </div>
                        <div class="summary-card">
                            <h3>Challenges</h3>
                            <p>
                                @if(count($surveySummary['challenges']) > 0)
                                    {{ implode(' ', $surveySummary['challenges']) }}
                                @else
                                    No special challenges were recorded.
                                @endif
                            </p>
                        </div>
                    </div>
                @endif

                {{-- WEATHER WIDGET AND RECOMMENDATIONS --}}
                @if($weatherData && $weatherData['success'])
                    <!-- Weather Widget -->
                    <div class="weather-widget success">
                        <div class="weather-info">
                            <div class="weather-icon">
                                {{ WeatherIconHelper($weatherData['condition'] ?? '') }}
                            </div>
                            <div class="weather-data">
                                <div class="weather-city">{{ $weatherData['city'] ?? 'Unknown' }}</div>
                                <div class="weather-temp">{{ round($weatherData['temperature'] ?? 0) }}°C</div>
                                <div class="weather-condition">{{ $weatherData['condition'] ?? 'Unknown' }}</div>
                                <div class="weather-details">
                                    💧 {{ $weatherData['humidity'] ?? 0 }}% | 💨 {{ round($weatherData['wind_speed'] ?? 0) }} m/s
                                </div>
                            </div>
                        </div>

                        <div class="weather-badges">
                            @php
                                $tempClass = \App\Services\WeatherService::classifyTemperature($weatherData['temperature'] ?? 25);
                                $humidityClass = \App\Services\WeatherService::classifyHumidity($weatherData['humidity'] ?? 70);
                            @endphp
                            <div class="weather-badge temp-{{ $tempClass }}">
                                🌡️ {{ $tempClass }} temperature
                            </div>
                            <div class="weather-badge humidity-{{ $humidityClass }}">
                                💧 {{ $humidityClass }} humidity
                            </div>
                        </div>

                        <div class="weather-actions">
                            <button type="button" class="btn-weather-action primary" onclick="showWeatherReport()">📊 Full Report</button>
                            <button type="button" class="btn-weather-action secondary" onclick="refreshWeatherData(event)">🔄 Refresh</button>
                        </div>
                    </div>

                    {{-- Smart market recommendation removed --}}

                    <!-- Weather-Based Recommendations -->
                    @if(count($weatherRecommendations) > 0)
                        <div class="section-block">
<div class="section-header centered">
                            <h2>🌦️ Weather-Based Recommendations</h2>
                            <span style="background: linear-gradient(135deg, #4caf50, #2e7d32); color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                Based on current weather
                            </span>
                        </div>
                        <p class="section-description">
                                Here are the best vegetables to grow right now based on the current weather conditions in {{ $weatherData['city'] }}.
                            </p>

                            <div class="weather-recommendations-grid">
                                @foreach($weatherRecommendations as $rec)
                                    @php
                                        $displayCategory = str_replace('Fruity Vegetables', 'Fruit Vegetables', $rec['category']);
                                        $categoryEmojis = [
                                            'Leafy Vegetables' => '🌿',
                                            'Root Vegetables' => '🥕',
                                            'Legumes & Pods' => '🫘',
                                            'Fruit Vegetables' => '🍅',
                                            'Tubers & Starches' => '🥔',
                                            'Cabbage Family' => '🥦',
                                            'Herbs & Spices' => '🌱',
                                        ];
                                        $categoryClasses = [
                                            'Leafy Vegetables' => 'b-leafy',
                                            'Root Vegetables' => 'b-root',
                                            'Legumes & Pods' => 'b-legume',
                                            'Fruit Vegetables' => 'b-fruit',
                                            'Tubers & Starches' => 'b-tuber',
                                            'Cabbage Family' => 'b-cabbage',
                                            'Herbs & Spices' => 'b-herb',
                                        ];
                                        $badgeClass = $categoryClasses[$displayCategory] ?? 'b-leafy';
                                        $badgeEmoji = $categoryEmojis[$displayCategory] ?? '🌱';
                                    @endphp

                                    <div class="recommendation-card">
                                        <div class="recommendation-header">
                                            <div class="recommendation-score {{ $rec['score'] >= 80 ? 'high' : ($rec['score'] >= 60 ? 'medium' : 'low') }}">
                                                {{ $rec['score'] }}
                                            </div>
                                            <div>
                                                <div class="cat-badge {{ $badgeClass }}">{{ $badgeEmoji }} {{ $displayCategory }}</div>
                                                <h3 class="recommendation-plant-name">{{ $rec['plant_name'] }}</h3>
                                            </div>
                                        </div>

                                        <div class="recommendation-reasons">
                                            <div class="recommendation-reasons-title">Why now?</div>
                                            <div class="reason-list">
                                                @foreach($rec['reasons'] as $reason)
                                                    <div class="reason-item">{{ $reason }}</div>
                                                @endforeach
                                            </div>
                                        </div>

                                        @if(count($rec['warnings']) > 0)
                                            <div class="recommendation-warnings">
                                                <div class="recommendation-warnings-title">⚠️ Heads Up</div>
                                                <div class="warning-list">
                                                    @foreach($rec['warnings'] as $warning)
                                                        <div class="warning-item">{{ $warning }}</div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        <div class="recommendation-footer">
                                            <a href="{{ route('plant-information', ['plant' => $rec['plant_id'], 'from' => 'planting-recommendation']) }}" class="btn-recommendation primary">
                                                View Details
                                            </a>
                                            <form method="POST" action="{{ route('my-plants.add', $rec['plant_id']) }}" style="margin-left:0.5rem;">
                                                @csrf
                                                <button type="submit" class="btn-recommendation secondary">
                                                    Add to My Plants
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @else
                    <!-- Weather Loading/Error State -->
                    <div class="weather-widget error" style="background: linear-gradient(135deg, #e8e2d4 0%, #f4f0e6 100%); color: #4a5e46; border: 2px solid #d4cfc2;">
                        <div class="weather-info">
                            <div class="weather-icon">🌤️</div>
                            <div class="weather-data">
                                <div class="weather-city">Weather Data Unavailable</div>
                                <div class="weather-condition" style="color: #4a5e46;">Update your location in your profile to see weather-based recommendations</div>
                            </div>
                        </div>
                        <div class="weather-actions">
                            <a href="{{ route('profile') }}" class="btn-weather-action" style="background: #1a3a28; color: white; border-color: #1a3a28;">
                                ⚙️ Update Location
                            </a>
                        </div>
                    </div>
                @endif

                {{-- EXISTING PLANTS CARE TIPS --}}
                @if($weatherData && $weatherData['success'] && !$plants->isEmpty())
                    <div class="section-block">
                        <div class="section-header centered">
                            <h2>🌱 Care Tips for Your Plants</h2>
                            <span style="background: linear-gradient(135deg, #2196f3, #1565c0); color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                Current weather
                            </span>
                        </div>
                        <p class="section-description">
                            Personalized care recommendations for your existing plants based on today's weather conditions.
                        </p>

                        <div class="plant-care-grid">
                            @foreach($plants as $plant)
                                @php
                                    $tips = $existingPlantCareTips[$plant->id] ?? [];
                                @endphp
                                <div class="plant-advice-card">
                                    <h3>{{ $plant->plant_name }}</h3>
                                    
                                    @if(!empty($tips))
                                        @foreach($tips as $category => $tip)
                                            <div style="margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f0f0f0;">
                                                <div style="font-weight: 600; color: #2e7d32; font-size: 0.9rem; margin-bottom: 0.25rem;">
                                                    {{ str_replace('_', ' ', ucfirst($category)) }}
                                                </div>
                                                <div style="color: #555; font-size: 0.9rem; line-height: 1.4;">
                                                    {{ $tip }}
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- GENERAL WEATHER GARDENING TIPS --}}
                @if($weatherData && $weatherData['success'] && count($weatherGardeningTips) > 0)
                    <div class="section-block">
                        <div class="section-header centered">
                            <h2>💡 Today's Gardening Tips</h2>
                            <span style="background: linear-gradient(135deg, #ff9800, #e65100); color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                Weather insights
                            </span>
                        </div>

                        <div class="tips-grid">
                            @foreach($weatherGardeningTips as $tip)
                                <div style="background: linear-gradient(135deg, #fff9e6 0%, #fff5cc 100%); border-left: 4px solid #ff9800; border-radius: 8px; padding: 1.25rem;">
                                    <div style="display: flex; gap: 0.75rem; align-items: flex-start;">
                                        <div style="font-size: 1.8rem;">{{ $tip['icon'] }}</div>
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: #1a2818; margin-bottom: 0.5rem;">{{ $tip['title'] }}</div>
                                            <div style="color: #333; font-size: 0.9rem; line-height: 1.5;">{{ $tip['advice'] }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- PLANTS TO PLANT NOW --}}
                @if($weatherData && $weatherData['success'] && count($plantsToPlantNow) > 0)
                    <div class="section-block">
                        <div class="section-header centered">
                            <h2>🌾 Plants to Plant Now</h2>
                            <span style="background: linear-gradient(135deg, #4caf50, #2e7d32); color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                Complete planting guide
                            </span>
                        </div>
                        <p class="section-description">
                            These plants are ideal for planting right now based on your location, experience level, setup, and current weather conditions.
                        </p>

                        <div class="plant-now-grid">
                                @foreach($plantsToPlantNow as $plant)
                                <div class="plant-now-card">
                                    @php
                                        $categoryEmojis = [
                                            'Leafy Vegetables' => '🌿',
                                            'Root Vegetables' => '🥕',
                                            'Legumes & Pods' => '🫘',
                                            'Fruit Vegetables' => '🍅',
                                            'Tubers & Starches' => '🥔',
                                            'Cabbage Family' => '🥦',
                                            'Herbs & Spices' => '🌱',
                                        ];
                                        $categoryClasses = [
                                            'Leafy Vegetables' => 'b-leafy',
                                            'Root Vegetables' => 'b-root',
                                            'Legumes & Pods' => 'b-legume',
                                            'Fruit Vegetables' => 'b-fruit',
                                            'Tubers & Starches' => 'b-tuber',
                                            'Cabbage Family' => 'b-cabbage',
                                            'Herbs & Spices' => 'b-herb',
                                        ];
                                        $displayCategory = str_replace('Fruity Vegetables', 'Fruit Vegetables', $plant['category']);
                                        $badgeClass = $categoryClasses[$displayCategory] ?? 'b-leafy';
                                        $badgeEmoji = $categoryEmojis[$displayCategory] ?? '🌱';
                                    @endphp

                                    {{-- Header (use same classes as Plant Database for consistency) --}}
                                    <div class="plant-header" style="padding: 1.25rem; border-radius: 0.75rem 0.75rem 0 0;">
                                        <div class="plant-now-heading" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem;">
                                            <div class="plant-now-title-group">
                                                <div class="cat-badge {{ $badgeClass }}">{{ $badgeEmoji }} {{ $displayCategory }}</div>
                                                <h3 class="recommendation-plant-name">{{ $plant['name'] }}</h3>
                                            </div>
                                            <div class="plant-score">
                                                {{ $plant['score'] }}
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Content --}}
                                    <div class="plant-now-content" style="padding: 1.25rem;">
                                        {{-- Why Now --}}
                                        <div class="plant-now-section why-now-section" style="margin-bottom: 1rem;">
                                            <div style="font-weight: 600; color: #1a3a28; margin-bottom: 0.5rem; font-size: 0.9rem;">Why Now?</div>
                                            <ul style="margin: 0; padding-left: 1.2rem; list-style: none;">
                                                @foreach($plant['reasons'] as $reason)
                                                    <li style="margin-bottom: 0.5rem; color: #333; font-size: 0.85rem;">{{ $reason }}</li>
                                                @endforeach
                                            </ul>
                                        </div>

                                        {{-- Planting Details --}}
                                        <div class="plant-now-section planting-details-panel" style="background: #f9f9f9; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem;">
                                            <div style="font-weight: 600; color: #1a3a28; margin-bottom: 0.5rem; font-size: 0.9rem;">Planting Details</div>
                                            <div style="font-size: 0.8rem; color: #0f5132 !important; line-height: 1.6;">
                                                <div style="color: #0f5132 !important;"><strong style="color: #0f5132 !important;">Spacing:</strong> {{ $plant['spacing'] ?? 'Follow seed packet' }}</div>
                                                <div style="color: #0f5132 !important;"><strong style="color: #0f5132 !important;">Depth:</strong> {{ $plant['sowing_depth'] ?? 'Follow seed packet' }}</div>
                                                <div style="color: #0f5132 !important;"><strong style="color: #0f5132 !important;">Season:</strong> {{ $plant['season'] ?? 'Year-round' }}</div>
                                            </div>
                                        </div>

                                        {{-- Current Suitability --}}
                                        @if($plant['current_suitability'])
                                            <div class="plant-now-section conditions-panel" style="background: #f0f7f0; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem;">
                                                <div style="font-weight: 600; color: #1a3a28; margin-bottom: 0.5rem; font-size: 0.9rem;">Current Conditions</div>
                                                <div style="font-size: 0.8rem; color: #0f5132 !important;">
                                                    <div style="margin-bottom: 0.25rem; color: #0f5132 !important;">{{ $plant['current_suitability']['temperature_ok'] ? '✅' : '⚠️' }} Temperature: {{ $plant['current_suitability']['temperature_ok'] ? 'Suitable' : 'Check before planting' }}</div>
                                                    <div style="margin-bottom: 0.25rem; color: #0f5132 !important;">{{ $plant['current_suitability']['humidity_ok'] ? '✅' : '⚠️' }} Humidity: {{ $plant['current_suitability']['humidity_ok'] ? 'Suitable' : 'May need adjustment' }}</div>
                                                    <div style="color: #0f5132 !important;">{{ $plant['current_suitability']['condition_ok'] ? '✅' : '⚠️' }} Weather: {{ $plant['current_suitability']['condition_ok'] ? 'Favorable' : 'Wait for better conditions' }}</div>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- Warnings --}}
                                        @if(count($plant['warnings']) > 0)
                                            <div class="plant-now-section warning-panel" style="background: #fff3e0; border-left: 3px solid #ff9800; padding: 0.75rem; border-radius: 4px;">
                                                <div style="font-weight: 600; color: #e65100; margin-bottom: 0.5rem; font-size: 0.9rem;">⚠️ Important Notes</div>
                                                <ul style="margin: 0; padding-left: 1.2rem; list-style: none;">
                                                    @foreach($plant['warnings'] as $warning)
                                                        <li style="margin-bottom: 0.3rem; color: #555; font-size: 0.8rem;">{{ $warning }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Footer --}}
                                    <div class="plant-now-footer" style="padding: 1rem; background: #f5f5f5; border-top: 1px solid #e0e0e0; display: flex; gap: 0.5rem;">
                                        <a href="{{ route('plant-information', ['plant' => $plant['id'], 'from' => 'planting-recommendation']) }}" class="btn-recommendation primary" style="flex: 1; text-align: center;">
                                            View Details
                                        </a>
                                        <form method="POST" action="{{ route('my-plants.add', $plant['id']) }}" style="flex: 1;">
                                            @csrf
                                            <button type="submit" class="btn-recommendation secondary" style="width: 100%;">
                                                Add to My Plants
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            @endif
            </div>
        </main>
    </div>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span>✅</span> <span id="toastMsg">Success!</span>
    </div>

    @include('components.weather-report-modal')

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
    <script src="{{ asset('js/weather-api-client.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="{{ asset('js/sidebar.js') }}" defer></script>

    <script>
        window.PLANTING_RECOMMENDATION_CITY = '{{ $weatherData['city'] ?? "Manila" }}';
    </script>
    <script src="{{ asset('js/planting-recommendation.js') }}" defer></script>
</body>
</html>
