<?php

use App\Models\Plant;
use App\Models\SavedSchedule;
use App\Models\SavedScheduleTask;
use App\Models\User;
use App\Notifications\TaskDueReminderNotification;
use App\Services\TaskReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function createReminderTask(User $user, string $taskDate, bool $completed = false): SavedScheduleTask
{
    $plant = Plant::create([
        'category' => 'Leafy Vegetables',
        'plant_name' => 'Pechay',
    ]);

    $schedule = SavedSchedule::create([
        'user_id' => $user->id,
        'plant_id' => $plant->id,
        'plant_name' => $plant->plant_name,
        'planted_date' => $taskDate,
        'expected_harvest_date' => Carbon::parse($taskDate)->addDays(30)->toDateString(),
        'schedule_data' => [$taskDate => []],
        'status' => 'active',
    ]);

    return SavedScheduleTask::create([
        'saved_schedule_id' => $schedule->id,
        'task_date' => $taskDate,
        'task_name' => 'Water seedlings',
        'task_type' => 'watering',
        'task_icon' => 'seedling',
        'is_completed' => $completed,
        'completed_at' => $completed ? now() : null,
    ]);
}

test('it creates a due today notification for an incomplete task dated today', function () {
    Carbon::setTestNow('2026-06-24 10:00:00');
    Notification::fake();

    $user = User::factory()->create();
    $task = createReminderTask($user, '2026-06-24');

    $created = app(TaskReminderService::class)->generateTaskNotifications(Carbon::today(), $user->id);

    expect($created)->toBe(1);

    $notification = DB::table('notifications')
        ->where('user_id', $user->id)
        ->where('task_id', $task->id)
        ->where('notification_type', 'due_today')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->title)->toBe('Task due today')
        ->and(json_decode($notification->data, true)['task_date'])->toBe('2026-06-24');

    Notification::assertSentTo(
        $user,
        TaskDueReminderNotification::class,
        fn (TaskDueReminderNotification $notification, array $channels) => $channels === ['mail']
    );

    Carbon::setTestNow();
});

test('it does not notify for completed tasks dated today', function () {
    Carbon::setTestNow('2026-06-24 10:00:00');
    Notification::fake();

    $user = User::factory()->create();
    createReminderTask($user, '2026-06-24', completed: true);

    $created = app(TaskReminderService::class)->generateTaskNotifications(Carbon::today(), $user->id);

    expect($created)->toBe(0)
        ->and(DB::table('notifications')->where('user_id', $user->id)->count())->toBe(0);

    Notification::assertNothingSent();

    Carbon::setTestNow();
});
