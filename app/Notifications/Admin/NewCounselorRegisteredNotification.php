<?php

namespace App\Notifications\Admin;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Admin panel bell notice: a new counselor signed up and waits for approval.
 */
class NewCounselorRegisteredNotification extends Notification
{
    use Queueable;

    public function __construct(public User $user)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'New counselor waiting for approval: '.$this->user->name,
            'url' => route('admin.counselors.index', ['status' => 0]),
        ];
    }
}
