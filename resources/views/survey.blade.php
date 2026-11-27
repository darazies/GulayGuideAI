<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Gardening Survey - GulayGuideAI</title>
    <meta name="theme-color" content="#1a3a2a">
    <meta name="description" content="GulayGuideAI - Your AI-powered vegetable gardening companion">
    
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/action-state.css') }}?v={{ filemtime(public_path('css/action-state.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/confirmation-modal.css') }}?v={{ filemtime(public_path('css/confirmation-modal.css')) }}">
    <script src="{{ asset('js/action-state.js') }}?v={{ filemtime(public_path('js/action-state.js')) }}" defer></script>
    <script src="{{ asset('js/confirmation-modal.js') }}?v={{ filemtime(public_path('js/confirmation-modal.js')) }}" defer></script>
<style>
  :root {
    --green-dark: #1a3a28;
    --green-mid: #2d5a3d;
    --green-accent: #3d7a50;
    --green-cta: #2d5a3d;
    --cream: #f4f0e6;
    --cream-dark: #ede8da;
    --sand: #e8e2d4;
    --text-dark: #1a2818;
    --text-mid: #4a5e46;
    --text-light: #8a9e86;
    --gold: #c8a84b;
    --gold-light: #fdf6e3;
    --border: #d4cfc2;
    --white: #ffffff;
    --shadow: 0 2px 12px rgba(26,56,40,0.07);
    --shadow-lg: 0 8px 32px rgba(26,56,40,0.13);
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--text-dark);
    min-height: 100vh;
    display: flex;
  }

  /* ── LEFT PANEL ── */
  .left-panel {
    width: 42%;
    min-height: 100vh;
    background: linear-gradient(160deg, #1a3a28 0%, #2d5a3d 55%, #1e4530 100%);
    position: sticky;
    top: 0;
    height: 100vh;
    display: flex;
    flex-direction: column;
    padding: 2rem 2.5rem;
    overflow: hidden;
  }

  .left-panel::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
  }

  .logo {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    text-decoration: none;
    flex-shrink: 0;
    position: relative;
  }

  .logo-icon {
    width: 48px; height: 48px;
    background: var(--gold);
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem;
    box-shadow: 0 8px 24px rgba(201,168,76,0.35);
    flex-shrink: 0;
  }

  .logo-icon img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    border-radius: inherit;
  }

  .logo-text { color: white; }
  .logo-name { font-family: 'Lora', serif; font-weight: 700; font-size: 1.05rem; line-height: 1.1; }
  .logo-sub { font-size: 0.6rem; font-weight: 500; letter-spacing: 0.12em; text-transform: uppercase; opacity: 0.65; margin-top: 1px; }

  .left-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 2rem 0;
    position: relative;
  }

  .hero-eyebrow {
    font-size: 0.72rem; font-weight: 600;
    letter-spacing: 0.14em; text-transform: uppercase;
    color: var(--gold); margin-bottom: 1rem;
  }

  .hero-title {
    font-family: 'Lora', serif;
    font-size: 2.4rem; line-height: 1.15;
    color: white; font-weight: 700;
    margin-bottom: 0.5rem;
  }

  .hero-title em { color: var(--gold); font-style: italic; }

  .hero-sub {
    font-size: 0.88rem; line-height: 1.7;
    color: rgba(255,255,255,0.65);
    max-width: 300px; margin-bottom: 2.5rem;
  }

  /* Progress steps in left panel */
  .step-list { display: flex; flex-direction: column; gap: 0; }

  .step-item {
    display: flex;
    align-items: flex-start;
    gap: 0.9rem;
    padding: 0.65rem 0;
    position: relative;
  }

  .step-item:not(:last-child)::after {
    content: '';
    position: absolute;
    left: 14px;
    top: calc(0.65rem + 28px);
    width: 1.5px;
    height: calc(100% - 0.65rem);
    background: rgba(255,255,255,0.12);
  }

  .step-dot {
    width: 28px; height: 28px;
    border-radius: 50%;
    border: 1.5px solid rgba(255,255,255,0.2);
    display: flex; align-items: center; justify-content: center;
    font-size: 0.7rem; font-weight: 700;
    color: rgba(255,255,255,0.45);
    flex-shrink: 0;
    background: transparent;
    transition: all 0.35s;
  }

  .step-dot.active {
    background: var(--gold);
    border-color: var(--gold);
    color: white;
    box-shadow: 0 0 0 4px rgba(200,168,75,0.2);
  }

  .step-dot.done {
    background: rgba(255,255,255,0.15);
    border-color: rgba(255,255,255,0.3);
    color: rgba(255,255,255,0.8);
  }

  .step-info { padding-top: 0.1rem; }

  .step-label {
    font-size: 0.82rem; font-weight: 600;
    color: rgba(255,255,255,0.45);
    transition: color 0.35s;
    line-height: 1.3;
  }

  .step-label.active { color: white; }
  .step-label.done { color: rgba(255,255,255,0.7); }

  .step-desc {
    font-size: 0.72rem;
    color: rgba(255,255,255,0.3);
    margin-top: 0.1rem;
    transition: color 0.35s;
  }

  .step-desc.active { color: rgba(255,255,255,0.55); }
  .step-desc.done { color: rgba(255,255,255,0.35); }

  .left-footer {
    font-size: 0.7rem;
    color: rgba(255,255,255,0.35);
    flex-shrink: 0;
    position: relative;
  }

  /* ── RIGHT PANEL ── */
  .wrapper {
    display: flex;
    min-height: 100vh;
    width: 100%;
    background: var(--cream);
  }

  .right-panel {
    flex: 1;
    width: 100%;
    min-height: 100vh;
    margin: 0;
    background: var(--cream);
    display: flex;
    flex-direction: column;
    align-items: stretch;
    justify-content: flex-start;
    padding: 2.5rem;
    overflow-y: auto;
  }

  .survey-body {
    width: 100%;
    max-width: 100%;
    padding: 0;
  }

  .step-panel {
    display: none;
    animation: fadeSlideIn 0.4s ease;
    width: 100%;
    max-width: 100%;
  }

  .step-panel.active { display: block; }

  /* ── STEP PANEL ── */
  .step-panel {
    display: none;
    animation: fadeSlideIn 0.4s ease;
  }

  .step-panel.active { display: block; }

  @keyframes fadeSlideIn {
    from { opacity: 0; transform: translateX(18px); }
    to   { opacity: 1; transform: translateX(0); }
  }

  .step-eyebrow {
    font-size: 0.7rem; font-weight: 600;
    letter-spacing: 0.12em; text-transform: uppercase;
    color: var(--gold); margin-bottom: 0.6rem;
  }

  .step-title {
    font-family: 'Lora', serif;
    font-size: 1.75rem; font-weight: 700;
    color: var(--text-dark); line-height: 1.2;
    margin-bottom: 0.4rem;
  }

  .step-subtitle {
    font-size: 0.88rem; color: var(--text-light);
    line-height: 1.6; margin-bottom: 2rem;
    max-width: 500px;
  }

  /* ── QUESTION BLOCKS ── */
  .q-block { margin-bottom: 1.75rem; }

  .q-label {
    font-size: 0.78rem; font-weight: 600;
    letter-spacing: 0.08em; text-transform: uppercase;
    color: var(--text-mid); margin-bottom: 0.7rem;
    display: flex; align-items: center; gap: 0.5rem;
  }

  .q-label .q-num {
    width: 22px; height: 22px;
    background: var(--green-cta);
    border-radius: 50%;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 0.65rem; color: white; font-weight: 700;
    flex-shrink: 0;
  }

  .q-hint { font-size: 0.75rem; color: var(--text-light); margin-top: -0.35rem; margin-bottom: 0.7rem; }

  /* Choice cards */
  .choice-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
  }

  .choice-grid.cols-3 { grid-template-columns: repeat(3, 1fr); }
  .choice-grid.cols-1 { grid-template-columns: 1fr; }

  .choice-opt { position: relative; cursor: pointer; }

  .choice-opt input {
    position: absolute; opacity: 0; width: 0; height: 0;
  }

  .choice-card {
    border: 1.5px solid var(--border);
    border-radius: 12px;
    padding: 0.9rem 1rem;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    background: var(--white);
    transition: all 0.2s;
    cursor: pointer;
    position: relative;
  }

  .choice-card:hover { border-color: var(--green-accent); background: #f7fbf8; }

  .choice-opt input:checked + .choice-card {
    border-color: var(--green-accent);
    background: #eef7f1;
    box-shadow: 0 0 0 3px rgba(61,122,80,0.1);
  }

  .choice-icon { font-size: 1.4rem; flex-shrink: 0; margin-top: -1px; }

  .choice-body { flex: 1; }
  .choice-title { font-size: 0.88rem; font-weight: 600; color: var(--text-dark); line-height: 1.2; }
  .choice-desc { font-size: 0.75rem; color: var(--text-light); margin-top: 0.2rem; line-height: 1.4; }

  .choice-check {
    position: absolute; top: 0.65rem; right: 0.75rem;
    width: 18px; height: 18px;
    border: 1.5px solid var(--border);
    border-radius: 50%;
    background: white;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.55rem;
    color: transparent;
    transition: all 0.2s;
  }

  .choice-opt input:checked + .choice-card .choice-check {
    background: var(--green-accent);
    border-color: var(--green-accent);
    color: white;
  }

  /* Tag pills (multi-select) */
  .tag-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
  }

  .tag-opt { position: relative; cursor: pointer; }

  .tag-opt input {
    position: absolute; opacity: 0; width: 0; height: 0;
  }

  .tag-pill {
    display: inline-flex; align-items: center; gap: 0.4rem;
    padding: 0.45rem 0.9rem;
    border: 1.5px solid var(--border);
    border-radius: 50px;
    font-size: 0.82rem; font-weight: 500;
    color: var(--text-mid);
    background: var(--white);
    transition: all 0.18s;
    user-select: none;
    cursor: pointer;
  }

  .tag-opt input:checked + .tag-pill {
    border-color: var(--green-accent);
    background: #eef7f1;
    color: var(--green-cta);
    font-weight: 600;
  }

  /* Slider */
  .range-wrap { padding: 0.25rem 0; }

  input[type="range"] {
    -webkit-appearance: none;
    appearance: none;
    width: 100%;
    height: 5px;
    background: var(--sand);
    border-radius: 50px;
    outline: none;
    cursor: pointer;
  }

  input[type="range"]::-webkit-slider-thumb {
    -webkit-appearance: none;
    width: 22px; height: 22px;
    border-radius: 50%;
    background: var(--green-cta);
    border: 3px solid white;
    box-shadow: 0 2px 8px rgba(45,90,61,0.3);
    cursor: pointer;
    transition: transform 0.15s;
  }

  input[type="range"]::-webkit-slider-thumb:hover { transform: scale(1.15); }

  .range-labels {
    display: flex;
    justify-content: space-between;
    margin-top: 0.5rem;
    font-size: 0.72rem;
    color: var(--text-light);
  }

  .range-value-display {
    text-align: center;
    margin-top: 0.5rem;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--green-cta);
  }

  /* Text inputs in survey */
  .survey-input {
    width: 100%;
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 10px;
    padding: 0.75rem 1rem;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.88rem;
    color: var(--text-dark);
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .survey-input:focus {
    border-color: var(--green-accent);
    box-shadow: 0 0 0 3px rgba(61,122,80,0.1);
  }

  .survey-input::placeholder { color: #b8b0a4; }

  textarea.survey-input { resize: vertical; min-height: 90px; line-height: 1.6; }

  /* Scale rating */
  .scale-opts {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
  }

  .scale-opt { position: relative; cursor: pointer; }

  .scale-opt input {
    position: absolute; opacity: 0; width: 0; height: 0;
  }

  .scale-btn {
    width: 44px; height: 44px;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.9rem; font-weight: 600;
    color: var(--text-mid);
    background: var(--white);
    transition: all 0.18s;
    cursor: pointer;
  }

  .scale-opt input:checked + .scale-btn {
    background: var(--green-cta);
    border-color: var(--green-cta);
    color: white;
    box-shadow: 0 3px 10px rgba(45,90,61,0.3);
  }

  /* Divider */
  .q-divider {
    border: none;
    border-top: 1px solid var(--cream-dark);
    margin: 1.75rem 0;
  }

  /* ── NAV BUTTONS ── */
  .nav-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 2.5rem;
    gap: 1rem;
  }

  .btn-back {
    font-family: 'DM Sans', sans-serif;
    font-size: 0.88rem; font-weight: 500;
    color: var(--text-mid);
    background: none;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    padding: 0.7rem 1.5rem;
    cursor: pointer;
    transition: all 0.2s;
    display: flex; align-items: center; gap: 0.4rem;
  }

  .btn-back:hover { border-color: var(--text-mid); color: var(--text-dark); }

  .btn-next {
    font-family: 'DM Sans', sans-serif;
    font-size: 0.9rem; font-weight: 600;
    color: white;
    background: var(--green-cta);
    border: none;
    border-radius: 10px;
    padding: 0.7rem 2rem;
    cursor: pointer;
    transition: all 0.2s;
    display: flex; align-items: center; gap: 0.5rem;
    box-shadow: 0 4px 14px rgba(45,90,61,0.3);
  }

  .btn-next:hover {
    background: #224733;
    box-shadow: 0 6px 20px rgba(45,90,61,0.4);
    transform: translateY(-1px);
  }

  .btn-next:active { transform: translateY(0); }

  .btn-skip {
    font-size: 0.8rem;
    color: var(--text-light);
    background: none; border: none;
    cursor: pointer; font-family: 'DM Sans', sans-serif;
    text-decoration: underline;
    padding: 0;
  }

  .btn-skip:hover { color: var(--text-mid); }

  /* Error message */
  .validation-error {
    padding: 0.75rem 1rem;
    background: #fee2e2;
    border: 1.5px solid #f87171;
    border-radius: 8px;
    color: #991b1b;
    font-size: 0.85rem;
    margin-bottom: 1.5rem;
    display: none;
  }

  .validation-error.show { display: block; }

  /* scrollbar */
  .right-panel::-webkit-scrollbar { width: 5px; }
  .right-panel::-webkit-scrollbar-track { background: transparent; }
  .right-panel::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }

  @media (max-width: 960px) {
    .left-panel { display: none; }
    .survey-body { padding: 1.5rem; }
  }
</style>
<link rel="stylesheet" href="{{ asset('css/button-system.css') }}?v={{ filemtime(public_path('css/button-system.css')) }}">
<link rel="stylesheet" href="{{ asset('css/survey-theme.css') }}?v={{ filemtime(public_path('css/survey-theme.css')) }}">
<link rel="stylesheet" href="{{ asset('css/mobile-responsive.css') }}?v={{ filemtime(public_path('css/mobile-responsive.css')) }}">
</head>
<body>
<div class="wrapper" id="surveyApp">
  <svg class="leaf-deco tl" viewBox="0 0 100 100" width="120" height="120" aria-hidden="true">
      <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.15"/>
      <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.08"/>
  </svg>
  <svg class="leaf-deco br" viewBox="0 0 100 100" width="140" height="140" aria-hidden="true">
      <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.12"/>
      <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.06"/>
  </svg>
  <!-- ── LEFT PANEL ── -->
  <aside class="left-panel">
    <a href="{{ route('about') }}" class="logo" aria-label="Go to About Us page">
      <div class="logo-icon">
        <img src="{{ asset('images/plants/logo.png') }}" alt="GulayGuideAI Logo">
      </div>
      <div class="logo-text">
        <div class="logo-name">GulayGuideAI</div>
        <div class="logo-sub">Philippine Vegetable Companion</div>
      </div>
    </a>

    <div class="left-content">
      <div class="hero-eyebrow">Personalization Survey</div>
      <h1 class="hero-title">Help us grow<br><em>with you.</em></h1>
      <p class="hero-sub">Answer a few questions so GulayGuideAI can tailor plant care advice specifically for your garden.</p>

      <div class="step-list" id="sideSteps">
        <div class="step-item">
          <div class="step-dot active" id="sdot-1">1</div>
          <div class="step-info">
            <div class="step-label active" id="slabel-1">Your Experience</div>
            <div class="step-desc active" id="sdesc-1">How long you've been gardening</div>
          </div>
        </div>
        <div class="step-item">
          <div class="step-dot" id="sdot-2">2</div>
          <div class="step-info">
            <div class="step-label" id="slabel-2">Garden Environment</div>
            <div class="step-desc" id="sdesc-2">Your space, climate, and setup</div>
          </div>
        </div>
        <div class="step-item">
          <div class="step-dot" id="sdot-3">3</div>
          <div class="step-info">
            <div class="step-label" id="slabel-3">Vegetable Category Preferences</div>
            <div class="step-desc" id="sdesc-3">Your preferred vegetable categories</div>
          </div>
        </div>
        <div class="step-item">
          <div class="step-dot" id="sdot-4">4</div>
          <div class="step-info">
            <div class="step-label" id="slabel-4">Challenges</div>
            <div class="step-desc" id="sdesc-4">Problems you face and what you want</div>
          </div>
        </div>
      </div>
    </div>

    <div class="left-footer">© 2026 GulayGuideAI · Privacy & Security</div>
  </aside>

  <!-- ── RIGHT PANEL ── -->
  <main class="right-panel">

    @if(session('success'))
      <div class="alert-success" style="margin-bottom: 1rem; padding: 0.8rem 1rem; border: 1px solid #2cae1f; background: #e8f7ea; color: #1b5b29; border-radius: 8px;">
        {{ session('success') }}
      </div>
    @endif

    <!-- ═══════════════════════════════
         STEP 1 — EXPERIENCE
    ════════════════════════════════ -->
    <div class="survey-body">

      <div class="step-panel active" id="step-1">
        <div class="step-eyebrow">Step 1 of 4</div>
        <h2 class="step-title">Your Gardening Experience 🌱</h2>
        <p class="step-subtitle">We'll use this to match the depth and tone of advice we send you.</p>
        <div class="validation-error" id="error-step-1">⚠️ Please answer all questions to continue.</div>

        <div class="q-block">
          <div class="q-label"><span class="q-num">1</span> How long have you been gardening?</div>
          <div class="choice-grid">
            <label class="choice-opt">
              <input type="radio" name="exp_years" value="new">
              <div class="choice-card">
                <div class="choice-icon">🌰</div>
                <div class="choice-body">
                  <div class="choice-title">Just starting out</div>
                  <div class="choice-desc">Less than 6 months</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="exp_years" value="1yr">
              <div class="choice-card">
                <div class="choice-icon">🌿</div>
                <div class="choice-body">
                  <div class="choice-title">Getting the hang of it</div>
                  <div class="choice-desc">6 months – 2 years</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="exp_years" value="3yr">
              <div class="choice-card">
                <div class="choice-icon">🌳</div>
                <div class="choice-body">
                  <div class="choice-title">Experienced grower</div>
                  <div class="choice-desc">2 – 5 years</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="exp_years" value="5yr">
              <div class="choice-card">
                <div class="choice-icon">🌾</div>
                <div class="choice-body">
                  <div class="choice-title">Veteran gardener</div>
                  <div class="choice-desc">5+ years of growing</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
          </div>
        </div>

        <hr class="q-divider">

        <div class="q-block">
          <div class="q-label"><span class="q-num">2</span> Which best describes your gardening goal?</div>
          <div class="choice-grid cols-1">
            <label class="choice-opt">
              <input type="radio" name="goal_main" value="food">
              <div class="choice-card">
                <div class="choice-icon">🥗</div>
                <div class="choice-body">
                  <div class="choice-title">Grow food for my family</div>
                  <div class="choice-desc">I want a reliable source of fresh vegetables at home</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="goal_main" value="hobby">
              <div class="choice-card">
                <div class="choice-icon">🎋</div>
                <div class="choice-body">
                  <div class="choice-title">Relaxing hobby</div>
                  <div class="choice-desc">Gardening is my way of unwinding and connecting with nature</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="goal_main" value="sell">
              <div class="choice-card">
                <div class="choice-icon">🛒</div>
                <div class="choice-body">
                  <div class="choice-title">Small-scale livelihood</div>
                  <div class="choice-desc">I sell produce or plan to in the future</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="goal_main" value="learn">
              <div class="choice-card">
                <div class="choice-icon">📚</div>
                <div class="choice-body">
                  <div class="choice-title">Learning and experimentation</div>
                  <div class="choice-desc">I enjoy trying new techniques and understanding how plants grow</div>
                </div>
                <div class="choice-check">✓</div>
              </div>
            </label>
          </div>
        </div>

        <div class="nav-row">
          <button class="btn-skip" onclick="skipSurvey()">Skip survey for now</button>
          <button class="btn-next" onclick="goTo(2)">Continue <span>→</span></button>
        </div>
      </div>

      <!-- ═══════════════════════════════
           STEP 2 — ENVIRONMENT
      ════════════════════════════════ -->
      <div class="step-panel" id="step-2">
        <div class="step-eyebrow">Step 2 of 4</div>
        <h2 class="step-title">Your Garden Environment 🏡</h2>
        <p class="step-subtitle">Tell us about your physical growing space so we can give location-aware recommendations.</p>
        <div class="validation-error" id="error-step-2">⚠️ Please answer all questions to continue.</div>

        <div class="q-block">
          <div class="q-label"><span class="q-num">3</span> What type of garden setup do you have?</div>
          <div class="choice-grid">
            <label class="choice-opt">
              <input type="radio" name="setup" value="indoor">
              <div class="choice-card">
                <div class="choice-icon">🪴</div>
                <div class="choice-body"><div class="choice-title">Indoor / Container</div><div class="choice-desc">Pots, windowsills, grow lights</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="setup" value="outdoor">
              <div class="choice-card">
                <div class="choice-icon">🌳</div>
                <div class="choice-body"><div class="choice-title">Outdoor Garden</div><div class="choice-desc">Ground beds, yard, farm plot</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="setup" value="balcony">
              <div class="choice-card">
                <div class="choice-icon">🏠</div>
                <div class="choice-body"><div class="choice-title">Balcony / Rooftop</div><div class="choice-desc">Elevated containers, terrace</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="setup" value="mixed">
              <div class="choice-card">
                <div class="choice-icon">🌱</div>
                <div class="choice-body"><div class="choice-title">Mixed</div><div class="choice-desc">Both indoor and outdoor</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
          </div>
        </div>

        <hr class="q-divider">

        <div class="q-block">
          <div class="q-label"><span class="q-num">4</span> How much sunlight does your garden get daily?</div>
          <div class="choice-grid cols-3">
            <label class="choice-opt">
              <input type="radio" name="sunlight" value="full">
              <div class="choice-card" style="flex-direction:column;align-items:center;text-align:center;gap:0.35rem;padding:0.9rem 0.5rem;">
                <div class="choice-icon">☀️</div>
                <div class="choice-title" style="font-size:0.82rem;">Full Sun</div>
                <div class="choice-desc">6+ hours direct</div>
                <div class="choice-check" style="position:static;margin-top:0.2rem;">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="sunlight" value="partial">
              <div class="choice-card" style="flex-direction:column;align-items:center;text-align:center;gap:0.35rem;padding:0.9rem 0.5rem;">
                <div class="choice-icon">⛅</div>
                <div class="choice-title" style="font-size:0.82rem;">Partial Sun</div>
                <div class="choice-desc">3–6 hours direct</div>
                <div class="choice-check" style="position:static;margin-top:0.2rem;">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="sunlight" value="shade">
              <div class="choice-card" style="flex-direction:column;align-items:center;text-align:center;gap:0.35rem;padding:0.9rem 0.5rem;">
                <div class="choice-icon">🌥️</div>
                <div class="choice-title" style="font-size:0.82rem;">Mostly Shade</div>
                <div class="choice-desc">Under 3 hours</div>
                <div class="choice-check" style="position:static;margin-top:0.2rem;">✓</div>
              </div>
            </label>
          </div>
        </div>

        <hr class="q-divider">

        <div class="q-block">
          <div class="q-label"><span class="q-num">5</span> How often do you currently water your plants?</div>
          <div class="choice-grid">
            <label class="choice-opt">
              <input type="radio" name="watering" value="twice">
              <div class="choice-card">
                <div class="choice-icon">💧</div>
                <div class="choice-body"><div class="choice-title">Twice a day</div><div class="choice-desc">Morning and evening</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="watering" value="daily">
              <div class="choice-card">
                <div class="choice-icon">🪣</div>
                <div class="choice-body"><div class="choice-title">Once a day</div><div class="choice-desc">Daily watering routine</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="watering" value="alt">
              <div class="choice-card">
                <div class="choice-icon">🌦️</div>
                <div class="choice-body"><div class="choice-title">Every other day</div><div class="choice-desc">Alternate day schedule</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
            <label class="choice-opt">
              <input type="radio" name="watering" value="irregular">
              <div class="choice-card">
                <div class="choice-icon">❓</div>
                <div class="choice-body"><div class="choice-title">Irregularly</div><div class="choice-desc">When I remember to</div></div>
                <div class="choice-check">✓</div>
              </div>
            </label>
          </div>
        </div>

        <div class="nav-row">
          <button class="btn-back" onclick="goTo(1)">← Back</button>
          <button class="btn-next" onclick="goTo(3)">Continue <span>→</span></button>
        </div>
      </div>

      <!-- ═══════════════════════════════
           STEP 3 — VEGETABLE CATEGORY PREFERENCES
      ════════════════════════════════ -->
      <div class="step-panel" id="step-3">
        <div class="step-eyebrow">Step 3 of 4</div>
        <h2 class="step-title">Vegetable Category Preferences 🥬</h2>
        <p class="step-subtitle">Choose the vegetable categories you grow or want to grow.</p>
        <div class="validation-error" id="error-step-3">⚠️ Please select at least one vegetable category to continue.</div>

        <div class="q-block">
          <div class="q-label"><span class="q-num">6</span> Which categories do you prefer?</div>
          <div class="q-hint">Select all that apply</div>
          <div class="tag-grid">
            <label class="tag-opt"><input type="checkbox" name="plants" value="leafy"><span class="tag-pill">🥬 Leafy vegetables</span></label>
            <label class="tag-opt"><input type="checkbox" name="plants" value="fruity"><span class="tag-pill">🍓 Fruity vegetables</span></label>
            <label class="tag-opt"><input type="checkbox" name="plants" value="root"><span class="tag-pill">🥕 Root vegetables</span></label>
            <label class="tag-opt"><input type="checkbox" name="plants" value="legumes"><span class="tag-pill">🫘 Legumes &amp; pods</span></label>
            <label class="tag-opt"><input type="checkbox" name="plants" value="herbs_spices"><span class="tag-pill">🌿 Herbs and spices</span></label>
            <label class="tag-opt"><input type="checkbox" name="plants" value="tubers"><span class="tag-pill">🥔 Tubers &amp; starches</span></label>
            <label class="tag-opt"><input type="checkbox" name="plants" value="cabbage"><span class="tag-pill">🥦 Cabbage family</span></label>
          </div>
        </div>

        <div class="nav-row">
          <button class="btn-back" onclick="goTo(2)">← Back</button>
          <button class="btn-next" onclick="goTo(4)">Continue <span>→</span></button>
        </div>
      </div>

      <!-- ═══════════════════════════════
           STEP 4 — CHALLENGES
      ════════════════════════════════ -->
      <div class="step-panel" id="step-4">
        <div class="step-eyebrow">Step 4 of 4</div>
        <h2 class="step-title">Challenges 🎯</h2>
        <p class="step-subtitle">Knowing your pain points helps us give you more targeted, useful advice.</p>
        <div class="validation-error" id="error-step-4">⚠️ Please select at least one challenge to continue.</div>

        <div class="q-block">
          <div class="q-label"><span class="q-num">7</span> What are your biggest gardening challenges?</div>
          <div class="q-hint">Select all that apply</div>
          <div class="tag-grid">
            <label class="tag-opt"><input type="checkbox" name="challenges" value="pests"><span class="tag-pill">🐛 Pest problems</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="diseases"><span class="tag-pill">🍂 Plant diseases</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="watering"><span class="tag-pill">💧 Overwatering / drought</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="heat"><span class="tag-pill">🌡️ Extreme heat</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="rain"><span class="tag-pill">🌧️ Too much rain (typhoons)</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="germination"><span class="tag-pill">🌱 Poor germination</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="soil"><span class="tag-pill">🪲 Soil quality</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="time"><span class="tag-pill">⏰ Not enough time</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="space"><span class="tag-pill">📦 Limited space</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="budget"><span class="tag-pill">💸 Budget constraints</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="knowledge"><span class="tag-pill">📚 Lack of knowledge</span></label>
            <label class="tag-opt"><input type="checkbox" name="challenges" value="yield"><span class="tag-pill">🌾 Low yield / harvest</span></label>
          </div>
        </div>

        <div class="nav-row">
          <button class="btn-back" onclick="goTo(3)">← Back</button>
          <button class="btn-next" onclick="completeSurvey()" style="background: linear-gradient(135deg, #2d5a3d, #3d7a50); padding: 0.7rem 2.2rem;">
            🌱 Submit Survey
          </button>
        </div>

    </div><!-- end survey-body -->

    </div>

  </main>
</div>

<script>
  let currentStep = 1;
  const totalSteps = 4;

  // Validate current step before proceeding
  function validateStep(step) {
    console.log('validateStep called with step=' + step + ', currentStep=' + currentStep);
    // Only validate if moving forward, not backward
    if (step < currentStep) {
      console.log('validateStep: moving backward, skipping validation');
      return true; // Allow going back without validation
    }

    const stepId = 'step-' + currentStep;
    const errorEl = document.getElementById('error-' + stepId);
    let isValid = true;

    if (currentStep === 1) {
      // Step 1: exp_years and goal_main are required
      const expYears = document.querySelector('input[name="exp_years"]:checked');
      const goalMain = document.querySelector('input[name="goal_main"]:checked');
      console.log('Step 1 validation: expYears=' + (expYears ? expYears.value : 'NOT CHECKED') + ', goalMain=' + (goalMain ? goalMain.value : 'NOT CHECKED'));
      if (!expYears || !goalMain) {
        isValid = false;
      }
    } else if (currentStep === 2) {
      // Step 2: setup, sunlight, watering are required
      const setup = document.querySelector('input[name="setup"]:checked');
      const sunlight = document.querySelector('input[name="sunlight"]:checked');
      const watering = document.querySelector('input[name="watering"]:checked');
      console.log('Step 2 validation: setup=' + (setup ? setup.value : 'NOT CHECKED') + ', sunlight=' + (sunlight ? sunlight.value : 'NOT CHECKED') + ', watering=' + (watering ? watering.value : 'NOT CHECKED'));
      if (!setup || !sunlight || !watering) {
        isValid = false;
      }
    } else if (currentStep === 3) {
      // Step 3: at least one plant category must be selected
      const plants = document.querySelectorAll('input[name="plants"]:checked');
      console.log('Step 3 validation: ' + plants.length + ' plants selected');
      if (plants.length === 0) {
        isValid = false;
      }
    } else if (currentStep === 4) {
      // Step 4: at least one challenge must be selected
      const challenges = document.querySelectorAll('input[name="challenges"]:checked');
      console.log('Step 4 validation: ' + challenges.length + ' challenges selected');
      if (challenges.length === 0) {
        isValid = false;
      }
    }

    if (errorEl) {
      errorEl.classList.toggle('show', !isValid);
    }

    console.log('validateStep: isValid=' + isValid);
    return isValid;
  }

  function skipSurvey() {
    console.log('=== skipSurvey() called ===');
    // Skip is only allowed on step 1 (this button is only shown on step 1)
    const skipButton = document.querySelector('.btn-skip');
    window.ActionState?.lock(skipButton, 'Please wait...');
    fetch('/survey/skip', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        'Accept': 'application/json',
      }
    })
    .then(response => {
      console.log('Skip response status:', response.status);
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      console.log('Skip response data:', data);
      if (data.success) {
        console.log('Redirecting to dashboard');
        window.location.href = '{{ route("dashboard") }}';
      } else {
        window.ActionState?.unlock(skipButton);
        console.error('Skip failed:', data);
        appAlert('Error skipping survey: ' + (data.error || 'Unknown error'));
      }
    })
    .catch(error => {
      window.ActionState?.unlock(skipButton);
      console.error('Skip survey error:', error);
      appAlert('Error skipping survey. Please try again.');
    });
  }

  function goTo(step) {
    console.log('=== goTo(' + step + ') called, currentStep=' + currentStep + ' ===');
    // Boundaries
    if (step < 1 || step > totalSteps) {
      console.log('goTo: step out of bounds, returning');
      return;
    }

    // Validate current step before allowing forward movement
    if (!validateStep(step)) {
      console.log('goTo: validation failed for step ' + step);
      return;
    }

    console.log('goTo: validation passed, proceeding to step ' + step);

    // Hide current
    document.getElementById('step-' + currentStep).classList.remove('active');

    // Update sidebar steps
    for (let i = 1; i <= totalSteps; i++) {
      const dot   = document.getElementById('sdot-' + i);
      const label = document.getElementById('slabel-' + i);
      const desc  = document.getElementById('sdesc-' + i);

      dot.classList.remove('active', 'done');
      label.classList.remove('active', 'done');
      desc.classList.remove('active', 'done');

      if (i < step) {
        dot.classList.add('done');
        dot.textContent = '✓';
        label.classList.add('done');
        desc.classList.add('done');
      } else if (i === step) {
        dot.classList.add('active');
        dot.textContent = i;
        label.classList.add('active');
        desc.classList.add('active');
      } else {
        dot.textContent = i;
      }
    }

    // Update progress bar
    const pct = (step / totalSteps) * 100;
    const fill = document.getElementById('progressFill');
    const label = document.getElementById('progressLabel');
    if (fill) {
      fill.style.width = pct + '%';
    }
    if (label) {
      label.textContent = 'Step ' + step + ' of ' + totalSteps;
    }

    currentStep = step;
    document.getElementById('step-' + step).classList.add('active');

    // Scroll to top of right panel
    document.querySelector('.right-panel').scrollTo({ top: 0, behavior: 'smooth' });
    console.log('goTo: successfully moved to step ' + step);
  }

  function completeSurvey() {
    // Validate final step before submitting
    if (!validateStep(5)) { // Use 5 to force validation on step 4
      // Re-validate step 4 to show error
      const errorEl = document.getElementById('error-step-4');
      const challenges = document.querySelectorAll('input[name="challenges"]:checked');
      if (challenges.length === 0 && errorEl) {
        errorEl.classList.add('show');
      }
      return;
    }

    const completeButton = document.querySelector('#step-4 .btn-next');
    window.ActionState?.lock(completeButton, 'Saving...');

    // Collect form data
    const formData = new FormData();
    const inputs = document.querySelectorAll('input:checked, input[type="range"], textarea');

    console.log('Collecting form data...');

    inputs.forEach(input => {
      if (input.type === 'checkbox') {
        // Handle multiple checkboxes with same name as arrays
        formData.append(input.name + '[]', input.value);
      } else if (input.type === 'radio' && input.checked) {
        formData.append(input.name, input.value);
      } else if (input.type === 'range') {
        formData.append(input.name, input.value);
      } else if (input.tagName === 'TEXTAREA') {
        formData.append(input.name, input.value);
      }
    });

    // Submit via AJAX
    fetch('/survey', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        'Accept': 'application/json',
      },
      body: formData
    })
    .then(response => {
      console.log('Survey submission response status:', response.status);
      if (response.status === 401) {
        // Authentication error - redirect to login
        window.location.href = '{{ route("login") }}';
        return null;
      }
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      if (data === null) {
        // This was a 401 error, already handled
        return;
      }
      console.log('Survey submission response data:', data);
      if (data && data.success) {
        // Redirect immediately to dashboard after survey success
        console.log('Survey submission successful, redirecting to dashboard');
        window.location.href = '{{ route("dashboard") }}';
      } else {
        window.ActionState?.unlock(completeButton);
        console.error('Survey submission failed:', data);
        appAlert('Error saving survey: ' + (data?.error || 'Unknown error'));
      }
    })
    .catch(error => {
      window.ActionState?.unlock(completeButton);
      console.error('Survey submission error:', error);
      appAlert('Error submitting survey. Please try again.');
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const retakeMessage = localStorage.getItem('retakeMessage');
    if (retakeMessage) {
      if (typeof toast === 'function') {
        toast(retakeMessage);
      } else {
        appAlert(retakeMessage);
      }
      localStorage.removeItem('retakeMessage');
    }
  });
</script>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span>✅</span> <span id="toastMsg">Success!</span>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
</body>
</html>
