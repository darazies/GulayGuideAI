@extends('layouts.auth')

@section('title', 'Enter Verification Code')

@section('auth-content')
    <div class="card-header">
        <h2 class="card-title">Enter your login code</h2>
        <p class="card-sub">We sent a one-time verification code to your email.</p>
    </div>

    @if(session('status'))
        <div class="alert-success" style="margin-bottom: 1rem; padding: 0.9rem 1rem; border-radius: 10px; background: #e8f7ea; border: 1px solid #bdd4c1; color: #1b5b29;">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.otp.verify') }}" novalidate>
        @csrf

        <div class="field-group @error('otp_code') has-error @enderror">
            <label for="otp_code">Verification code</label>
            <div class="field-row">
                <input
                    type="text"
                    id="otp_code"
                    name="otp_code"
                    value="{{ old('otp_code') }}"
                    placeholder="Enter 6-digit code"
                    maxlength="6"
                    autocomplete="one-time-code"
                >
            </div>
            @error('otp_code')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error" id="otpError">Enter the code sent to your email.</div>
            @enderror
        </div>

        <button type="submit" class="btn-primary" style="width: 100%;">Verify and Sign In</button>
    </form>

    <div class="security-badge"> Secured with end-to-end encryption</div>
@endsection
