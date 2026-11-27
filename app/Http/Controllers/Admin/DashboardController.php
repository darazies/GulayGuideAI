<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plant;
use App\Models\SavedScheduleTask;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'plantCount' => Plant::count(),
            'userCount' => User::where('role', 'user')->count(),
            'adminCount' => User::where('role', 'admin')->count(),
            'moderationCount' => SavedScheduleTask::where(function ($query) {
                $query->whereNotNull('task_image_path')
                    ->orWhereNotNull('task_image_data')
                    ->orWhere(function ($noteQuery) {
                        $noteQuery->whereNotNull('task_note')->where('task_note', '<>', '');
                    });
            })->count(),
            'recentTasks' => SavedScheduleTask::with(['savedSchedule.user', 'savedSchedule.plant'])
                ->where(function ($query) {
                    $query->whereNotNull('task_image_path')
                        ->orWhereNotNull('task_image_data')
                        ->orWhere(function ($noteQuery) {
                            $noteQuery->whereNotNull('task_note')->where('task_note', '<>', '');
                        });
                })
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
