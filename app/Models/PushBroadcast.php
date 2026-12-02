<?php

namespace App\Models;

use App\Services\Push\PushTopics;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A push the admin sent by hand from Push Notifications, to app users who
 * have alerts on.
 */
class PushBroadcast extends Model
{
    protected $guarded = [];

    /**
     * Broadcast types: label, who receives it (FCM topic) and the audience
     * line shown on the admin screen.
     */
    public const TYPES = [
        'promotion' => [
            'label' => 'Promotion',
            'topic' => PushTopics::ALL,
            'audience' => 'Everyone with alerts on',
        ],
        'awareness' => [
            'label' => 'Awareness',
            'topic' => PushTopics::ALL,
            'audience' => 'Everyone with alerts on',
        ],
        'new_feature' => [
            'label' => 'New feature',
            'topic' => PushTopics::ALL,
            'audience' => 'Everyone with alerts on',
        ],
        'female' => [
            'label' => 'Female specific targeting',
            'topic' => PushTopics::FEMALE,
            'audience' => 'Signed-in women with alerts on',
        ],
        'male' => [
            'label' => 'Male specific targeting',
            'topic' => PushTopics::MALE,
            'audience' => 'Signed-in men with alerts on',
        ],
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type]['label'] ?? $this->type;
    }
}
