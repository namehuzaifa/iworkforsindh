<?php

namespace App\Services\Counseling;

use App\Models\CounselingBooking;
use App\Models\User;
use App\Notifications\Counseling\BookingNotification;
use App\Services\Auth\RegistrationService;
use Illuminate\Support\Facades\Log;

/**
 * Emails about counseling bookings. From a web or app request they are sent
 * after the answer has gone out, so booking stays quick; a mail that fails
 * is logged and never undoes the booking or the status change.
 */
class BookingMailer
{
    /** A candidate booked: details to the candidate and to the counselor. */
    public static function booked(CounselingBooking $booking): void
    {
        self::later(function () use ($booking) {
            self::send(self::candidate($booking), $booking, BookingNotification::BOOKED_CANDIDATE);
            self::send(self::counselor($booking), $booking, BookingNotification::BOOKED_COUNSELOR);
        });
    }

    /** The counselor cancelled or completed a booking: the candidate is told. */
    public static function statusChanged(CounselingBooking $booking): void
    {
        $kind = match ($booking->status) {
            'cancelled' => BookingNotification::CANCELLED,
            'completed' => BookingNotification::COMPLETED,
            default => null,
        };
        if ($kind) {
            self::later(fn () => self::send(self::candidate($booking), $booking, $kind));
        }
    }

    /** One of them did not come: that person is told, and the other gets a confirmation. */
    public static function absent(CounselingBooking $booking): void
    {
        self::later(function () use ($booking) {
            if ($booking->absent_party === CounselingBooking::COUNSELOR) {
                self::send(self::counselor($booking), $booking, BookingNotification::ABSENT_COUNSELOR);
                self::send(self::candidate($booking), $booking, BookingNotification::ABSENT_COUNSELOR_REPORTED);
            } else {
                self::send(self::candidate($booking), $booking, BookingNotification::ABSENT_CANDIDATE);
                self::send(self::counselor($booking), $booking, BookingNotification::ABSENT_CANDIDATE_REPORTED);
            }
        });
    }

    /**
     * "Your session is today" to the candidate and the counselor.
     * Returns whether at least one email went out.
     */
    public static function remind(CounselingBooking $booking): bool
    {
        $toCandidate = self::send(self::candidate($booking), $booking, BookingNotification::REMINDER_CANDIDATE);
        $toCounselor = self::send(self::counselor($booking), $booking, BookingNotification::REMINDER_COUNSELOR);

        return $toCandidate || $toCounselor;
    }

    private static function candidate(CounselingBooking $booking): ?User
    {
        return $booking->candidate?->user;
    }

    private static function counselor(CounselingBooking $booking): ?User
    {
        return $booking->counselingSession?->counselor?->user;
    }

    private static function send(?User $user, CounselingBooking $booking, string $kind): bool
    {
        if (! $user || ! filter_var($user->email, FILTER_VALIDATE_EMAIL) || ! RegistrationService::mailReady()) {
            return false;
        }

        try {
            $user->notify(new BookingNotification($booking, $kind));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Counseling booking email failed', ['booking' => $booking->id, 'kind' => $kind, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** After the response in a web/app request; at once from the command line. */
    private static function later(callable $send): void
    {
        if (app()->runningInConsole()) {
            $send();

            return;
        }

        // terminating callbacks are kept by the app: run this one only once
        $done = false;
        app()->terminating(function () use ($send, &$done) {
            if ($done) {
                return;
            }
            $done = true;

            try {
                $send();
            } catch (\Throwable $e) {
                Log::warning('Counseling booking email failed', ['error' => $e->getMessage()]);
            }
        });
    }
}
