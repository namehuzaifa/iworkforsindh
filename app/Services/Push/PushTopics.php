<?php

namespace App\Services\Push;

use App\Models\User;

/**
 * FCM topics outside the job alert topics (jobs_all, district_*, category_*,
 * dc_*). The app subscribes to these only while its Job alerts switch is on,
 * and asks the server for the list (GET /api/push/topics), so the app never
 * builds these names itself.
 */
class PushTopics
{
    /** Everyone with alerts on. Promotion, awareness and new feature pushes. */
    public const ALL = 'alerts_all';

    public const FEMALE = 'alerts_female';

    public const MALE = 'alerts_male';

    /**
     * A user's own topic, for alerts about their bookmarks and followed
     * companies. The suffix is keyed on the app key so the name cannot be
     * guessed from a user id.
     */
    public static function personal(int $userId): string
    {
        $hash = substr(hash_hmac('sha256', "push-topic:$userId", (string) config('app.key')), 0, 12);

        return "u_{$userId}_{$hash}";
    }

    public static function gender(?string $gender): ?string
    {
        return match (strtolower(trim((string) $gender))) {
            'female' => self::FEMALE,
            'male' => self::MALE,
            default => null,
        };
    }

    /**
     * Topics the app should be subscribed to (while alerts are on) for this
     * user, or for a guest when $user is null.
     *
     * @return string[]
     */
    public static function forUser(?User $user): array
    {
        $topics = [self::ALL];

        if (! $user) {
            return $topics;
        }

        if ($gender = self::gender($user->candidate?->gender)) {
            $topics[] = $gender;
        }

        $topics[] = self::personal($user->id);

        return $topics;
    }
}
