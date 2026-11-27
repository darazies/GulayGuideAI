<?php

namespace App\Services;

use App\Models\SavedScheduleTask;
use App\Models\User;
use App\Notifications\TaskDueReminderNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TaskReminderService
{
    private const STAGE_BY_DAY_OFFSET = [
        7 => 'due_7_days',
        3 => 'due_3_days',
        1 => 'due_1_day',
        0 => 'due_today',
        -1 => 'overdue_1_day',
        -3 => 'overdue_3_days',
        -7 => 'overdue_7_days',
    ];

    public function generateTaskNotifications(?Carbon $runDate = null, ?int $userId = null): int
    {
        $runDate = ($runDate ?: Carbon::today())->copy()->startOfDay();
        $targetDates = collect(array_keys(self::STAGE_BY_DAY_OFFSET))
            ->map(fn (int $offset) => $runDate->copy()->addDays($offset)->toDateString())
            ->all();

        $tasks = SavedScheduleTask::with('savedSchedule')
            ->where(function ($query) {
                $query->where('is_completed', false)
                    ->orWhereNull('is_completed');
            })
            ->where(function ($query) use ($targetDates) {
                foreach ($targetDates as $date) {
                    $query->orWhereDate('task_date', $date);
                }
            })
            ->whereHas('savedSchedule', function ($query) use ($userId) {
                $query->where('status', 'active');

                if ($userId) {
                    $query->where('user_id', $userId);
                }
            })
            ->get();

        $created = 0;
        $emailTasksByUser = [];

        foreach ($tasks as $task) {
            $schedule = $task->savedSchedule;
            if (!$schedule || !$schedule->user_id || !$task->task_date) {
                continue;
            }

            $taskDate = $task->task_date->copy()->startOfDay();
            $dayOffset = (int) $runDate->diffInDays($taskDate, false);
            $notificationType = self::STAGE_BY_DAY_OFFSET[$dayOffset] ?? null;

            if (!$notificationType) {
                continue;
            }

            $payload = $this->buildPayload($task, $notificationType, abs($dayOffset), $runDate);

            try {
                $wasCreated = DB::table('notifications')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $schedule->user_id,
                    'task_id' => $task->id,
                    'notification_type' => $notificationType,
                    'title' => $payload['title'],
                    'message' => $payload['message'],
                    'scheduled_date' => $runDate->toDateString(),
                    'type' => TaskDueReminderNotification::class,
                    'notifiable_type' => User::class,
                    'notifiable_id' => $schedule->user_id,
                    'data' => json_encode($payload),
                    'read_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($wasCreated) {
                    $created += $wasCreated;
                    $emailTasksByUser[$schedule->user_id][] = $payload;
                }
            } catch (\Throwable $e) {
                Log::error('Failed to generate task notification', [
                    'task_id' => $task->id,
                    'user_id' => $schedule->user_id,
                    'notification_type' => $notificationType,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->sendReminderEmails($emailTasksByUser);

        Log::info('Task notification generation complete', [
            'run_date' => $runDate->toDateString(),
            'user_id' => $userId,
            'created' => $created,
        ]);

        return $created;
    }

    public function sendDueTaskRemindersForUser($user): int
    {
        return $this->generateTaskNotifications(Carbon::today(), $user->id);
    }

    private function buildPayload(SavedScheduleTask $task, string $notificationType, int $days, Carbon $runDate): array
    {
        $taskName = $task->task_name ?: 'Planting task';
        $formattedDate = $task->task_date->format('F j, Y');

        if ($notificationType === 'due_today') {
            $title = 'Task due today';
            $message = "Your planting task '{$taskName}' is due today. Please complete it before the end of the day.";
        } elseif (str_starts_with($notificationType, 'overdue_')) {
            $title = $days === 1 ? 'Task 1 day overdue' : "Task {$days} days overdue";
            $dayText = $days === 1 ? '1 day' : "{$days} days";
            $message = "Your planting task '{$taskName}' is now {$dayText} overdue. Complete it as soon as possible.";
        } else {
            $title = $days === 1 ? 'Task due tomorrow' : "Task due in {$days} days";
            $message = "Your planting task '{$taskName}' is due on {$formattedDate}. Complete it on time to keep your plants healthy.";
        }

        return [
            'title' => $title,
            'message' => $message,
            'task_id' => $task->id,
            'task_name' => $taskName,
            'task_date' => $task->task_date->toDateString(),
            'plant_name' => $task->savedSchedule?->plant_name,
            'saved_schedule_id' => $task->saved_schedule_id,
            'notification_type' => $notificationType,
            'scheduled_date' => $runDate->toDateString(),
        ];
    }

    private function sendReminderEmails(array $emailTasksByUser): void
    {
        if (empty($emailTasksByUser)) {
            return;
        }

        $users = User::whereIn('id', array_keys($emailTasksByUser))->get()->keyBy('id');

        foreach ($emailTasksByUser as $userId => $tasks) {
            $user = $users->get($userId);

            if (!$user || empty($tasks)) {
                continue;
            }

            try {
                $user->notify(new TaskDueReminderNotification($tasks, ['mail']));
            } catch (\Throwable $e) {
                Log::error('Failed to email task reminder notification', [
                    'user_id' => $userId,
                    'task_count' => count($tasks),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
