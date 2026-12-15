<?php

namespace App\Services\Auth;

use Firebase\JWT\JWT;
use Google\Auth\AccessToken;

/**
 * Checks a Google ID token that the app sends after "Continue with Google":
 * signed by Google (keys from googleapis.com), not expired, issued by
 * accounts.google.com, and made for one of our own client IDs (the
 * website's GOOGLE_CLIENT_ID, or an Android / iOS one listed in
 * GOOGLE_APP_CLIENT_IDS).
 */
class GoogleIdToken
{
    /** The client IDs a token may be made for. */
    public static function audiences(): array
    {
        return array_values(array_unique(array_filter(array_merge(
            [(string) config('services.google.client_id')],
            (array) config('services.google.app_client_ids', [])
        ))));
    }

    /**
     * The token's claims (sub, email, email_verified, name, ...).
     *
     * @throws \Throwable when the token is not good, with the reason
     */
    public function verify(string $idToken): array
    {
        // a server clock a little behind Google's must not turn a fresh token away
        JWT::$leeway = max(JWT::$leeway, 60);

        $claims = (new AccessToken())->verify($idToken, ['throwException' => true]);
        if (! is_array($claims)) {
            throw new \UnexpectedValueException('Token not valid');
        }

        $audience = $claims['aud'] ?? null;
        if (! is_string($audience) || ! in_array($audience, self::audiences(), true)) {
            throw new \UnexpectedValueException('Token made for another client ID: '.(is_string($audience) ? $audience : json_encode($audience)));
        }

        return $claims;
    }
}
