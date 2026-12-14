<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Counselor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'specialization',
        'bio',
        'experience_years',
        'photo',
    ];

    /**
     * Get the user that owns this counselor profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the counseling sessions for this counselor.
     */
    public function counselingSessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CounselingSession::class);
    }

    /** Folder (under public/) the counselor photos are uploaded to. */
    public const PHOTO_DIR = 'uploads/images/counselors';

    /**
     * The counselor's photo, as candidates, admins and the app see it: the
     * one set in the dashboard or on the invitation form, else the account's
     * own picture (e.g. from a Google sign-in), else the default.
     */
    public function getImageUrlAttribute(): string
    {
        if ($this->photo) {
            return asset($this->photo);
        }
        if ($this->user?->image) {
            return $this->user->image_url;
        }

        return asset('backend/image/default.png');
    }
}
