@extends('layouts.auth')

@section('title', 'Choose Username')

@section('auth-content')

    <div class="card-header">
        <h2 class="card-title">Choose a Username</h2>
        <p class="card-sub">The username from your Google account is already taken. Please choose a different one to continue.</p>
    </div>

    <form method="POST" action="{{ route('auth.save-username') }}" id="choose-username-form" novalidate>
        @csrf

        {{-- Username Input --}}
        <div class="field-group @error('name') has-error @enderror">
            <label for="name">Username</label>
            <div class="field-row">
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Enter your new username"
                    required
                    autofocus
                >
            </div>
            @error('name')
                <div class="field-error show">{{ $message }}</div>
            @else
                <div class="field-error">Username is required and must be unique.</div>
            @enderror
        </div>

        {{-- Tips --}}
        <div style="background: var(--gray-light); padding: 1rem; border-radius: 8px; margin: 1.5rem 0; border: 1px solid var(--border-color);">
            <p style="font-weight: 600; margin-bottom: 0.75rem; color: var(--text-dark); font-size: 0.95rem;">Username Tips:</p>
            <ul style="margin: 0; padding-left: 1.5rem; color: var(--text-muted); font-size: 0.9rem; line-height: 1.6;">
                <li>Use letters, numbers, and underscores</li>
                <li>Maximum 255 characters</li>
                <li>Must be unique on VeggieAI</li>
            </ul>
        </div>

        {{-- Submit Button --}}
        <button type="submit" class="btn-primary">
            Continue with Username
        </button>

        {{-- Back to Login --}}
        <a href="{{ route('login') }}" class="forgot-link" style="text-align: center; display: block; margin-top: 1.5rem;">
            &larr; Back to Login
        </a>
    </form>

@endsection
