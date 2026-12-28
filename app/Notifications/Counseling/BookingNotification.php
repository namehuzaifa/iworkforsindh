<?php

namespace App\Notifications\Counseling;

use App\Models\CounselingBooking;
use Carbon\Carbon;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The emails about a counseling booking (sent by App\Services\Counseling\BookingMailer):
 * booked (to the candidate and to the counselor), cancelled or completed by
 * the counselor (to the candidate), "your session is today" (to both), and
 * someone did not come (to the one who was absent and the one who said so).
 */
class BookingNotification extends Notification
{
    public const BOOKED_CANDIDATE = 'booked_candidate';

    public const BOOKED_COUNSELOR = 'booked_counselor';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public const REMINDER_CANDIDATE = 'reminder_candidate';

    public const REMINDER_COUNSELOR = 'reminder_counselor';

    /** To the counselor: the candidate says you did not come. */
    public const ABSENT_COUNSELOR = 'absent_counselor';

    /** To the candidate who said so. */
    public const ABSENT_COUNSELOR_REPORTED = 'absent_counselor_reported';

    /** To the candidate: the counselor says you did not come. */
    public const ABSENT_CANDIDATE = 'absent_candidate';

    /** To the counselor who said so. */
    public const ABSENT_CANDIDATE_REPORTED = 'absent_candidate_reported';

    public function __construct(public CounselingBooking $booking, public string $kind)
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $booking = $this->booking;
        $session = $booking->counselingSession;
        $counselor = $this->text($session?->counselor?->user?->name ?? 'your counselor');
        $candidate = $this->text($booking->candidate?->user?->name ?? 'A candidate');
        $title = $this->text($session?->title ?? 'Counseling session');
        $when = $this->day().', '.$this->time();

        $mail = (new MailMessage)->greeting('Dear '.$this->text($notifiable->name ?? '').',');

        switch ($this->kind) {
            case self::BOOKED_COUNSELOR:
                $mail->subject('New booking: '.$session?->title.' on '.$this->day())
                    ->line($candidate.' booked your session.');
                $this->details($mail, true);
                $this->zoom($mail);

                return $mail->action('View bookings', route('counselor.counseling.all-bookings'))
                    ->line('You will get a reminder on the day of the session.');

            case self::CANCELLED:
                return $mail->subject('Your counseling session was cancelled: '.$session?->title)
                    ->line('Your booking for **'.$title.'** on '.$when.' was cancelled by '.$counselor.'.')
                    ->line('You can book another time or another counselor.')
                    ->action('Find a session', route('counseling.sessions'));

            case self::COMPLETED:
                return $mail->subject('Your counseling session is complete: '.$session?->title)
                    ->line($counselor.' marked your session **'.$title.'** on '.$when.' as complete.')
                    ->line('We hope it helped. You can leave a review for the counselor from your bookings.')
                    ->action('Leave a review', route('candidate.counseling.bookings'));

            case self::ABSENT_COUNSELOR:
                return $mail->subject('You were marked absent: '.$session?->title.' on '.$this->day())
                    ->line($candidate.' told us that you did not come to your session **'.$title.'** on '.$when.', so it is marked as **Counselor absent**.')
                    ->line('If you were there, open your bookings and choose "I was there". The admin will see your answer.')
                    ->action('View bookings', route('counselor.counseling.all-bookings'))
                    ->line('If you cannot take a session, please cancel it before it starts so the candidate is told.');

            case self::ABSENT_COUNSELOR_REPORTED:
                return $mail->subject('Counselor absent: '.$session?->title.' on '.$this->day())
                    ->line('We are sorry that '.$counselor.' did not come to your session **'.$title.'** on '.$when.'. It is marked as **Counselor absent**, and the counselor has been told.')
                    ->line('You can leave a review for the counselor from your bookings, and book another time or another counselor.')
                    ->action('View my bookings', route('candidate.counseling.bookings'));

            case self::ABSENT_CANDIDATE:
                return $mail->subject('You were marked absent: '.$session?->title.' on '.$this->day())
                    ->line($counselor.' told us that you did not come to your session **'.$title.'** on '.$when.', so it is marked as **Candidate absent**.')
                    ->line('If you were there, open your bookings and choose "I was there". The admin will see your answer.')
                    ->action('View my bookings', route('candidate.counseling.bookings'))
                    ->line('You can book another time. If you cannot come, please cancel before the session starts.');

            case self::ABSENT_CANDIDATE_REPORTED:
                return $mail->subject('Candidate absent: '.($booking->candidate?->user?->name ?? 'a candidate').' on '.$this->day())
                    ->line('Your session **'.$title.'** on '.$when.' is marked as **Candidate absent**. '.$candidate.' has been told.')
                    ->action('View bookings', route('counselor.counseling.all-bookings'));

            case self::REMINDER_CANDIDATE:
                $mail->subject('Today: your counseling session at '.$this->start())
                    ->line('Your session with '.$counselor.' is today.');
                $this->details($mail, false);
                $this->zoom($mail, true);

                return $mail->line('Please join on time.');

            case self::REMINDER_COUNSELOR:
                $mail->subject('Today: '.($booking->candidate?->user?->name ?? 'a candidate').' at '.$this->start().' ('.$session?->title.')')
                    ->line('You have a session with '.$candidate.' today.');
                $this->details($mail, true);
                $this->zoom($mail, true);

                return $mail->action('View bookings', route('counselor.counseling.all-bookings'));

            case self::BOOKED_CANDIDATE:
            default:
                $mail->subject('Your counseling session is booked: '.$session?->title)
                    ->line('Your session with '.$counselor.' is booked.');
                $this->details($mail, false);
                $this->zoom($mail);

                return $mail->action('View my bookings', route('candidate.counseling.bookings'))
                    ->line('You will get a reminder on the day of the session.');
        }
    }

    /** Session, date, time and fee; for the counselor also who booked. */
    private function details(MailMessage $mail, bool $forCounselor): void
    {
        $booking = $this->booking;
        $session = $booking->counselingSession;

        $mail->line('**Session:** '.$this->text($session?->title ?? '-'));
        if ($forCounselor) {
            $user = $booking->candidate?->user;
            $mail->line('**Candidate:** '.$this->text($user?->name ?? '-'));
            if ($user?->email) {
                $mail->line('**Email:** '.$this->text($user->email));
            }
            if ($user?->phone) {
                $mail->line('**Mobile:** '.$this->text(\App\Support\PakistanId::formatPhone($user->phone)));
            }
        } else {
            $mail->line('**Counselor:** '.$this->text($session?->counselor?->user?->name ?? '-'));
        }
        $mail->line('**Date:** '.$this->day())
            ->line('**Time:** '.$this->time())
            ->line('**Fee:** '.(($session?->fee ?? 0) > 0 ? 'Rs. '.number_format($session->fee, 0) : 'Free'));
        if (filled($booking->notes)) {
            $mail->line(($forCounselor ? '**Notes from the candidate:** ' : '**Your notes:** ').$this->text($booking->notes));
        }
    }

    /** The Zoom meeting; with $button the link is the email's button. */
    private function zoom(MailMessage $mail, bool $button = false): void
    {
        $session = $this->booking->counselingSession;
        $link = (string) $session?->zoom_link;
        $isUrl = (bool) filter_var($link, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $link);

        if ($isUrl && ! $button) {
            $mail->line('**Zoom link:** '.$link);
        }
        if (filled($session?->zoom_meeting_id)) {
            $mail->line('**Meeting ID:** '.$this->text($session->zoom_meeting_id));
        }
        if (filled($session?->zoom_passcode)) {
            $mail->line('**Passcode:** '.$this->text($session->zoom_passcode));
        }
        if ($isUrl && $button) {
            $mail->action('Join on Zoom', $link);
        }
    }

    /** e.g. Monday, 15 December 2026 */
    private function day(): string
    {
        return $this->booking->booking_date?->format('l, j F Y') ?? '-';
    }

    /** e.g. 04:00 PM */
    private function start(): string
    {
        return Carbon::parse($this->booking->start_time)->format('h:i A');
    }

    /** e.g. 04:00 PM to 04:30 PM (Pakistan time) */
    private function time(): string
    {
        return $this->start().' to '.Carbon::parse($this->booking->end_time)->format('h:i A').' (Pakistan time)';
    }

    /** Text people typed, shown as text: no links or formatting slipped in through Markdown. */
    private function text(?string $value): string
    {
        return preg_replace('/([\\\\`*_\[\]<>])/', '\\\\$1', trim((string) $value));
    }
}
