<?php

namespace App\Notifications\Counseling;

use App\Models\CounselingBooking;
use Carbon\Carbon;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The emails about a counseling booking (sent by App\Services\Counseling\BookingMailer):
 * booked (to the candidate and to the counselor), cancelled or completed by
 * the counselor (to the candidate), and "your session is today" (to both).
 */
class BookingNotification extends Notification
{
    public const BOOKED_CANDIDATE = 'booked_candidate';

    public const BOOKED_COUNSELOR = 'booked_counselor';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public const REMINDER_CANDIDATE = 'reminder_candidate';

    public const REMINDER_COUNSELOR = 'reminder_counselor';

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
