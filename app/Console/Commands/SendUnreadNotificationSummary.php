<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\UnreadNotificationSummary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendUnreadNotificationSummary extends Command
{
    protected $signature = 'notifications:send-unread-summary {--user_id= : Send summary for a specific user}';
    protected $description = 'Send unread notification summary to users';

    public function handle(): int
    {
        try {
            Log::info('Starting unread notification summary command');

            if ($this->option('user_id')) {
                // Send summary for a specific user
                $user = User::findOrFail($this->option('user_id'));
                $unreadCount = $user->unreadNotifications()->count();
                
                if ($unreadCount > 0) {
                    $unreadNotifications = $user->unreadNotifications()->get();
                    $user->notify(new UnreadNotificationSummary($unreadNotifications));
                    $this->info("Sent summary of {$unreadCount} unread notifications to user {$user->name}");
                } else {
                    $this->info("No unread notifications for user {$user->name}");
                }
                return 0;
            }

            // Send summary for all users with unread notifications
            $users = User::all();
            $totalSummariesSent = 0;

            foreach ($users as $user) {
                $unreadCount = $user->unreadNotifications()->count();
                
                if ($unreadCount > 0) {
                    $unreadNotifications = $user->unreadNotifications()->get();
                    $user->notify(new UnreadNotificationSummary($unreadNotifications));
                    $this->info("Sent summary of {$unreadCount} unread notifications to user {$user->name}");
                    $totalSummariesSent++;
                }
            }

            Log::info('Unread notification summaries sent', ['total' => $totalSummariesSent]);
            $this->info("Total summaries sent: {$totalSummariesSent}");

            return 0;
        } catch (\Exception $e) {
            Log::error('Error sending unread notification summaries', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->error("Error: {$e->getMessage()}");
            return 1;
        }
    }
}
