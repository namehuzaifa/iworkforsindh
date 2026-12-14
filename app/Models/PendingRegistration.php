<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An app sign-up waiting for its emailed code; see Api\RegistrationController.
 */
class PendingRegistration extends Model
{
    protected $guarded = [];

    protected $hidden = ['token', 'data', 'code'];

    protected $casts = [
        'data' => 'encrypted:array',
        'expires_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    /** The sign-up the app's registration_token belongs to, if it has not gone stale. */
    public static function findByToken(?string $token): ?self
    {
        if (! $token) {
            return null;
        }

        return static::where('token', hash('sha256', $token))
            ->where('created_at', '>=', now()->subDay())
            ->first();
    }
}
