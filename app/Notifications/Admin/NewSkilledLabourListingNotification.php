<?php

namespace App\Notifications\Admin;

use App\Models\SkilledLabour;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Admin panel bell notice: a candidate listed (or changed) themself as a
 * skilled labourer and waits for approval.
 */
class NewSkilledLabourListingNotification extends Notification
{
    use Queueable;

    public function __construct(public SkilledLabour $labor)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'Skilled labour listing waiting for approval: '.$this->labor->name,
            'url' => route('admin-skilled-labour.index', ['added_by' => 'candidate', 'status' => 0]),
        ];
    }
}
