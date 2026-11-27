@extends('layouts.auth')

@section('title', 'Sign In')

@section('auth-content')

    {{-- Tabs --}}
    <div class="card-tabs">
        <a href="{{ route('login') }}" class="tab-btn active">Sign In</a>
        <a href="{{ route('register') }}" class="tab-btn">Create Account</a>
    </div>

    <div class="card-header">
        <h2 class="card-title">Welcome back 👋</h2>
        <p class="card-sub">Sign in to continue to your garden dashboard.</p>
    </div>

    @if(session('status'))
        <div class="alert-success" style="margin-bottom: 1rem; padding: 0.9rem 1rem; border-radius: 10px; background: #e8f7ea; border: 1px solid #bdd4c1; color: #1b5b29;">
            {{ session('status') }}
        </div>
    @endif

    {{-- Google OAuth --}}
    <a href="{{ route('auth.google') }}" class="btn-google">
        <svg viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
        Continue with Google
    </a>

    <div class="or-divider"><hr><span>or</span><hr></div>

    {{-- Attempt / lockout banners --}}
    @if (session()->has('attempts_remaining') && !session('locked_out'))
        <div class="attempt-banner show">
            ⚠️ Incorrect credentials. {{ session('attempts_remaining') }} attempt(s) remaining.
        </div>
    @endif

    @if (session('locked_out'))
        <div class="lockout-banner show">
            🔒 Account temporarily locked. Please try again later.
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" id="login-form" novalidate>
        @csrf

        {{-- Email or Username --}}
        <div class="field-group @error('login') has-error @enderror">
            <label for="login">Email or Username</label>
            <div class="field-row">
                <input
                    type="text"
                    id="login"
                    name="login"
                    value="{{ old('login') }}"
                    placeholder="Email or Username"
                    autocomplete="username"
                    autofocus
                >
            </div>
            @error('login')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error" id="loginEmailErr">Please enter a valid email or username.</div>
            @enderror
        </div>

        {{-- Password --}}
        <div class="field-group @error('password') has-error @enderror">
            <label for="password">Password</label>
            <div class="field-row">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                >
                <span class="field-icon" onclick="togglePw('password', this)">Show</span>
            </div>
            @error('password')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error" id="loginPassErr">Password is required.</div>
            @enderror
        </div>

        <a href="{{ route('password.request') }}" class="forgot-link">Forgot password?</a>
        
       {{--Remember Me--}}
       <div class="field-check-row">
            <label class="check-label">
                <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <span>Keep me signed in</span>
            </label>
        </div>

        
        @if(config('services.recaptcha.enabled'))
            {{-- reCAPTCHA --}}
            <div class="field-group">
                <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}" data-callback="onCaptchaSuccess"></div>
                <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response" value="">
                @error('recaptcha')
                    <div class="field-error show">{{ $message }}</div>
                @else
                    <div class="field-error" id="loginCaptchaErr">Please complete the CAPTCHA verification.</div>
                @enderror
            </div>
        @endif

        <button type="submit" class="btn-primary" id="login-btn">Sign In</button>
    </form>

@endsection

@if(config('services.recaptcha.enabled'))
    @push('scripts')
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
@endif
