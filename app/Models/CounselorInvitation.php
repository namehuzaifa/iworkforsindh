<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * An admin's invitation to a counselor. The emailed link carries a random
 * token; only its sha256 hash is stored, so the link cannot be rebuilt
 * from the database.
 */
class CounselorInvitation extends Model
{
    public const DAYS_VALID = 7;

    protected $fillable = ['name', 'email', 'token_hash', 'expires_at', 'accepted_at', 'user_id', 'invited_by'];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Not accepted yet (it may have expired). */
    public function scopePending($query)
    {
        return $query->whereNull('accepted_at');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->accepted_at && ! $this->isExpired();
    }

    /**
     * Give the invitation a new link (the old one stops working) valid for
     * DAYS_VALID days. Returns the token for the link; it is not stored.
     */
    public function renewToken(): string
    {
        $token = Str::random(64);

        $this->forceFill([
            'token_hash' => self::hashToken($token),
            'expires_at' => now()->addDays(self::DAYS_VALID),
        ])->save();

        return $token;
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return self::where('token_hash', self::hashToken($token))->first();
    }

    public function link(string $token): string
    {
        return route('counselor.invitation.show', $token);
    }
}
