<button id="sidebarToggle" type="button" class="btn-toggle" aria-label="Toggle menu" aria-controls="sidebar" aria-expanded="false" title="Menu" data-testid="sidebar-toggle" onclick="return window.toggleSidebar ? window.toggleSidebar(event) : false;" style="position: fixed !important; bottom: 2rem !important; right: 2rem !important; width: 56px !important; height: 56px !important; z-index: 999999999 !important; cursor: pointer !important; pointer-events: auto !important; display: flex !important; align-items: center !important; justify-content: center !important;"><svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<script>
    (function() {
        var sidebarToggle = document.getElementById('sidebarToggle');
        if (!sidebarToggle) return;
        sidebarToggle.setAttribute('aria-controls', 'sidebar');
        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.onclick = function(event) {
            return window.toggleSidebar ? window.toggleSidebar(event) : false;
        };
    })();
</script>
<link rel="stylesheet" href="{{ asset('css/button-system.css') }}?v={{ filemtime(public_path('css/button-system.css')) }}">
<link rel="stylesheet" href="{{ asset('css/modal-system.css') }}?v={{ filemtime(public_path('css/modal-system.css')) }}">
<link rel="stylesheet" href="{{ asset('css/confirmation-modal.css') }}?v={{ filemtime(public_path('css/confirmation-modal.css')) }}">
<link rel="stylesheet" href="{{ asset('css/action-state.css') }}?v={{ filemtime(public_path('css/action-state.css')) }}">
<link rel="stylesheet" href="{{ asset('css/accessibility-contrast.css') }}?v={{ filemtime(public_path('css/accessibility-contrast.css')) }}">
<link rel="stylesheet" href="{{ asset('css/mobile-responsive.css') }}?v={{ filemtime(public_path('css/mobile-responsive.css')) }}">
<script src="{{ asset('js/action-state.js') }}?v={{ filemtime(public_path('js/action-state.js')) }}" defer></script>
<script src="{{ asset('js/confirmation-modal.js') }}?v={{ filemtime(public_path('js/confirmation-modal.js')) }}" defer></script>

<aside class="left-panel" id="sidebar">
    <div class="sidebar-top">
        <a href="{{ Auth::user()->isAdmin() ? route('admin.plants.index') : route('about') }}" class="brand-logo" aria-label="{{ Auth::user()->isAdmin() ? 'Go to plant dataset' : 'Go to About Us page' }}">
            <div class="brand-icon">
                <img src="{{ asset('images/plants/logo.png') }}" alt="GulayGuideAI Logo">
            </div>
            <div>
                <div class="brand-name">GulayGuideAI</div>
                <div class="brand-tagline">Philippine Vegetable Companion</div>
            </div>
        </a>
    </div>

    <a href="{{ route('profile') }}" class="profile-preview {{ Route::currentRouteName() === 'profile' ? 'active' : '' }}">
        <div class="profile-avatar">
            @if(Auth::user()->avatar)
                <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Profile" class="avatar-img">
            @else
                <div class="avatar-placeholder"><svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></div>
            @endif
        </div>
        <div class="profile-info">
            <div class="profile-name">{{ Auth::user()->name }}</div>
            <div class="profile-email">{{ Auth::user()->email }}</div>
        </div>
    </a>

    <nav class="nav-menu">
        @if(Auth::user()->isAdmin())
            <a href="{{ route('admin.plants.index') }}" class="nav-link {{ Route::is('admin.plants.*') ? 'active' : '' }}">
                <x-nav-icon name="database" />
                <span class="nav-text">Plant Dataset</span>
            </a>
            <a href="{{ route('account.settings') }}" class="nav-link {{ Route::is('account.settings*') || Route::is('verify-email-otp*') ? 'active' : '' }}">
                <x-nav-icon name="settings" />
                <span class="nav-text">Account Settings</span>
            </a>
        @else
        @php $unreadCount = Auth::user()->unreadNotifications()->count(); @endphp

        <a href="{{ route('dashboard') }}" class="nav-link {{ Route::currentRouteName() === 'dashboard' ? 'active' : '' }}">
            <x-nav-icon name="dashboard" />
            <span class="nav-text">Dashboard</span>
        </a>
        
        <a href="{{ route('notifications') }}" class="nav-link {{ Route::is('notifications*') ? 'active' : '' }}">
            <x-nav-icon name="bell" />
            <span class="nav-text">Notifications</span>
            @if($unreadCount > 0)
                <span class="nav-badge">{{ $unreadCount }}</span>
            @endif
        </a>

        <a href="{{ route('plant-information') }}" class="nav-link {{ Route::currentRouteName() === 'plant-information' ? 'active' : '' }}">
            <x-nav-icon name="leaf" />
            <span class="nav-text">Plant Catalog</span>
        </a>
        
        <a href="{{ route('my-plants') }}" class="nav-link {{ Route::currentRouteName() === 'my-plants' ? 'active' : '' }}">
            <x-nav-icon name="plant" />
            <span class="nav-text">My Plants</span>
        </a>

        <a href="{{ route('planting-recommendation') }}" class="nav-link {{ Route::currentRouteName() === 'planting-recommendation' ? 'active' : '' }}">
            <x-nav-icon name="sparkles" />
            <span class="nav-text">Planting Recommendation</span>
        </a>

        <a href="{{ route('my-saved-schedule') }}" class="nav-link {{ Route::currentRouteName() === 'my-saved-schedule' ? 'active' : '' }}">
            <x-nav-icon name="calendar" />
            <span class="nav-text">My Saved Schedules</span>
        </a>
        
        <a href="{{ route('planting-history') }}" class="nav-link {{ Route::currentRouteName() === 'planting-history' ? 'active' : '' }}">
            <x-nav-icon name="history" />
            <span class="nav-text">Planting Task History</span>
        </a>
        @endif

    </nav>

    <div class="sidebar-footer">
        <form id="logoutForm" method="POST" action="{{ route('logout') }}" style="width: 100%;">
            @csrf
            <button type="button" class="btn-logout" id="logoutBtn" onclick="openLogoutConfirmModal()">
                <x-nav-icon name="logout" />
                <span class="nav-text">Logout</span>
            </button>
        </form>

        <div class="left-footer">© {{ date('Y') }} GulayGuideAI · Privacy & Security</div>
    </div>
</aside>

@php
    $mobileUnreadCount = Auth::user()->isAdmin() ? 0 : Auth::user()->unreadNotifications()->count();
@endphp

<nav class="mobile-bottom-nav" aria-label="Mobile primary navigation">
    @if(Auth::user()->isAdmin())
        <a href="{{ route('admin.plants.index') }}" class="mobile-bottom-nav-link {{ Route::is('admin.plants.*') ? 'active' : '' }}">
            <x-nav-icon name="database" />
            <span>Dataset</span>
        </a>
        <a href="{{ route('profile') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'profile' ? 'active' : '' }}">
            <x-nav-icon name="user" />
            <span>Profile</span>
        </a>
        <a href="{{ route('account.settings') }}" class="mobile-bottom-nav-link {{ Route::is('account.settings*') || Route::is('verify-email-otp*') ? 'active' : '' }}">
            <x-nav-icon name="settings" />
            <span>Settings</span>
        </a>
    @else
        <a href="{{ route('dashboard') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'dashboard' ? 'active' : '' }}">
            <x-nav-icon name="dashboard" />
            <span>Home</span>
        </a>
        <a href="{{ route('notifications') }}" class="mobile-bottom-nav-link {{ Route::is('notifications*') ? 'active' : '' }}">
            <x-nav-icon name="bell" />
            <span>Alerts</span>
            @if($mobileUnreadCount > 0)
                <span class="mobile-bottom-nav-badge">{{ $mobileUnreadCount }}</span>
            @endif
        </a>
        <a href="{{ route('plant-information') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'plant-information' ? 'active' : '' }}">
            <x-nav-icon name="leaf" />
            <span>Catalog</span>
        </a>
        <a href="{{ route('my-plants') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'my-plants' ? 'active' : '' }}">
            <x-nav-icon name="plant" />
            <span>Plants</span>
        </a>
        <a href="{{ route('planting-recommendation') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'planting-recommendation' ? 'active' : '' }}">
            <x-nav-icon name="sparkles" />
            <span>Suggest</span>
        </a>
        <a href="{{ route('my-saved-schedule') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'my-saved-schedule' ? 'active' : '' }}">
            <x-nav-icon name="calendar" />
            <span>Schedule</span>
        </a>
        <a href="{{ route('planting-history') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'planting-history' ? 'active' : '' }}">
            <x-nav-icon name="history" />
            <span>History</span>
        </a>
        <a href="{{ route('profile') }}" class="mobile-bottom-nav-link {{ Route::currentRouteName() === 'profile' ? 'active' : '' }}">
            <x-nav-icon name="user" />
            <span>Profile</span>
        </a>
    @endif
    <button type="button" class="mobile-bottom-nav-link mobile-bottom-nav-button" onclick="openLogoutConfirmModal()">
        <x-nav-icon name="logout" />
        <span>Logout</span>
    </button>
</nav>

<script>
    function openLogoutConfirmModal() {
        if (!window.ConfirmationModal) return;
        window.ConfirmationModal.confirm({
            title: 'Confirm Logout',
            message: 'Are you sure you want to log out?',
            description: 'You will need to sign in again to access the system.',
            confirmButtonText: 'Logout',
            cancelButtonText: 'Cancel',
            confirmButtonVariant: 'danger',
            onConfirm: submitLogoutConfirm
        });
    }

    function closeLogoutConfirmModal(event) {
        event?.preventDefault?.();
    }

    function submitLogoutConfirm() {
        var form = document.getElementById('logoutForm');
        if (form) {
            form.submit();
        }
    }
</script>
