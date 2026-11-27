<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class TaskDueReminderNotification extends Notification
{
    use Queueable;

    public function __construct(protected array $tasks, protected array $channels = ['mail', 'database'])
    {
    }

    public function via($notifiable): array
    {
        return $this->channels;
    }

    public function toMail($notifiable): MailMessage
    {
        $taskCount = count($this->tasks);
        $taskList = collect($this->tasks)->take(5)->map(function ($task) {
            return "{$task['plant_name']}: {$task['task_name']} (due {$task['task_date']})";
        })->implode("\n");

        $restCount = max(0, $taskCount - 5);
        $moreText = $restCount > 0 ? "\n+ {$restCount} more task(s)" : '';

        return (new MailMessage)
            ->subject("Reminder: {$taskCount} plant task(s) are due")
            ->greeting("Hello {$notifiable->name},")
            ->line("You have {$taskCount} plant task(s) that are due today or overdue and still not marked complete.")
            ->line('Please review and update your tasks as soon as possible.')
            ->line('Here are the first few due tasks:')
            ->line($taskList)
            ->line($moreText)
            ->action('View Notifications', url(route('notifications')))
            ->line('These reminders are also saved in your Notifications page.');
    }

    public function toArray($notifiable): array
    {
        return [
            'message' => "You have " . count($this->tasks) . " due plant task(s) that are not marked complete.",
            'task_count' => count($this->tasks),
            'tasks' => $this->tasks,
            'notification_type' => 'task_due_reminder',
        ];
    }
}
