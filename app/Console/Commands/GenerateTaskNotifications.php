<?php

namespace App\Console\Commands;

use App\Services\TaskReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class GenerateTaskNotifications extends Command
{
    protected $signature = 'task:generate-notifications {--date= : Run date in Y-m-d format} {--user_id= : Generate notifications for one user}';

    protected $description = 'Generate one-time task reminder notifications for due and overdue stages';

    public function handle(TaskReminderService $taskReminderService): int
    {
        try {
            $date = $this->option('date')
                ? Carbon::createFromFormat('Y-m-d', $this->option('date'))->startOfDay()
                : Carbon::today();

            $userId = $this->option('user_id') ? (int) $this->option('user_id') : null;
            $created = $taskReminderService->generateTaskNotifications($date, $userId);

            $this->info("Generated {$created} task notification(s) for {$date->toDateString()}.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('Task notification generation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->error("Error: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
