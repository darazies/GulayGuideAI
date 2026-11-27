<?php

namespace App\Console\Commands;

use App\Services\TaskReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SendDueTaskReminders extends Command
{
    protected $signature = 'task:send-due-reminders {--user_id= : Generate notifications for a specific user} {--date= : Run date in Y-m-d format}';
    protected $description = 'Deprecated alias for task:generate-notifications';

    protected TaskReminderService $taskReminderService;

    public function __construct(TaskReminderService $taskReminderService)
    {
        parent::__construct();
        $this->taskReminderService = $taskReminderService;
    }

    public function handle(): int
    {
        try {
            $date = $this->option('date')
                ? Carbon::createFromFormat('Y-m-d', $this->option('date'))->startOfDay()
                : Carbon::today();
            $userId = $this->option('user_id') ? (int) $this->option('user_id') : null;
            $totalReminders = $this->taskReminderService->generateTaskNotifications($date, $userId);

            Log::info('Task reminder alias command completed', ['total' => $totalReminders]);
            $this->info("Generated {$totalReminders} task notification(s).");

            return 0;
        } catch (\Exception $e) {
            Log::error('Error sending task due reminders', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->error("Error: {$e->getMessage()}");
            return 1;
        }
    }
}
