<?php

namespace App\Services\Counseling;

use App\Models\CounselingBooking;

/**
 * Who did not come to a counseling session. The counselor and the candidate
 * each say it about the other (CounselingBooking::canReportAbsent()); both
 * are emailed, and the one reported can answer "I was there", which marks
 * the booking as disputed for the admin.
 */
class SessionAttendance
{
    /** Save that $party (CounselingBooking::COUNSELOR / CANDIDATE) did not come. */
    public static function reportAbsent(CounselingBooking $booking, string $party): bool
    {
        if (! $booking->canReportAbsent($party)) {
            return false;
        }

        // on the row as it is now: when both press at once, or one presses
        // twice, only the first counts and only one pair of emails goes out
        $saved = CounselingBooking::whereKey($booking->id)->where('status', $booking->status)->update([
            'status' => 'absent',
            'absent_party' => $party,
            'absent_reported_at' => now(),
            'absent_disputed_at' => null,
        ]);

        if (! $saved) {
            return false;
        }

        BookingMailer::absent($booking->refresh());

        return true;
    }

    /** $party was reported absent and says they were there. */
    public static function dispute(CounselingBooking $booking, string $party): bool
    {
        return $booking->canDisputeAbsence($party)
            && $booking->update(['absent_disputed_at' => now()]);
    }
}
