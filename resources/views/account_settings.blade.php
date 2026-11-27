<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Account Settings & Security - GulayGuideAI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-profile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/account-settings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body class="account-settings-page">
    <div class="wrapper" id="profileApp">
        <svg class="leaf-deco tl" viewBox="0 0 100 100" width="120" height="120" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.15"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.08"/>
        </svg>
        <svg class="leaf-deco br" viewBox="0 0 100 100" width="140" height="140" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.12"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.06"/>
        </svg>
        @include('components.sidebar')

    <main class="right-panel" data-verify-delete-password-url="{{ route('verify-delete-password') }}" data-send-mfa-verification-email-url="{{ route('send-mfa-verification-email') }}" data-has-password="{{ Auth::user()->password ? 'true' : 'false' }}">
    <x-page-header
      title="Account Settings & Security"
      subtitle="Manage your password, multifactor authentication, and account removal."
      back-href="{{ route('profile') }}"
      back-label="← Back to Profile"
    />

    <div class="page-container account-settings-container">
    @if(session('success'))
      <div class="alert-success" style="margin-bottom: 1rem; padding: 0.8rem 1rem; border: 1px solid #2cae1f; background: #e8f7ea; color: #1b5b29; border-radius: 8px;">
        {{ session('success') }}
      </div>
    @endif

    @if($errors->any())
      <div class="alert-error" style="margin-bottom: 1rem; padding: 0.8rem 1rem; border: 1px solid #c0392b; background: #fdecea; color: #7d1818; border-radius: 8px;">
        <ul style="margin: 0; padding-left: 1.25rem;">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <div class="form-section security-settings-card">
      <div class="section-header">
        <div class="section-icon">🔐</div>
        <div>
          <div class="section-title">Account Settings & Security</div>
          <div class="section-desc">Update your password and manage multifactor authentication.</div>
        </div>
      </div>

      <form method="POST" action="{{ route('account.settings.update') }}" class="security-form" id="securityForm">
        @csrf
        <div class="form-grid">
          @if(Auth::user()->password)
            <div class="field-group">
              <label for="new_password">New password</label>
              <div class="field-row">
                <input type="password" id="new_password" name="new_password" placeholder="Enter a new password" autocomplete="new-password">
                <span class="field-icon" onclick="togglePw('new_password', this)">👁</span>
              </div>
              <div class="field-error" id="newPasswordError"></div>
              <div class="password-requirements" id="passwordRequirements">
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

            <div class="field-group">
              <label for="new_password_confirmation">Confirm new password</label>
              <div class="field-row">
                <input type="password" id="new_password_confirmation" name="new_password_confirmation" placeholder="Confirm new password" autocomplete="new-password">
                <span class="field-icon" onclick="togglePw('new_password_confirmation', this)">👁</span>
              </div>
              <div class="field-error" id="confirmPasswordError"></div>
            </div>
          @else
            <div class="field-group span-2">
              <label class="form-label">Password</label>
              <div class="field-row">
                <input type="text" value="Google-managed login" readonly>
              </div>
              <div class="input-hint">Password access is handled by your Google account.</div>
            </div>
          @endif
        </div>

        @if(Auth::user()->password)
          <div class="security-action-row">
            <button type="submit" class="btn-primary" style="min-width: 180px;">Change password</button>
          </div>

          <div class="field-group mfa-settings-section">
            <label>Multifactor Authentication</label>
            <div class="input-wrap mfa-settings-panel">
              <div class="mfa-settings-content">
                <div>
                  @if(!Auth::user()->email_verified_at)
                    <div id="mfaStatus" style="font-weight: 700; color: #d97706;">Email Not Verified</div>
                    <div id="mfaDesc" style="font-size: 0.9rem; color: #5f765f; margin-top: 0.4rem;">
                        Verify your email to enable MFA.
                    </div>
                  @else
                    <div id="mfaStatus" style="font-weight: 700; color: #1a3a2a;">{{ optional(Auth::user())->mfa_enabled ? 'Enabled' : 'Disabled' }}</div>
                    <div id="mfaDesc" style="font-size: 0.9rem; color: #5f765f; margin-top: 0.4rem;">
                      {{ optional(Auth::user())->mfa_enabled ? 'Your account has an extra verification step.' : 'Add MFA to help keep your account secure.' }}
                    </div>
                  @endif
                </div>
                @if(!Auth::user()->email_verified_at)
                  <button type="button" class="btn-discard" id="verifyEmailBtn" style="white-space: nowrap;">Verify Email</button>
                @else
                  <button type="button" class="btn-discard" id="mfaActionBtn" style="white-space: nowrap;">{{ optional(Auth::user())->mfa_enabled ? 'Disable MFA' : 'Enable MFA' }}</button>
                @endif
              </div>
            </div>
            <input type="hidden" name="mfa_action" id="mfaActionInput" value="{{ Auth::user()->mfa_enabled ? 'enable' : '' }}">
          </div>
        @endif
      </form>

      <div class="delete-account-panel">
        <div class="delete-account-heading">
          <span class="delete-account-icon">⚠️</span>
          <div>
            <h3 style="margin: 0; color: #831506; font-size: 18px; font-weight: 700;">Delete account</h3>
            <p style="margin: 8px 0 0 0; color: #ad3a2f; font-size: 14px; line-height: 1.5;">
              This is permanent and cannot be undone. All garden data, survey responses, and settings will be deleted.
            </p>
          </div>
        </div>
        <form method="POST" action="{{ route('delete-account') }}" id="deleteAccountForm">
          @csrf
          <input type="hidden" name="password" id="deletePasswordInput" value="">
          <button type="button" class="btn-logout" id="deleteAccountBtn" style="max-width: 180px; padding: 10px 16px;" onclick="openDeleteModal(); return false;">Delete my account</button>
        </form>
      </div>
    </div>
    </div>

    <div id="deleteModal" class="modal-overlay" style="display: none;">
      <div class="modal-content" style="max-width: 450px;">
        <div class="modal-header" style="border-bottom: 1px solid #e0e0e0; padding: 20px; margin-bottom: 20px;">
          <h2 style="margin: 0; color: #333; font-size: 20px; font-weight: 600;">Delete Account</h2>
          <button type="button" class="modal-close" onclick="closeDeleteModal(); return false;" aria-label="Close delete account confirmation">&times;</button>
        </div>

        <div class="modal-body" style="padding: 0 20px;">
          <p style="color: #666; margin-bottom: 20px; line-height: 1.5;">
            ⚠️ This action is <strong>permanent</strong> and cannot be undone. All your data will be deleted.
          </p>

          @if(Auth::user()->password)
            <div style="margin-bottom: 20px;">
              <label for="confirmPassword" style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">
                Enter your password to confirm:
              </label>
              <input 
                type="password" 
                id="confirmPassword" 
                placeholder="Enter your password" 
                style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; box-sizing: border-box;"
              >
              <div id="passwordError" style="color: #922b1d; font-size: 12px; margin-top: 6px; display: none;"></div>
            </div>
          @else
            <div style="margin-bottom: 20px;">
              <label style="display: flex; align-items: center; cursor: pointer;">
                <input 
                  type="checkbox" 
                  id="confirmCheckbox" 
                  style="width: 18px; height: 18px; cursor: pointer; margin-right: 10px;"
                >
                <span style="color: #333; font-size: 14px;">I understand this cannot be undone</span>
              </label>
            </div>
          @endif
        </div>

        <div class="modal-footer" style="display: flex; gap: 10px; padding: 20px; border-top: 1px solid #e0e0e0;">
          <button type="button" class="btn-discard" id="cancelDeleteBtn" style="flex: 1;" onclick="closeDeleteModal(); return false;">Cancel</button>
          <button type="button" class="btn-logout" id="confirmDeleteBtn" style="flex: 1;" onclick="handleConfirmDelete(); return false;">Delete My Account</button>
        </div>
      </div>
    </div>

        </main>
    </div>

    <script src="{{ asset('js/account-settings.js') }}" defer></script>
    <script src="{{ asset('js/gulayguide-profile.js') }}"></script>
</body>
</html>
