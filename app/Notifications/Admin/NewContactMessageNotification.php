<?php

namespace App\Notifications\Admin;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\Contact\Entities\Contact;

/** The bell of the admin panel: somebody wrote with the "Contact us" form. */
class NewContactMessageNotification extends Notification
{
    use Queueable;

    public function __construct(private Contact $message) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => __('New message from').' '.$this->message->name.': '.$this->message->subject,
            'url' => route('admin.contact-messages.show', $this->message->id),
        ];
    }
}
