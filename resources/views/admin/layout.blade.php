<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - GulayGuideAI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-action-menu.css') }}?v={{ filemtime(public_path('css/admin-action-menu.css')) }}">
    <script src="{{ asset('js/sidebar.js') }}" defer></script>
    <script src="{{ asset('js/admin-action-menu.js') }}?v={{ filemtime(public_path('js/admin-action-menu.js')) }}" defer></script>
</head>
<body class="dark-app-page">
<div class="wrapper admin-app" id="dashboardApp">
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
                :title="trim($__env->yieldContent('heading'))"
                :subtitle="trim($__env->yieldContent('subtitle'))"
            />

            <div class="page-container">
                @if(session('success'))
                    <div class="notification success">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="notification error">{{ $errors->first() }}</div>
                @endif

                @yield('content')
            </div>
        </main>
</div>
@stack('scripts')
</body>
</html>
