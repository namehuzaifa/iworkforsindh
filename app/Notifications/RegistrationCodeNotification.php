<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The 6-digit code someone signing up types in to prove the email address
 * is theirs. The account is only created after that.
 */
class RegistrationCodeNotification extends Notification
{
    use Queueable;

    public function __construct(private string $name, private string $code, private int $minutes)
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $appName = config('app.name');

        return (new MailMessage)
            ->subject($this->code.' is your '.$appName.' verification code')
            ->greeting('Dear '.$this->name.',')
            ->line('Use this code to verify your email address and finish creating your '.$appName.' account:')
            ->line('**'.$this->code.'**')
            ->line('The code works for '.$this->minutes.' minutes. If you did not try to sign up, you can ignore this email.');
    }
}
