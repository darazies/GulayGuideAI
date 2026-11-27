<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GulayGuideAI – Plant Catalog</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}?v={{ filemtime(public_path('css/gulayguide.css')) }}">
<link rel="stylesheet" href="{{ asset('css/gulayguide-info.css') }}?v=green-catalog-20260621">
<link rel="stylesheet" href="{{ asset('css/search-filter-ui.css') }}?v={{ filemtime(public_path('css/search-filter-ui.css')) }}">
<link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
<link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">
<script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body>
<div class="wrapper" id="plantInformationApp">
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
        <div class="app">
            <div class="header">
                <a href="{{ route('about') }}" class="logo-area" aria-label="Go to About Us page">
                    <div class="logo-icon">
                        <img src="{{ asset('images/plants/logo.png') }}" alt="GulayGuideAI Logo">
                    </div>
                    <div>
                        <div class="logo-text">GulayGuideAI</div>
                        <div class="logo-sub">Philippine Vegetable Companion</div>
                    </div>
                </a>
                <div class="nav">
                    <button class="nav-btn active" onclick="showView('catalog',this)">🌱 Plant Catalog</button>
                    <button class="nav-btn" onclick="showView('nutrients',this)">🧪 Nutrition</button>
                </div>
            </div>

            <div class="body-wrap">
                <div class="content-area" id="content-area"></div>
            </div>
        </div>
    </main>
</div>

@include('components.plant-date-picker-modal')

<script>
  const PLANTS = @json($plants, JSON_UNESCAPED_UNICODE);
  const MY_PLANT_IDS = @json($myPlantIds ?? [], JSON_UNESCAPED_UNICODE);
  const CSRF_TOKEN = '{{ csrf_token() }}';
  const MY_PLANTS_ADD_URL = '{{ url('/my-plants/add') }}';
  const USER_CITY = '{{ auth()->user()->city ?? 'Manila' }}';
  const urlParams = new URLSearchParams(window.location.search);
  const initialPlantId = urlParams.get('plant');
  const referrerPage = urlParams.get('from') || 'catalog';
  if (initialPlantId) {
    window.initialPlantId = initialPlantId;
    window.referrerPage = referrerPage;
  }
</script>
<script src="{{ asset('js/plant-information.js') }}?v=green-catalog-20260621" defer></script>
<script src="{{ asset('js/gulayguide-info.js') }}?v=green-catalog-20260621" defer></script>

<div class="toast" id="toast">
  <span aria-hidden="true">✓</span>
  <span id="toastMsg"></span>
</div>
</div>
</body>
</html>
