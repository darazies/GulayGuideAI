@extends('layouts.auth')

@section('title', 'Reset Password')

@section('auth-content')

    <a href="{{ route('login') }}" class="back-btn">&larr; Back to Sign In</a>

    <div class="card-header">
        <h2 class="card-title">Reset password 🔑</h2>
        <p class="card-sub">Enter your registered email and we'll send a reset link.</p>
    </div>

    @if (session('status'))
        {{-- Step 2: Email sent confirmation --}}
        <div style="text-align:center; padding: 24px 0;">
            <div style="font-size:52px; margin-bottom:16px;"></div>
            <p style="color:var(--text-dark); font-weight:600; margin-bottom:8px;">Check your inbox!</p>
            <p style="color:var(--text-muted); font-size:13px; line-height:1.6;">
                A password reset link has been sent. Click the link in the email to set a new password.
                The link will expire in 60 minutes.
            </p>
        </div>
        <a href="{{ route('login') }}" class="back-btn" style="display:flex; justify-content:center; margin-top:8px;">&larr; Back to Sign In</a>
    @else
        {{-- Step 1: Enter email --}}
        @if ($errors->any())
            <div class="attempt-banner show">⚠️ {{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" id="forgot-form" novalidate>
            @csrf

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
                        autofocus
                    >
                    <span class="field-icon"></span>
                </div>
                @error('email')
                    <div class="field-error show">{{ $message }}</div>
                @else
                    <div class="field-error" id="forgotEmailErr">Please enter a valid email address.</div>
                @enderror
        
            </div>

            <button type="submit" class="btn-primary" id="forgot-btn">Send Reset Link</button>
        </form>
    @endif

@endsection
