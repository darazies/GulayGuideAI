@extends('layouts.auth')

@section('title', 'Create Account')

@section('auth-content')

    {{-- Tabs --}}
    <div class="card-tabs">
        <a href="{{ route('login') }}" class="tab-btn">Sign In</a>
        <a href="{{ route('register') }}" class="tab-btn active">Create Account</a>
    </div>

    <div class="card-header">
        <h2 class="card-title">Start growing</h2>
        <p class="card-sub">AI-powered vegetable gardening for Filipino growers.</p>
    </div>

    @if ($errors->any())
        <div class="attempt-banner show">Please fix the errors below to continue.</div>
    @endif

    <form method="POST" action="{{ route('register') }}" id="register-form" novalidate>
        @csrf

        {{-- Username --}}
        <div class="field-group @error('name') has-error @enderror">
            <label for="name">Username</label>
            <div class="field-row">
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Username"
                    autocomplete="name"
                    autofocus
                >
            </div>
            @error('name')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error" id="regNameErr">Full name is required.</div>
            @enderror
        </div>

        {{-- Email --}}
        <div class="field-group @error('email') has-error @enderror">
            <label for="email">Email Address</label>
            <div class="field-row">
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="yourname@email.com"
                    autocomplete="email"
                >
            </div>
            @error('email')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error" id="regEmailErr">Please enter a valid email address.</div>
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
                    placeholder="Create password"
                    autocomplete="new-password"
                    oninput="updateRegPasswordRequirements(); checkStrength();"
                >
                <span class="field-icon" onclick="togglePw('password', this)">Show</span>
            </div>
            @error('password')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error" id="regPassErr">Password is required.</div>
            @enderror
            <div class="password-requirements" id="regPasswordRequirements">
                <div class="requirement-item" data-requirement="length">
                    <span class="requirement-icon">&bull;</span>
                    <span>Min. 8 characters</span>
                </div>
                <div class="requirement-item" data-requirement="lowercase">
                    <span class="requirement-icon">&bull;</span>
                    <span>Include lowercase letter</span>
                </div>
                <div class="requirement-item" data-requirement="uppercase">
                    <span class="requirement-icon">&bull;</span>
                    <span>Include uppercase letter</span>
                </div>
                <div class="requirement-item" data-requirement="number">
                    <span class="requirement-icon">&bull;</span>
                    <span>Include number</span>
                </div>
                <div class="requirement-item" data-requirement="special">
                    <span class="requirement-icon">&bull;</span>
                    <span>Include a special character: #.-?!@$%^&*</span>
                </div>
            </div>
        </div>

        {{-- Confirm Password --}}
        <div class="field-group">
            <label for="password_confirmation">Confirm Password</label>
            <div class="field-row">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Repeat password"
                    autocomplete="new-password"
                >
                <span class="field-icon" onclick="togglePw('password_confirmation', this)">Show</span>
            </div>
            <div class="field-error" id="regConfirmErr">Passwords do not match.</div>
        </div>

        @if(config('services.recaptcha.enabled'))
            {{-- reCAPTCHA --}}
            <div class="field-group">
                <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}" data-callback="onCaptchaSuccess"></div>
                <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response" value="">
                @error('recaptcha')
                    <div class="field-error show">{{ $message }}</div>
                @else
                    <div class="field-error" id="regCaptchaErr">Please complete the CAPTCHA verification.</div>
                @enderror
            </div>
        @endif

        <button type="submit" class="btn-primary" id="register-btn">Create Account</button>
    </form>

@endsection

@if(config('services.recaptcha.enabled'))
    @push('scripts')
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
@endif
