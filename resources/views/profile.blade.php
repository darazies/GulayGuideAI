<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Profile - GulayGuideAI</title>
    <meta name="theme-color" content="#1a3a2a">
    <meta name="description" content="GulayGuideAI - Your AI-powered vegetable gardening companion">

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-profile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body class="profile-page">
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

    <main class="right-panel" data-existing-region="{{ old('region', Auth::user()->region) }}" data-existing-city="{{ old('city', Auth::user()->city) }}" data-upload-avatar-url="{{ route('upload-avatar') }}" data-verify-delete-password-url="{{ route('verify-delete-password') }}" data-is-google-user="{{ Auth::user()->google_id ? 'true' : 'false' }}">
    <x-page-header
      title="My Profile"
      subtitle="Manage your account details and gardening preferences."
      back-href="{{ route('dashboard') }}"
      back-label="← Back to Dashboard"
    />

    <div class="page-container profile-sections-container">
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

    <div class="avatar-section">
      <div class="avatar-wrapper">
        <div class="avatar" id="avatarDisplay">
          @if(Auth::user()->avatar)
            <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Profile" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
          @else
            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
          @endif
        </div>
        <label for="avatarUpload" class="avatar-upload-btn" title="Click to upload profile picture">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
            <circle cx="12" cy="13" r="4"></circle>
          </svg>
        </label>
        <input type="file" id="avatarUpload" accept="image/*" style="display: none;">
      </div>
      <div class="avatar-info">
        <div class="avatar-name">{{ Auth::user()->name }}</div>
        <div class="avatar-email">{{ Auth::user()->email }}</div>
      </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" id="profileForm">
      @csrf

      <!-- PERSONAL DETAILS -->
      <div class="form-section">
        <div class="section-header">
          <div class="section-icon">👤</div>
          <div>
            <div class="section-title">Personal Details</div>
            <div class="section-desc">Update your basic profile information</div>
          </div>

          <button type="button" id="editProfileBtn" class="btn-edit">Edit</button>
        </div>
        <div class="form-grid" id="personalDetailsGrid">
          <div class="form-group">
            <label class="form-label">Nickname / Display Name <span class="req">*</span></label>
            <div class="input-wrap">
              <input type="text" name="name" value="{{ old('name', Auth::user()->name) }}" placeholder="e.g., Juan" required readonly>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address <span class="req">*</span></label>
            <div class="input-wrap has-icon">
              <span class="input-icon">📧</span>
              <input type="email" name="email" value="{{ old('email', Auth::user()->email) }}" placeholder="juan@example.com" required @if(Auth::user()->google_id) readonly @endif>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Gender (Optional)</label>
            <div class="input-wrap has-icon">
              <span class="input-icon"></span>
              <select name="gender" id="genderSelect" disabled>
                <option value="" disabled {{ old('gender', Auth::user()->gender) ? '' : 'selected' }} hidden>Select your gender</option>
                <option value="male" {{ old('gender', Auth::user()->gender) === 'male' ? 'selected' : '' }}>Male</option>
                <option value="female" {{ old('gender', Auth::user()->gender) === 'female' ? 'selected' : '' }}>Female</option>
                <option value="other" {{ old('gender', Auth::user()->gender) === 'other' ? 'selected' : '' }}>Other</option>
                <option value="prefer-not-to-say" {{ old('gender', Auth::user()->gender) === 'prefer-not-to-say' ? 'selected' : '' }}>Prefer not to say</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- LOCATION -->
      <div class="form-section">
        <div class="section-header">
          <div class="section-icon">📍</div>
          <div>
            <div class="section-title">Location</div>
            <div class="section-desc">Help us provide location-specific planting advice</div>
          </div>
        </div>
        <div class="form-grid" id="locationGrid">
          <div class="form-group">
            <label class="form-label">Region <span class="req">*</span></label>
            <div class="input-wrap has-icon">
              <span class="input-icon"></span>
              <select id="regionSelect" name="region" required disabled aria-describedby="regionError">
                <option value="" disabled {{ old('region', Auth::user()->region) ? '' : 'selected' }} hidden>Select Region</option>
                @foreach(config('philippine_locations.regions') as $regionCode => $regionDetails)
                  <option value="{{ $regionCode }}" {{ old('region', Auth::user()->region) === $regionCode ? 'selected' : '' }}>{{ $regionDetails['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-error" id="regionError" role="alert"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Province / City <span class="req">*</span></label>
            <div class="input-wrap has-icon">
              <span class="input-icon"></span>
              <select id="citySelect" name="city" required disabled aria-describedby="cityError">
                <option value="" disabled selected hidden>Select Province or City</option>
              </select>
            </div>
            <div class="field-error" id="cityError" role="alert"></div>
          </div>
          <div class="form-group span-2">
            <label class="form-label">Barangay / Subdivision (Optional)</label>
            <div class="input-wrap">
              <input type="text" placeholder="e.g., Barangay Anunas, Sacred Heart Subdivision" readonly>
            </div>
            <div class="input-hint">📍 We use this to find out nearby community and seasonal schedules for your area</div>
          </div>
        </div>
      </div>

      <!-- SAVE BAR -->
      <div class="save-bar" id="saveBar" style="display: none;">
        <button type="submit" class="btn-save">Save Changes</button>
        <button type="button" class="btn-discard" id="cancelBtn">Cancel</button>
      </div>

      <!-- SURVEY RESPONSES -->
      @if($user->survey)
      <div class="form-section">
        <div class="section-header">
          <div class="section-icon">📊</div>
          <div>
            <div class="section-title">Your Gardening Profile</div>
            <div class="section-desc">Based on your initial survey responses</div>
          </div>
          <a href="javascript:void(0)" id="retakeSurveyBtn" class="btn-retake" data-retake-url="{{ route('survey.retake') }}">Re-take Survey</a>
        </div>

        <div class="survey-profile-display">
          <!-- ═══════════════════════════════
               STEP 1 — EXPERIENCE
          ════════════════════════════════ -->
          <div class="survey-step">
            <h3 class="step-title">Your Gardening Experience 🌱</h3>

            <div class="q-block">
              <div class="q-label"><span class="q-num">1</span> How long have you been gardening?</div>
              <div class="response-display">
                @if($user->survey->exp_years == 'new')
                  <div class="selected-choice">
                    <div class="choice-icon">🌰</div>
                    <div class="choice-body">
                      <div class="choice-title">Just starting out</div>
                      <div class="choice-desc">Less than 6 months</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->exp_years == '1yr')
                  <div class="selected-choice">
                    <div class="choice-icon">🌿</div>
                    <div class="choice-body">
                      <div class="choice-title">Getting the hang of it</div>
                      <div class="choice-desc">6 months – 2 years</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->exp_years == '3yr')
                  <div class="selected-choice">
                    <div class="choice-icon">🌳</div>
                    <div class="choice-body">
                      <div class="choice-title">Experienced grower</div>
                      <div class="choice-desc">2 – 5 years</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->exp_years == '5yr')
                  <div class="selected-choice">
                    <div class="choice-icon">🌾</div>
                    <div class="choice-body">
                      <div class="choice-title">Veteran gardener</div>
                      <div class="choice-desc">5+ years of growing</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @endif
              </div>
            </div>

            <hr class="q-divider">

            <div class="q-block">
              <div class="q-label"><span class="q-num">2</span> Which best describes your gardening goal?</div>
              <div class="response-display">
                @if($user->survey->goal_main == 'food')
                  <div class="selected-choice">
                    <div class="choice-icon">🥗</div>
                    <div class="choice-body">
                      <div class="choice-title">Grow food for my family</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->goal_main == 'hobby')
                  <div class="selected-choice">
                    <div class="choice-icon">🌸</div>
                    <div class="choice-body">
                      <div class="choice-title">Relaxing hobby</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->goal_main == 'sell')
                  <div class="selected-choice">
                    <div class="choice-icon">💰</div>
                    <div class="choice-body">
                      <div class="choice-title">Sell produce</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->goal_main == 'learn')
                  <div class="selected-choice">
                    <div class="choice-icon">📚</div>
                    <div class="choice-body">
                      <div class="choice-title">Learn new skills</div>
                    </div>
                    <div class="choice-check">✓</div>
                  </div>
                @endif
              </div>
            </div>
          </div>

          <!-- ═══════════════════════════════
               STEP 2 — GARDEN ENVIRONMENT
          ════════════════════════════════ -->
          <div class="survey-step">
            <h3 class="step-title">Your Garden Environment 🏡</h3>

            <div class="q-block">
              <div class="q-label"><span class="q-num">3</span> What type of garden setup do you have?</div>
              <div class="response-display">
                @if($user->survey->setup == 'indoor')
                  <div class="selected-choice">
                    <div class="choice-icon">🪴</div>
                    <div class="choice-body"><div class="choice-title">Indoor / Container</div><div class="choice-desc">Pots, windowsills, grow lights</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->setup == 'outdoor')
                  <div class="selected-choice">
                    <div class="choice-icon">🌳</div>
                    <div class="choice-body"><div class="choice-title">Outdoor Garden</div><div class="choice-desc">Ground beds, yard, farm plot</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->setup == 'balcony')
                  <div class="selected-choice">
                    <div class="choice-icon">🏠</div>
                    <div class="choice-body"><div class="choice-title">Balcony / Rooftop</div><div class="choice-desc">Elevated containers, terrace</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->setup == 'mixed')
                  <div class="selected-choice">
                    <div class="choice-icon">🌱</div>
                    <div class="choice-body"><div class="choice-title">Mixed</div><div class="choice-desc">Both indoor and outdoor</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @endif
              </div>
            </div>

            <hr class="q-divider">

            <div class="q-block">
              <div class="q-label"><span class="q-num">4</span> How much sunlight does your garden get daily?</div>
              <div class="response-display">
                @if($user->survey->sunlight == 'full')
                  <div class="selected-choice">
                    <div class="choice-icon">☀️</div>
                    <div class="choice-body"><div class="choice-title">Full sun</div><div class="choice-desc">6+ hours of direct sunlight</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->sunlight == 'partial')
                  <div class="selected-choice">
                    <div class="choice-icon">⛅</div>
                    <div class="choice-body"><div class="choice-title">Partial sun</div><div class="choice-desc">3-6 hours of sunlight</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->sunlight == 'shade')
                  <div class="selected-choice">
                    <div class="choice-icon">☁️</div>
                    <div class="choice-body"><div class="choice-title">Shade</div><div class="choice-desc">Less than 3 hours of sunlight</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @endif
              </div>
            </div>

            <hr class="q-divider">

            <div class="q-block">
              <div class="q-label"><span class="q-num">5</span> How often do you water your plants?</div>
              <div class="response-display">
                @if($user->survey->watering == 'twice')
                  <div class="selected-choice">
                    <div class="choice-icon">💧</div>
                    <div class="choice-body"><div class="choice-title">Twice daily</div><div class="choice-desc">Morning and evening</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->watering == 'daily')
                  <div class="selected-choice">
                    <div class="choice-icon">🌧️</div>
                    <div class="choice-body"><div class="choice-title">Once daily</div><div class="choice-desc">Regular daily schedule</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->watering == 'alt')
                  <div class="selected-choice">
                    <div class="choice-icon">🌦️</div>
                    <div class="choice-body"><div class="choice-title">Every other day</div><div class="choice-desc">Alternate day schedule</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @elseif($user->survey->watering == 'irregular')
                  <div class="selected-choice">
                    <div class="choice-icon">❓</div>
                    <div class="choice-body"><div class="choice-title">Irregularly</div><div class="choice-desc">When I remember to</div></div>
                    <div class="choice-check">✓</div>
                  </div>
                @endif
              </div>
            </div>
          </div>

          <!-- ═══════════════════════════════
               STEP 3 — VEGETABLE CATEGORY PREFERENCES
          ════════════════════════════════ -->
          <div class="survey-step">
            <h3 class="step-title">Vegetable Category Preferences 🥬</h3>

            <div class="q-block">
              <div class="q-label"><span class="q-num">6</span> Which categories do you prefer?</div>
              <div class="q-hint">Selected options:</div>
              <div class="response-display">
                @if($user->survey->plants && count($user->survey->plants) > 0)
                  <div class="selected-tags">
                    @foreach($user->survey->plants as $plant)
                      @if($plant == 'leafy')<span class="selected-tag">🥬 Leafy vegetables</span>@endif
                      @if($plant == 'fruity')<span class="selected-tag">🍓 Fruity vegetables</span>@endif
                      @if($plant == 'root')<span class="selected-tag">🥕 Root vegetables</span>@endif
                      @if($plant == 'legumes')<span class="selected-tag">🫘 Legumes &amp; pods</span>@endif
                      @if($plant == 'herbs_spices')<span class="selected-tag">🌿 Herbs and spices</span>@endif
                      @if($plant == 'tubers')<span class="selected-tag">🥔 Tubers &amp; starches</span>@endif
                      @if($plant == 'cabbage')<span class="selected-tag">🥦 Cabbage family</span>@endif
                    @endforeach
                  </div>
                @else
                  <div class="no-selection">No plan selected</div>
                @endif
              </div>
            </div>
          </div>

          <!-- ═══════════════════════════════
               STEP 4 — CHALLENGES
          ════════════════════════════════ -->
          <div class="survey-step">
            <h3 class="step-title">Challenges 🎯</h3>

            <div class="q-block">
              <div class="q-label"><span class="q-num">7</span> What are your biggest gardening challenges?</div>
              <div class="q-hint">Selected challenges:</div>
              <div class="response-display">
                @if($user->survey->challenges && count($user->survey->challenges) > 0)
                  <div class="selected-tags">
                    @foreach($user->survey->challenges as $challenge)
                      @if($challenge == 'pests')<span class="selected-tag">🐛 Pest problems</span>@endif
                      @if($challenge == 'diseases')<span class="selected-tag">🍂 Plant diseases</span>@endif
                      @if($challenge == 'watering')<span class="selected-tag">💧 Overwatering / drought</span>@endif
                      @if($challenge == 'heat')<span class="selected-tag">🌡️ Extreme heat</span>@endif
                      @if($challenge == 'rain')<span class="selected-tag">🌧️ Too much rain (typhoons)</span>@endif
                      @if($challenge == 'germination')<span class="selected-tag">🌱 Poor germination</span>@endif
                      @if($challenge == 'soil')<span class="selected-tag">🪲 Soil quality</span>@endif
                      @if($challenge == 'time')<span class="selected-tag">⏰ Not enough time</span>@endif
                      @if($challenge == 'space')<span class="selected-tag">📦 Limited space</span>@endif
                      @if($challenge == 'budget')<span class="selected-tag">💸 Budget constraints</span>@endif
                      @if($challenge == 'knowledge')<span class="selected-tag">📚 Lack of knowledge</span>@endif
                      @if($challenge == 'yield')<span class="selected-tag">🌾 Low yield / harvest</span>@endif
                    @endforeach
                  </div>
                @else
                  <div class="no-selection">No challenges selected</div>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>
      @else
      <div class="form-section">
        <div class="section-header">
          <div class="section-icon">📊</div>
          <div>
            <div class="section-title">Your Gardening Profile</div>
            <div class="section-desc">You haven't completed the personalization survey yet.</div>
          </div>
          <a href="{{ route('survey') }}" class="btn-save">Take Survey</a>
        </div>
        <div style="padding: 1rem 0;">
          <p style="margin:0;color:var(--text-dark);">Completing the survey helps us personalize recommendations.</p>
        </div>
      </div>
      @endif
    </form>

    <div class="form-section" style="margin-top: 2rem;">
      <div class="section-header">
        <div class="section-icon">🔐</div>
        <div>
          <div class="section-title">Account Settings & Security</div>
          <div class="section-desc">Open your security settings page to update password, manage MFA, or delete your account.</div>
        </div>
      </div>
      <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 0 0.5rem;">
        <p style="margin: 0; color: var(--text-dark); max-width: 640px;">Go to the dedicated account settings page for secure password changes, multifactor authentication, and account removal controls.</p>
        <a href="{{ route('account.settings') }}" class="btn-save">Open Account Settings</a>
      </div>
    </div>
    </div>

    <!-- RETAKE SURVEY CONFIRMATION MODAL -->
    <div id="retakeModal" class="modal-overlay" style="display: none;">
      <div class="modal-content" style="max-width: 450px;">
        <div class="modal-header" style="border-bottom: 1px solid #e0e0e0; padding: 20px; margin-bottom: 20px;">
          <h2 style="margin: 0; color: #333; font-size: 20px; font-weight: 600;">Re-take Survey?</h2>
          <button type="button" class="modal-close" onclick="document.getElementById('cancelRetakeBtn').click()" aria-label="Close survey confirmation">&times;</button>
        </div>

        <div class="modal-body" style="padding: 0 20px;">
          <p style="color: #666; margin-bottom: 20px; line-height: 1.5;">
            ⚠️ You are about to delete your previous survey response. This cannot be undone. Do you want to continue?
          </p>
        </div>

        <div class="modal-footer" style="display: flex; gap: 10px; padding: 20px; border-top: 1px solid #e0e0e0;">
          <button type="button" class="btn-discard" id="cancelRetakeBtn" style="flex: 1;">Cancel</button>
          <button type="button" class="btn-primary" id="confirmRetakeBtn" style="flex: 1;">Yes, Re-take</button>
        </div>
      </div>
    </div>

        </main>
    </div>

    <script id="philippineLocationData" type="application/json">@json(config('philippine_locations.regions'))</script>
    <script src="{{ asset('js/gulayguide-profile.js') }}"></script>
</body>
</html>
