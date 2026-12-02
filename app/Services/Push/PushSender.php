<?php

namespace App\Services\Push;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Sends FCM HTTP v1 messages to the iwork4sindh app's Firebase project.
 *
 * Every push the server sends goes through here, so the channel, sound and
 * the validate-only switch (config/job_push.php) are the same for all of them.
 */
class PushSender
{
    /** The only notification channel the app creates. */
    public const CHANNEL = 'job_alerts';

    /**
     * Build one FCM "message" object.
     *
     * @param  array  $target  ['topic' => 'alerts_all'] or ['condition' => "'a' in topics || 'b' in topics"]
     * @param  array  $data  extra keys for the app; every value is sent as a string
     */
    public static function message(array $target, string $title, string $body, array $data = []): array
    {
        $message = $target + [
            'notification' => ['title' => $title, 'body' => $body],
        ];

        if ($data) {
            $message['data'] = array_map(fn ($v) => (string) $v, $data);
        }

        return $message + [
            'android' => [
                'priority' => 'high',
                'notification' => ['channel_id' => self::CHANNEL],
            ],
            'apns' => [
                'payload' => ['aps' => ['sound' => 'default']],
            ],
        ];
    }

    public static function enabled(): bool
    {
        return (bool) config('job_push.enabled');
    }

    /** When true FCM only checks messages and delivers nothing. */
    public static function validateOnly(): bool
    {
        return (bool) config('job_push.validate_only');
    }

    public static function credentialsPath(): string
    {
        $path = (string) config('firebase.projects.'.config('job_push.firebase_project').'.credentials');

        $isAbsolute = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path);

        return $isAbsolute ? $path : base_path($path);
    }

    public static function credentialsAvailable(): bool
    {
        return is_file(self::credentialsPath());
    }

    /**
     * Send one message. Throws on failure.
     */
    public function send(array $message): void
    {
        $this->messaging()->send(CloudMessage::fromArray($message), self::validateOnly());
    }

    /**
     * Send many messages concurrently (one HTTP request each, run in parallel).
     * Failures are counted, not thrown, so one bad target does not stop the rest.
     *
     * @return array{sent: int, failed: int, errors: string[]}
     */
    public function sendMany(array $messages): array
    {
        $result = ['sent' => 0, 'failed' => 0, 'errors' => []];

        foreach (array_chunk($messages, 500) as $chunk) {
            $report = $this->messaging()->sendAll(
                array_map(fn ($m) => CloudMessage::fromArray($m), $chunk),
                self::validateOnly()
            );

            $result['sent'] += $report->successes()->count();
            $result['failed'] += $report->failures()->count();

            foreach ($report->failures()->getItems() as $failure) {
                $result['errors'][] = (string) $failure->error()?->getMessage();
            }
        }

        $result['errors'] = array_values(array_unique($result['errors']));

        return $result;
    }

    protected function messaging(): Messaging
    {
        return Firebase::project(config('job_push.firebase_project'))->messaging();
    }
}
