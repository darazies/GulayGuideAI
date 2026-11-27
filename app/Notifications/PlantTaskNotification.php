<?php

namespace App\Notifications;

use App\Models\SavedSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class PlantTaskNotification extends Notification
{
    use Queueable;

    public function __construct(protected SavedSchedule $schedule, protected int $taskCount)
    {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $plantName = $this->schedule->plant_name;
        $scheduledOn = $this->schedule->planted_date?->format('F j, Y') ?? 'today';

        return (new MailMessage)
            ->subject("Your {$plantName} plant task schedule is ready")
            ->view('emails.notifications.plant-task-created', [
                'user' => $notifiable,
                'plantName' => $plantName,
                'taskCount' => $this->taskCount,
                'scheduledOn' => $scheduledOn,
                'url' => url(route('notifications')),
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'message' => "Your {$this->schedule->plant_name} schedule was saved with {$this->taskCount} task(s).",
            'schedule_id' => $this->schedule->id,
            'plant_name' => $this->schedule->plant_name,
            'task_count' => $this->taskCount,
            'planted_date' => $this->schedule->planted_date?->toDateString(),
            'expected_harvest_date' => $this->schedule->expected_harvest_date?->toDateString(),
        ];
    }
}
