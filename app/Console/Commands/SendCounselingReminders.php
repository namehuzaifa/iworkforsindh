<?php

namespace App\Console\Commands;

use App\Models\CounselingBooking;
use App\Services\Counseling\BookingMailer;
use Illuminate\Console\Command;

/**
 * "Your session is today": on the day of a counseling booking, one email to
 * the candidate and one to the counselor. Scheduled every hour through the
 * day (Pakistan time); each booking is reminded once (reminder_sent_at).
 * Bookings made today are left out: their booking email came the same day.
 */
class SendCounselingReminders extends Command
{
    protected $signature = 'counseling:send-reminders
        {--dry-run : List the bookings without sending}';

    protected $description = 'Email the candidate and the counselor on the day of a counseling session';

    public function handle(): int
    {
        $now = now(CounselingBooking::TIMEZONE);
        $bookedBefore = $now->copy()->startOfDay()->timezone(config('app.timezone') ?: 'UTC');

        $bookings = CounselingBooking::query()
            ->whereDate('booking_date', $now->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereNull('reminder_sent_at')
            ->where('end_time', '>', $now->format('H:i:s'))
            ->where('created_at', '<', $bookedBefore)
            ->with('counselingSession.counselor.user', 'candidate.user')
            ->orderBy('start_time')
            ->get();

        $sent = 0;
        foreach ($bookings as $booking) {
            if ($this->option('dry-run')) {
                $this->line("#{$booking->id} {$booking->start_time} ".($booking->counselingSession?->title ?? '-'));

                continue;
            }

            if (BookingMailer::remind($booking)) {
                $booking->forceFill(['reminder_sent_at' => now()])->save();
                $sent++;
            }
        }

        $this->info($this->option('dry-run')
            ? $bookings->count().' booking(s) would be reminded.'
            : "Reminded {$sent} of {$bookings->count()} booking(s).");

        return self::SUCCESS;
    }
}
