@php
    use Illuminate\Http\Request as HttpRequest;
    use Illuminate\Support\Str;

    $fallbackRoute = $fallbackRoute ?? 'admin.plants.index';
    $fallbackLabel = $fallbackLabel ?? 'Plant Data';
    $class = $class ?? 'btn btn-secondary';
    $previousUrl = url()->previous();
    $currentUrl = url()->current();
    $fallbackUrl = route($fallbackRoute);
    $targetUrl = $previousUrl;
    $targetRouteName = null;
    $targetLabel = $fallbackLabel;

    $unsafeRouteNames = [
        'login',
        'login.otp',
        'login.otp.verify',
        'register',
        'password.request',
        'password.reset',
        'password.update',
        'auth.google',
        'auth.choose-username',
        'auth.save-username',
    ];

    $routeLabels = [
        'dashboard' => 'Dashboard',
        'profile' => 'Profile',
        'profile.update' => 'Profile',
        'account.settings' => 'Account Settings',
        'account.settings.update' => 'Account Settings',
        'verify-email-otp' => 'Email Verification',
        'verify-email-otp.verify' => 'Email Verification',
        'admin.dashboard' => 'Admin Dashboard',
        'admin.plants.index' => 'Plant Data',
        'admin.plants.create' => 'Add Plant',
        'admin.plants.edit' => 'Edit Plant',
        'admin.plants.store' => 'Plant Data',
        'admin.plants.update' => 'Plant Data',
        'admin.plants.import' => 'Plant Data',
    ];

    try {
        $previousPath = parse_url($previousUrl, PHP_URL_PATH) ?: '/';
        $previousQuery = parse_url($previousUrl, PHP_URL_QUERY);
        $previousRequest = HttpRequest::create($previousPath . ($previousQuery ? "?{$previousQuery}" : ''), 'GET');
        $targetRouteName = app('router')->getRoutes()->match($previousRequest)->getName();
    } catch (Throwable $e) {
        $targetRouteName = null;
    }

    $previousIsCurrent = rtrim($previousUrl, '/') === rtrim($currentUrl, '/');
    $previousIsAuth = $targetRouteName && in_array($targetRouteName, $unsafeRouteNames, true);
    $previousHost = parse_url($previousUrl, PHP_URL_HOST);
    $previousIsInternal = ! $previousHost || $previousHost === request()->getHost();

    if (! $targetRouteName || $previousIsCurrent || $previousIsAuth || ! $previousIsInternal) {
        $targetUrl = $fallbackUrl;
        $targetRouteName = $fallbackRoute;
        $targetLabel = $fallbackLabel;
    } else {
        $targetLabel = $routeLabels[$targetRouteName] ?? Str::headline(Str::after($targetRouteName, 'admin.'));
    }
@endphp

<a class="{{ $class }}" href="{{ $targetUrl }}">
    <span aria-hidden="true">&larr;</span>
    Back to {{ $targetLabel }}
</a>
