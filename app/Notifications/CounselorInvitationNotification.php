<?php

namespace App\Notifications;

use App\Models\CounselorInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email to a person an admin invited as a counselor: a link to set up the
 * account. Sent to the email address (they have no account yet).
 */
class CounselorInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(private CounselorInvitation $invitation, private string $token)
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
            ->subject('You are invited to be a counselor on '.$appName)
            ->greeting('Dear '.$this->invitation->name.',')
            ->line('You have been invited to join '.$appName.' as a counselor.')
            ->line('Open the link below to set up your account: your phone number, CNIC, password and counselor profile. After that you can add your counseling sessions.')
            ->action('Set up my account', $this->invitation->link($this->token))
            ->line('This link works until '.$this->invitation->expires_at->format('j M Y').'. If it has expired, ask us to send a new one.');
    }
}
