<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Candidate\CandidateResource;
use App\Models\User;
use App\Services\Auth\GoogleIdToken;
use App\Services\Auth\RegistrationService;
use App\Support\PakistanId;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * "Continue with Google" in the app (the app is for candidates). The app
 * signs in with Google itself and sends the Google ID token; Google has
 * confirmed the email address, so no code is emailed.
 *
 *   POST /api/auth/google            id_token          -> signed in, or signup_required
 *   POST /api/auth/google/register   id_token + details -> account, signed in
 *
 * An account with that email (made with a password or on the website) is
 * opened directly and remembers the Google id, as on the website.
 */
class GoogleAuthController extends Controller
{
    public function __construct(private GoogleIdToken $tokens)
    {
    }

    public function login(Request $request)
    {
        $claims = $this->claims($request);
        if ($claims instanceof JsonResponse) {
            return $claims;
        }

        if ($user = $this->findUser($claims)) {
            return $this->signedIn($user, 'Login Succeeded');
        }

        // someone new: the app asks for the details every account needs
        return response()->json([
            'status' => true,
            'message' => __('Finish signing up'),
            'data' => [
                'signup_required' => true,
                'name' => trim((string) ($claims['name'] ?? '')),
                'email' => $this->email($claims),
            ],
        ]);
    }

    public function register(Request $request)
    {
        $claims = $this->claims($request);
        if ($claims instanceof JsonResponse) {
            return $claims;
        }

        // already has an account (the button pressed twice): just sign in
        if ($user = $this->findUser($claims)) {
            return $this->signedIn($user, 'Login Succeeded');
        }

        $data = PakistanId::normalizeInput($request->only('name', 'nic', 'phone'));
        $data['role'] = 'candidate';
        $data['email'] = $this->email($claims);

        [$rules, $messages] = RegistrationService::rules($data, ['candidate']);
        unset($rules['password']);
        $validator = Validator::make($data, $rules, $messages);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->messages()], 422);
        }

        try {
            $user = RegistrationService::create($data + [
                'email_verified_at' => now(),
                'password_note' => __('none: you sign in with :provider', ['provider' => 'Google']),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            // the same sign-up sent twice at once: the first one made the account
            if ($user = $this->findUser($claims)) {
                return $this->signedIn($user, 'Login Succeeded');
            }
            throw $e;
        }

        $user->forceFill(['provider' => 'google', 'provider_id' => (string) $claims['sub']])->save();
        event(new Registered($user));

        return $this->signedIn($user, 'Registration Succeeded');
    }

    /** The checked token's claims, or the error to send back. */
    private function claims(Request $request): array|JsonResponse
    {
        if (! config('services.google.active') || ! GoogleIdToken::audiences()) {
            return $this->error('google_unavailable', __('Signing in with Google is not available right now.'), 503);
        }

        $validator = Validator::make($request->only('id_token'), ['id_token' => ['required', 'string', 'max:4096']]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->messages()], 422);
        }

        try {
            $claims = $this->tokens->verify($request->input('id_token'));
        } catch (\Throwable $e) {
            Log::warning('App sign-in with google failed: '.class_basename($e).': '.Str::limit($e->getMessage(), 300));

            return $this->error('google_token_invalid', __('Signing in with Google did not finish. Please try again.'), 401);
        }

        if (empty($claims['sub']) || $this->email($claims) === ''
            || ! filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $this->error('google_email_not_verified', __('Google has not confirmed the email address of this account. Please sign up with your email instead.'), 403);
        }

        return $claims;
    }

    /** The account for this Google id, or for its email (then linked, as on the website). */
    private function findUser(array $claims): ?User
    {
        $user = User::where('provider', 'google')->where('provider_id', (string) $claims['sub'])->first();
        if ($user) {
            return $user;
        }

        $user = User::whereRaw('LOWER(email) = ?', [$this->email($claims)])->first();
        if ($user) {
            $user->forceFill(array_filter([
                'provider' => $user->provider ? null : 'google',
                'provider_id' => $user->provider ? null : (string) $claims['sub'],
                'email_verified_at' => $user->email_verified_at ? null : now(),
            ]))->save();
        }

        return $user;
    }

    /** Signed in: the same answer as /api/login. */
    private function signedIn(User $user, string $message): JsonResponse
    {
        if ($user->role !== 'candidate') {
            return $this->error('not_candidate', $user->role === 'company'
                ? __('This app is for job seekers. Please sign in to your employer account on the website.')
                : __('This app is for job seekers. Please sign in on the website.'), 403);
        }

        // before the user object: an older account with every detail is marked complete here
        $completed = RegistrationService::profileCompleted($user);

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => [
                'signup_required' => false,
                'token' => $user->createToken('job-pilot')->plainTextToken,
                'user' => new CandidateResource($user->candidate),
                'profile_completed' => $completed,
                // what the app shows next
                'next' => $completed ? 'home' : 'complete_profile',
            ],
        ]);
    }

    private function email(array $claims): string
    {
        return strtolower(trim((string) ($claims['email'] ?? '')));
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['status' => false, 'code' => $code, 'message' => $message], $status);
    }
}
