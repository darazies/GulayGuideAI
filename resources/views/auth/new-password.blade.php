@extends('layouts.auth')

@section('title', 'New Password')

@section('auth-content')
    <a href="{{ route('login') }}" class="back-btn">&larr; Back to Sign In</a>

    <div class="card-header">
        <h2 class="card-title">New password 🔑</h2>
        <p class="card-sub">Create your new password below.</p>
    </div>

    @if ($errors->any())
        <div class="attempt-banner show">⚠️ {{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" id="reset-form" novalidate>
        @csrf

        {{-- Provided by the reset link page/controller --}}
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        {{-- New Password --}}
        <div class="field-group @error('password') has-error @enderror">
            <label for="password">New Password</label>
            <div class="field-row">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="New password"
                    autocomplete="new-password"
                    oninput="updateRegPasswordRequirements(); checkStrength();"
                    autofocus
                >
                <span class="field-icon" onclick="togglePw('password', this)">👁</span>
            </div>
            @error('password')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error" id="regPassErr">Password is required.</div>
            @enderror
            <div class="password-requirements" id="regPasswordRequirements">
                <div class="requirement-item" data-requirement="length">
                    <span class="requirement-icon">•</span>
                    <span>Min. 8 characters</span>
                </div>
                <div class="requirement-item" data-requirement="lowercase">
                    <span class="requirement-icon">•</span>
                    <span>Include lowercase letter</span>
                </div>
                <div class="requirement-item" data-requirement="uppercase">
                    <span class="requirement-icon">•</span>
                    <span>Include uppercase letter</span>
                </div>
                <div class="requirement-item" data-requirement="number">
                    <span class="requirement-icon">•</span>
                    <span>Include number</span>
                </div>
                <div class="requirement-item" data-requirement="special">
                    <span class="requirement-icon">•</span>
                    <span>Include a special character: #.-?!@$%^&*</span>
                </div>
            </div>
        </div>

        {{-- Confirm Password --}}
        <div class="field-group">
            <label for="password_confirmation">Confirm New Password</label>
            <div class="field-row">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Repeat new password"
                    autocomplete="new-password"
                >
                <span class="field-icon" onclick="togglePw('password_confirmation', this)">👁</span>
            </div>
            <div class="field-error" id="confirmErr">Passwords do not match.</div>
        </div>

        <button type="submit" class="btn-primary" id="reset-btn">Reset Password</button>
    </form>
@endsection
