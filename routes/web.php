<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin\PlantController as AdminPlantController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\ScheduleController;
use App\Models\Plant;
use App\Models\SavedScheduleTask;
use App\Services\WeatherService;

// Landing
Route::get('/',        fn() => redirect()->route('about'));
Route::view('/about', 'about')->name('about');

// Guest-only routes
Route::middleware('guest')->group(function () {

    Route::view('/login',           'auth.login')          ->name('login');
    Route::post('/login',           [AuthController::class, 'login']);
    Route::get('/login/otp',        [AuthController::class, 'showOtpForm'])->name('login.otp');
    Route::post('/login/otp',       [AuthController::class, 'verifyOtp'])->name('login.otp.verify');

    Route::view('/register',        'auth.register')       ->name('register');
    Route::post('/register',        [AuthController::class, 'register']);
    Route::get('/email/verify/{id}/{token}', [AuthController::class, 'verifyEmail'])->name('verification.verify');

    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])  ->name('password.email');

    Route::get('/new-password/{token}/{email}', [AuthController::class, 'showNewPassword'])->name('password.reset');
    Route::post('/new-password',        [AuthController::class, 'resetPassword'])    ->name('password.update');
    
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password',        [AuthController::class, 'resetPassword'])    ->name('password.update');

    // OAuth
    Route::get('/auth/google',          [AuthController::class, 'redirectToGoogle'])      ->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
    Route::view('/auth/choose-username', 'auth.choose-username')->name('auth.choose-username');
    Route::post('/auth/save-username', [AuthController::class, 'saveUsernameAndLogin'])->name('auth.save-username');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/plants');
        Route::post('plants/import', [AdminPlantController::class, 'import'])->name('plants.import');
        Route::resource('plants', AdminPlantController::class)->except(['show']);
    });

    Route::get('/dashboard', function () {
        $user = Auth::user();

        $today = Carbon::today();
        $taskQuery = SavedScheduleTask::with('savedSchedule')
            ->whereHas('savedSchedule', fn($query) => $query->where('user_id', $user->id))
            ->where(function ($query) {
                $query->where('is_completed', false)
                      ->orWhereNull('is_completed');
            });

        $dueTodayTasks = (clone $taskQuery)
            ->whereDate('task_date', $today)
            ->orderBy('task_date')
            ->limit(5)
            ->get();

        $dueTodayCount = (clone $taskQuery)
            ->whereDate('task_date', $today)
            ->count();

        $overdueTasks = (clone $taskQuery)
            ->whereDate('task_date', '<', $today)
            ->orderByDesc('task_date')
            ->limit(5)
            ->get();

        $overdueCount = (clone $taskQuery)
            ->whereDate('task_date', '<', $today)
            ->count();

        $upcomingTasks = (clone $taskQuery)
            ->whereDate('task_date', '>', $today)
            ->whereDate('task_date', '<=', $today->copy()->addDays(7))
            ->orderBy('task_date')
            ->limit(5)
            ->get();

        $activePlantCount = $user->savedSchedules()->where('status', 'active')->count();
        $incompleteTaskCount = $taskQuery->count();
        $unreadNotificationsCount = $user->unreadNotifications()->count();
        $recentNotifications = $user->notifications()->orderBy('created_at', 'desc')->limit(4)->get();

        $activeSchedules = $user->savedSchedules()
            ->where('status', 'active')
            ->with(['plant', 'tasks'])
            ->orderByDesc('planted_date')
            ->limit(4)
            ->get()
            ->map(function ($schedule) use ($today) {
                $nextTask = $schedule->tasks()->where(function ($query) {
                        $query->where('is_completed', false)
                              ->orWhereNull('is_completed');
                    })
                    ->whereDate('task_date', '>=', Carbon::today())
                    ->orderBy('task_date')
                    ->first();

                $totalTasks = $schedule->tasks()->count();
                $completedTasks = $schedule->tasks()->where('is_completed', true)->count();

                return [
                    'id' => $schedule->id,
                    'plant_name' => $schedule->plant_name,
                    'next_task' => $nextTask?->task_name,
                    'next_task_date' => $nextTask?->task_date?->toDateString(),
                    'completed_tasks' => $completedTasks,
                    'total_tasks' => $totalTasks,
                    'completion' => $totalTasks ? ($completedTasks / $totalTasks) * 100 : 0,
                ];
            });

        $weatherData = null;
        try {
            $weatherService = new WeatherService();
            $weatherData = $weatherService->getCurrentWeatherByCity($user->city ?? 'Manila');
        } catch (\Exception $e) {
            $weatherData = [
                'city' => $user->city ?? 'Manila',
                'condition' => 'Unknown',
                'temperature' => null,
                'humidity' => null,
                'description' => 'Weather data unavailable right now.',
            ];
        }

        // Get all unique categories from vegetable_plants table
        $allCategories = \DB::table('vegetable_plants')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->toArray();

        // Category usage counts for user's saved plants
        $userCategoryCounts = \DB::table('vegetable_plants')
            ->join('saved_schedules', 'vegetable_plants.id', '=', 'saved_schedules.plant_id')
            ->where('saved_schedules.user_id', $user->id)
            ->select('vegetable_plants.category', \DB::raw('count(*) as cnt'))
            ->groupBy('vegetable_plants.category')
            ->get()
            ->pluck('cnt', 'category')
            ->toArray();

        // Build complete category counts with 0 for missing categories
        $categoryCounts = [];
        foreach ($allCategories as $category) {
            $categoryCounts[$category] = $userCategoryCounts[$category] ?? 0;
        }

        return view('dashboard', compact(
            'activePlantCount',
            'incompleteTaskCount',
            'unreadNotificationsCount',
            'dueTodayCount',
            'overdueCount',
            'dueTodayTasks',
            'overdueTasks',
            'upcomingTasks',
            'activeSchedules',
            'recentNotifications',
            'weatherData'
        ))->with('categoryCounts', $categoryCounts);
    })->name('dashboard');

    // Survey routes
    Route::get('/survey', [\App\Http\Controllers\SurveyController::class, 'show'])->name('survey');
    Route::get('/survey/retake', [\App\Http\Controllers\SurveyController::class, 'retake'])->name('survey.retake');
    Route::post('/survey', [\App\Http\Controllers\SurveyController::class, 'store'])->name('survey.store');
    Route::post('/survey/skip', [\App\Http\Controllers\SurveyController::class, 'skip'])->name('survey.skip');

    // Plant Information
    Route::get('/plant-information', [PlantController::class, 'index'])->name('plant-information');
    Route::get('/my-plants', [PlantController::class, 'myPlants'])->name('my-plants');
    Route::get('/planting-recommendation', [PlantController::class, 'advice'])->name('planting-recommendation');
    Route::get('/planting-history', [ScheduleController::class, 'history'])->name('planting-history');
    Route::get('/planting-history/{scheduleId}', [ScheduleController::class, 'historyDetail'])->name('planting-history.detail');
    Route::redirect('/schedule-history', '/planting-history', 301);
    Route::post('/my-plants/add/{plant}', [PlantController::class, 'addToMyPlants'])->name('my-plants.add');
    Route::post('/my-plants/remove/{plant}', [PlantController::class, 'removeFromMyPlants'])->name('my-plants.remove');
    Route::post('/my-plants/bulk-delete', [PlantController::class, 'bulkDeletePlants'])->name('my-plants.bulk-delete');

    // Schedule API
    Route::post('/api/schedule/generate', [\App\Http\Controllers\ScheduleController::class, 'generateSchedule'])->name('schedule.generate');
    Route::post('/api/schedule/save-completion', [\App\Http\Controllers\ScheduleController::class, 'saveTaskCompletion'])->name('schedule.save-completion');
    Route::post('/api/schedule/save', [\App\Http\Controllers\ScheduleController::class, 'saveSchedule'])->name('schedule.save');
    Route::get('/api/schedule/saved', [\App\Http\Controllers\ScheduleController::class, 'getSavedSchedules'])->name('schedule.saved-list');
    Route::get('/api/schedule/saved/{scheduleId}', [\App\Http\Controllers\ScheduleController::class, 'getSavedScheduleDetail'])->name('schedule.saved-detail');
    Route::patch('/api/schedule/task/{taskId}', [\App\Http\Controllers\ScheduleController::class, 'updateTaskCompletion'])->name('schedule.task-update');
    Route::patch('/api/schedule/saved/{scheduleId}/status', [\App\Http\Controllers\ScheduleController::class, 'updateSavedScheduleStatus'])->name('schedule.status-update');
    Route::patch('/api/schedule/task/{taskId}/note', [\App\Http\Controllers\ScheduleController::class, 'updateTaskNote'])->name('schedule.task-note');
    Route::post('/api/schedule/tasks/bulk-update', [\App\Http\Controllers\ScheduleController::class, 'bulkUpdateTaskCompletion'])->name('schedule.tasks.bulk-update');
    Route::delete('/api/schedule/{scheduleId}', [\App\Http\Controllers\ScheduleController::class, 'deleteSavedSchedule'])->name('schedule.delete');

    // Weather API
    Route::get('/api/weather/current/{city?}', [\App\Http\Controllers\WeatherController::class, 'getCurrentWeather'])->name('weather.current');
    Route::get('/api/weather/coordinates', [\App\Http\Controllers\WeatherController::class, 'getWeatherByCoordinates'])->name('weather.coordinates');
    Route::get('/api/weather/recommendations/{city?}', [\App\Http\Controllers\WeatherController::class, 'getWeatherRecommendations'])->name('weather.recommendations');
    Route::get('/api/weather/user-location', [\App\Http\Controllers\WeatherController::class, 'getUserLocationWeather'])->name('weather.user-location');
    Route::get('/api/weather/philippines-cities', [\App\Http\Controllers\WeatherController::class, 'getPhilippineCities'])->name('weather.cities');
    Route::get('/api/weather/classify', [\App\Http\Controllers\WeatherController::class, 'classifyWeather'])->name('weather.classify');
    Route::get('/api/weather/report/{city?}', [\App\Http\Controllers\WeatherController::class, 'getWeatherReport'])->name('weather.report');
    Route::post('/api/weather/clear-cache', [\App\Http\Controllers\WeatherController::class, 'clearWeatherCache'])->name('weather.clear-cache');

    // My Save Schedule Page
    Route::get('/my-saved-schedule', [\App\Http\Controllers\ScheduleController::class, 'mySchedules'])->name('my-saved-schedule');
    Route::get('/my-saved-schedule/{scheduleId}', [\App\Http\Controllers\ScheduleController::class, 'showScheduleDetail'])->name('schedule.detail');
    Route::get('/my-plants/{plant}/gallery', [\App\Http\Controllers\ScheduleController::class, 'showPlantGallery'])->name('plant-gallery');
    Route::post('/schedule/task/{task}/upload-image', [\App\Http\Controllers\ScheduleController::class, 'uploadTaskImage'])->name('schedule.task.upload-image');
    Route::delete('/schedule/task/{task}/remove-image', [\App\Http\Controllers\ScheduleController::class, 'removeTaskImage'])->name('schedule.task.remove-image');

    // Profile
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/upload-avatar', [\App\Http\Controllers\ProfileController::class, 'uploadAvatar'])->name('upload-avatar');
    Route::get('/account-settings', [\App\Http\Controllers\ProfileController::class, 'settings'])->name('account.settings');
    Route::post('/account-settings', [\App\Http\Controllers\ProfileController::class, 'updateSecurity'])->name('account.settings.update');
    Route::post('/send-mfa-verification-email', [AuthController::class, 'sendMfaVerificationEmail'])->name('send-mfa-verification-email');
    Route::get('/verify-email-otp', [AuthController::class, 'showEmailVerificationForm'])->name('verify-email-otp');
    Route::post('/verify-email-otp', [AuthController::class, 'verifyEmailOtp'])->name('verify-email-otp.verify');
    Route::post('/verify-delete-password', [\App\Http\Controllers\ProfileController::class, 'verifyDeletePassword'])->name('verify-delete-password');
    Route::post('/delete-account', [\App\Http\Controllers\ProfileController::class, 'destroy'])->name('delete-account');

    Route::post('/logout',   [AuthController::class, 'logout'])->name('logout');

    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/mark-read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::delete('/notifications/{notification}', [\App\Http\Controllers\NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
});
