<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Collection;

class UnreadNotificationSummary extends Notification
{
    use Queueable;

    public function __construct(protected Collection $notifications)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $notificationCount = $this->notifications->count();
        $notificationLines = $this->notifications->take(5)->map(function ($notification) {
            $sentAt = optional($notification->created_at)->format('F j, Y g:i A');
            return "- {$notification->data['message']} ({$sentAt})";
        })->implode("\n");

        $moreText = $notificationCount > 5
            ? "\n+ " . ($notificationCount - 5) . " more notification(s)"
            : '';

        return (new MailMessage)
            ->subject("You have {$notificationCount} unread notification(s)")
            ->greeting("Hello {$notifiable->name},")
            ->line("You currently have {$notificationCount} unread notification(s) in your GulayGuideAI account.")
            ->line('Here are your most recent notifications:')
            ->line($notificationLines)
            ->line($moreText)
            ->action('View Notifications', url(route('notifications')))
            ->line('Check your Notifications page to keep your plant tasks up to date.');
    }
}
