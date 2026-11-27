<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify Email - GulayGuideAI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body>
    <div class="wrapper" id="profileApp">
        @include('components.sidebar')

        <main class="right-panel verify-email-page">
            <x-page-header
                title="Verify Your Email"
                subtitle="We sent a verification code to {{ Auth::user()->email }}"
                back-href="{{ route('profile') }}"
                back-label="← Back to Profile"
            />

            <div class="page-container">
            <div class="form-section verify-email-card">
                <form method="POST" action="{{ route('verify-email-otp.verify') }}" id="emailVerificationForm" novalidate>
                    @csrf

                    <div class="field-group @error('email_verification_otp') has-error @enderror">
                        <label for="email_verification_otp">Verification code</label>
                        <div class="field-row">
                            <input
                                type="tel"
                                id="email_verification_otp"
                                name="email_verification_otp"
                                value="{{ old('email_verification_otp') }}"
                                placeholder="Enter 6-digit code"
                                inputmode="numeric"
                                pattern="[0-9]{6}"
                                maxlength="6"
                                autocomplete="one-time-code"
                                autofocus
                            >
                        </div>
                        @error('email_verification_otp')
                            <div class="field-error show">{{ $message }}</div>
                        @else
                            <div class="field-error" id="otpError">Enter the code sent to your email.</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn-primary">Verify Email</button>
                </form>
            </div>
            </div>
        </main>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
</body>
</html>
