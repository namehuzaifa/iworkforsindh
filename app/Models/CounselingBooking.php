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
        'absent_party',
        'absent_reported_at',
        'absent_disputed_at',
        'notes',
        'reminder_sent_at',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'reminder_sent_at' => 'datetime',
        'absent_reported_at' => 'datetime',
        'absent_disputed_at' => 'datetime',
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

    /** absent_party: who did not come to the session, as the other one says. */
    public const COUNSELOR = 'counselor';

    public const CANDIDATE = 'candidate';

    /** The other one gets this long to join before they can be called absent. */
    public const ABSENT_AFTER_MINUTES = 10;

    /** When the session starts, Pakistan time. */
    public function startsAt(): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($this->booking_date->toDateString().' '.$this->start_time, self::TIMEZONE);
    }

    /**
     * Whether it can still be cancelled or moved: not after it has started,
     * or someone who did not come could make the booking disappear.
     */
    public function canBeChanged(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true) && $this->startsAt()->isFuture();
    }

    /**
     * Whether $party can be reported absent now. The candidate can still say
     * so when the counselor marked the session completed (not after a review
     * of it); a counselor who marked it completed cannot.
     */
    public function canReportAbsent(string $party): bool
    {
        $open = in_array($this->status, ['pending', 'confirmed'], true)
            || ($party === self::COUNSELOR && $this->status === 'completed' && ! $this->review);

        return $open && $this->reportAbsentFrom()->isPast();
    }

    /** From when the other one can be reported absent, Pakistan time. */
    public function reportAbsentFrom(): \Carbon\Carbon
    {
        return $this->startsAt()->addMinutes(self::ABSENT_AFTER_MINUTES);
    }

    /** Whether $party was reported absent and has not answered yet. */
    public function canDisputeAbsence(string $party): bool
    {
        return $this->status === 'absent' && $this->absent_party === $party && ! $this->absent_disputed_at;
    }

    /** The candidate reviews a session that took place, or whose counselor did not come. */
    public function canBeReviewed(): bool
    {
        return ! $this->review
            && ($this->status === 'completed' || ($this->status === 'absent' && $this->absent_party === self::COUNSELOR));
    }

    /**
     * Status for admin screens: a pending/confirmed booking is "upcoming"
     * until its end time, then "expired" (the time passed and nobody marked
     * it completed). Completed and cancelled stay as they are; absent is
     * split by who did not come, and "disputed" once they say they did.
     */
    public const DISPLAY_STATUSES = [
        'upcoming' => 'Pending / Upcoming',
        'expired' => 'Expired',
        'completed' => 'Completed',
        'counselor_absent' => 'Counselor absent',
        'candidate_absent' => 'Candidate absent',
        'disputed' => 'Disputed',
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
            'counselor_absent' => $query->where('status', 'absent')->where('absent_party', self::COUNSELOR)->whereNull('absent_disputed_at'),
            'candidate_absent' => $query->where('status', 'absent')->where('absent_party', self::CANDIDATE)->whereNull('absent_disputed_at'),
            'disputed' => $query->where('status', 'absent')->whereNotNull('absent_disputed_at'),
            default => $query,
        };
    }

    /**
     * One of the DISPLAY_STATUSES keys.
     */
    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === 'absent') {
            return $this->absent_disputed_at ? 'disputed' : $this->absent_party.'_absent';
        }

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
                ->orWhereIn('status', ['cancelled', 'completed', 'absent']);
        })->orderByDesc('booking_date');
    }
}
