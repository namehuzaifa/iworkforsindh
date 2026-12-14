<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounselingBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'counseling_session_id',
        'candidate_id',
        'booking_date',
        'start_time',
        'end_time',
        'status',
        'notes',
        'reminder_sent_at',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'reminder_sent_at' => 'datetime',
    ];

    /**
     * Get the counseling session
     */
    public function counselingSession(): BelongsTo
    {
        return $this->belongsTo(CounselingSession::class);
    }

    /**
     * Get the candidate who booked
     */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    /**
     * Get the review for this booking
     */
    public function review()
    {
        return $this->hasOne(CounselingReview::class);
    }

    /**
     * Scope: upcoming bookings
     */
    public function scopeUpcoming($query)
    {
        return $query->where('booking_date', '>=', now()->format('Y-m-d'))
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('booking_date')
            ->orderBy('start_time');
    }

    /**
     * Booking dates and times are Pakistan time.
     */
    public const TIMEZONE = 'Asia/Karachi';

    /**
     * Status for admin screens: a pending/confirmed booking is "upcoming"
     * until its end time, then "expired" (the time passed and nobody marked
     * it completed). Completed and cancelled stay as they are.
     */
    public const DISPLAY_STATUSES = [
        'upcoming' => 'Pending / Upcoming',
        'expired' => 'Expired',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    /**
     * Scope: pending/confirmed bookings whose end time has not passed yet.
     */
    public function scopeYetToHappen($query)
    {
        $now = now(self::TIMEZONE);
        $today = $now->toDateString();
        $time = $now->format('H:i:s');

        return $query->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($q) use ($today, $time) {
                $q->where('booking_date', '>', $today)
                    ->orWhere(function ($q2) use ($today, $time) {
                        $q2->where('booking_date', $today)->where('end_time', '>', $time);
                    });
            });
    }

    /**
     * Scope: pending/confirmed bookings whose end time has passed.
     */
    public function scopeExpired($query)
    {
        $now = now(self::TIMEZONE);
        $today = $now->toDateString();
        $time = $now->format('H:i:s');

        return $query->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($q) use ($today, $time) {
                $q->where('booking_date', '<', $today)
                    ->orWhere(function ($q2) use ($today, $time) {
                        $q2->where('booking_date', $today)->where('end_time', '<=', $time);
                    });
            });
    }

    /**
     * Scope: one of the DISPLAY_STATUSES keys.
     */
    public function scopeDisplayStatus($query, string $status)
    {
        return match ($status) {
            'upcoming' => $query->yetToHappen(),
            'expired' => $query->expired(),
            'completed', 'cancelled' => $query->where('status', $status),
            default => $query,
        };
    }

    /**
     * upcoming / expired / completed / cancelled (see DISPLAY_STATUSES).
     */
    public function getDisplayStatusAttribute(): string
    {
        if (in_array($this->status, ['completed', 'cancelled'], true)) {
            return $this->status;
        }

        $end = \Carbon\Carbon::parse($this->booking_date->toDateString().' '.$this->end_time, self::TIMEZONE);

        return $end->isPast() ? 'expired' : 'upcoming';
    }

    /**
     * Scope: past bookings
     */
    public function scopePast($query)
    {
        return $query->where(function ($q) {
            $q->where('booking_date', '<', now()->format('Y-m-d'))
                ->orWhereIn('status', ['cancelled', 'completed']);
        })->orderByDesc('booking_date');
    }
}
