<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Candidate\CandidateResource;
use App\Http\Resources\Company\CompanyResource;
use App\Models\PendingRegistration;
use App\Services\Auth\RegistrationService;
use App\Support\PakistanId;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Signing up in the app, as on the website: the form is checked, a 6-digit
 * code is emailed, and the account is created (email verified, signed in)
 * only when the code is right. Between the steps the app holds the
 * registration_token that start() returns.
 *
 *   POST /api/register/start    the form          -> registration_token
 *   POST /api/register/verify   token + code      -> account, login token
 *   POST /api/register/resend   token             -> a new code
 */
class RegistrationController extends Controller
{
    /** The app signs up candidates and employers (counselors use the website). */
    private const ROLES = ['candidate', 'company'];

    public function start(Request $request)
    {
        $data = PakistanId::normalizeInput($request->only('role', 'name', 'nic', 'ntn', 'phone', 'email', 'password', 'password_confirmation'));
        [$rules, $messages] = RegistrationService::rules($data, self::ROLES);
        $validator = Validator::make($data, $rules, $messages);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->messages()], 422);
        }

        if (! RegistrationService::mailReady()) {
            return response()->json([
                'status' => false,
                'message' => __('We cannot send emails right now, so signing up is paused. Please try again later.'),
            ], 503);
        }

        $code = RegistrationService::sendCode($data['email'], $data['name']);
        if ($code === null) {
            return response()->json([
                'status' => false,
                'errors' => ['email' => [__('We could not send the verification code to this email. Check the address and try again.')]],
            ], 422);
        }

        // one waiting sign-up per email; drop stale ones while here
        PendingRegistration::where('email', $data['email'])->orWhere('created_at', '<', now()->subDay())->delete();

        $token = Str::random(64);
        PendingRegistration::create([
            'token' => hash('sha256', $token),
            'email' => $data['email'],
            'data' => Arr::only($data, ['role', 'name', 'nic', 'ntn', 'phone', 'email']) + [
                'password_hash' => Hash::make($data['password']),
            ],
            'code' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(RegistrationService::CODE_MINUTES),
            'sent_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => __('We sent a 6-digit code to :email.', ['email' => $data['email']]),
            'data' => [
                'registration_token' => $token,
                'email' => $data['email'],
                'code_length' => 6,
                'expires_in' => RegistrationService::CODE_MINUTES * 60,
                'resend_in' => RegistrationService::RESEND_AFTER,
            ],
        ]);
    }

    public function verify(Request $request)
    {
        $pending = PendingRegistration::findByToken($request->registration_token);
        if (! $pending) {
            return $this->expired();
        }

        $validator = Validator::make($request->only('code'), ['code' => ['required', 'digits:6']], [
            'code.required' => __('Enter the 6-digit code from the email.'),
            'code.digits' => __('The code has 6 digits.'),
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->messages()], 422);
        }

        if (now()->greaterThan($pending->expires_at)) {
            return $this->codeError(__('This code has expired. Send a new code.'), 0);
        }

        if (! Hash::check($request->code, $pending->code)) {
            $pending->attempts++;
            if ($pending->attempts >= RegistrationService::CODE_TRIES) {
                $pending->code = Hash::make(bin2hex(random_bytes(16)));   // no guessing on
                $pending->save();

                return $this->codeError(__('Too many wrong codes. Send a new code.'), 0);
            }
            $pending->save();
            $left = RegistrationService::CODE_TRIES - $pending->attempts;

            return $this->codeError(trans_choice('Wrong code. :count try left.|Wrong code. :count tries left.', $left, ['count' => $left]), $left);
        }

        $data = $pending->data;
        $pending->delete();

        // someone may have taken the email, CNIC / NTN or number in the meantime
        if ($taken = RegistrationService::taken($data)) {
            return response()->json([
                'status' => false,
                'message' => reset($taken),
                'errors' => array_map(fn ($message) => [$message], $taken),
                'data' => ['restart' => true],
            ], 422);
        }

        $user = RegistrationService::create($data + ['email_verified_at' => now()]);
        event(new Registered($user));

        $completed = RegistrationService::profileCompleted($user);

        return response()->json([
            'status' => true,
            'message' => 'Registration Succeeded',
            'data' => [
                'token' => $user->createToken('job-pilot')->plainTextToken,
                'user' => $user->role == 'candidate' ? new CandidateResource($user->candidate) : new CompanyResource($user->company),
                'profile_completed' => $completed,
                // what the app shows next
                'next' => $completed ? 'home' : 'complete_profile',
            ],
        ]);
    }

    public function resend(Request $request)
    {
        $pending = PendingRegistration::findByToken($request->registration_token);
        if (! $pending) {
            return $this->expired();
        }

        $wait = $pending->sent_at->timestamp + RegistrationService::RESEND_AFTER - now()->timestamp;
        if ($wait > 0) {
            return response()->json([
                'status' => false,
                'message' => __('Please wait a minute before asking for a new code.'),
                'data' => ['resend_in' => $wait],
            ], 429);
        }

        $code = RegistrationService::sendCode($pending->data['email'], $pending->data['name']);
        if ($code === null) {
            return response()->json([
                'status' => false,
                'message' => __('We could not send the code. Please try again in a minute.'),
                'data' => ['resend_in' => RegistrationService::RESEND_AFTER],
            ], 503);
        }

        $pending->update([
            'code' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(RegistrationService::CODE_MINUTES),
            'sent_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => __('A new code has been sent to your email.'),
            'data' => [
                'expires_in' => RegistrationService::CODE_MINUTES * 60,
                'resend_in' => RegistrationService::RESEND_AFTER,
            ],
        ]);
    }

    /** No such sign-up any more: the app goes back to the form. */
    private function expired()
    {
        $message = __('Your sign-up has expired. Please fill in the form again.');

        return response()->json([
            'status' => false,
            'message' => $message,
            'errors' => ['registration_token' => [$message]],
        ], 410);
    }

    private function codeError(string $message, int $triesLeft)
    {
        return response()->json([
            'status' => false,
            'message' => $message,
            'errors' => ['code' => [$message]],
            'data' => ['tries_left' => $triesLeft],
        ], 422);
    }
}
