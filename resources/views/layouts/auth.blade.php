<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f5132">
    <meta name="description" content="GulayGuideAI - Your AI-powered vegetable gardening companion">

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/pwa-icon-192.png') }}">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/pwa-icon-512.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa-icon-192.png') }}">

    <title>@yield('title', 'GulayGuideAI') - GulayGuideAI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/button-system.css') }}?v={{ filemtime(public_path('css/button-system.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/mobile-responsive.css') }}?v={{ filemtime(public_path('css/mobile-responsive.css')) }}">

    @stack('styles')
</head>
<body class="auth-page">
<div class="wrapper">
    <main class="right-panel">
        <div class="auth-card">
            <a href="{{ route('about') }}" class="login-brand" aria-label="GulayGuideAI About page">
                <img src="{{ asset('images/plants/logo.png') }}" alt="GulayGuideAI Logo" class="login-logo">
                <span>
                    <strong>GulayGuideAI</strong>
                    <small>Philippine Vegetable Companion</small>
                </span>
            </a>

            @yield('auth-content')
        </div>
    </main>
</div>

<div class="toast" id="toast">
    <span>OK</span> <span id="toastMsg">Success!</span>
</div>

<script src="{{ asset('js/gulayguide-auth.js') }}"></script>
<script src="{{ asset('js/pwa-registration.js') }}"></script>
@if(session('registered'))
    <script>
        toast('Account created successfully! Welcome to GulayGuideAI');
    </script>
@endif
@stack('scripts')
</body>
</html>
