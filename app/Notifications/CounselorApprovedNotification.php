<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email to a counselor when admin approves (activates) the account.
 */
class CounselorApprovedNotification extends Notification
{
    use Queueable;

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $appName = config('app.name');

        return (new MailMessage)
            ->subject('Your counselor account is approved')
            ->greeting('Dear '.$notifiable->name.',')
            ->line('Your counselor account on '.$appName.' has been approved.')
            ->line('You can now log in and add your counseling sessions.')
            ->action('Log in', route('login'))
            ->line('Thank you for joining '.$appName.'.');
    }
}
