<?php

namespace App\Services\Auth;

use App\Models\Setting;
use App\Models\User;
use App\Notifications\CandidateCreateApprovalPendingNotification;
use App\Notifications\CompanyCreateApprovalPendingNotification;
use App\Notifications\RegistrationCodeNotification;
use App\Support\PakistanId;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Signing up, the same on the website (Auth\RegisterController) and in the
 * app (Api\RegistrationController): the form's rules, the 6-digit code
 * emailed to the address, and the account, created once the code is right.
 */
class RegistrationService
{
    /** How long a code works, and how many wrong tries it allows. */
    public const CODE_MINUTES = 15;

    public const CODE_TRIES = 5;

    /** Seconds before another code can be sent. */
    public const RESEND_AFTER = 60;

    /**
     * Rules and messages for the sign-up form. The data must already be
     * normalised (PakistanId::normalizeInput). Counselors do not sign up: the
     * admin adds or invites them.
     *
     * @return array{0: array, 1: array}
     */
    public static function rules(array $data, array $roles = ['candidate', 'company']): array
    {
        [$idRules, $idMessages] = PakistanId::rules();
        // an employer gives the company's NTN in place of a CNIC
        $company = ($data['role'] ?? '') === 'company';

        return [[
            // a person's name: letters only (an employer's name may have digits or "&")
            'name' => $company
                ? ['required', 'string', 'min:2', 'max:255']
                : ['required', 'string', 'min:3', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'nic' => $company ? ['nullable'] : $idRules['nic'],
            'phone' => $idRules['phone'],
            // 7 digits and a check digit, one account per NTN
            'ntn' => $company ? PakistanId::ntnRules() : ['nullable'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'role' => ['required', Rule::in($roles)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $idMessages + PakistanId::ntnMessages() + [
            'name.regex' => __('Your name can only have letters and spaces.'),
        ]];
    }

    /**
     * Whether the app can go on to its home screen (false: "Complete your
     * profile" first). An older account that already has every detail
     * counts as complete (ProfileCompletionService::isComplete).
     */
    public static function profileCompleted(User $user): bool
    {
        return \App\Services\Candidate\ProfileCompletionService::isComplete($user);
    }

    /** Whether mail is set up (as checkMailConfig(), without its warning). */
    public static function mailReady(): bool
    {
        return config('mail.mailers.smtp.transport') && config('mail.mailers.smtp.host') && config('mail.mailers.smtp.port')
            && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password') && config('mail.mailers.smtp.encryption')
            && config('mail.from.address') && config('mail.from.name');
    }

    /** Email a new 6-digit code; the code, or null if the mail could not be sent. */
    public static function sendCode(string $email, string $name): ?string
    {
        $code = (string) random_int(100000, 999999);

        try {
            Notification::route('mail', $email)->notify(new RegistrationCodeNotification($name, $code, self::CODE_MINUTES));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        return $code;
    }

    /**
     * Someone may have taken the email, CNIC / NTN or number while the code
     * was on its way: [field => message], or null when all are still free.
     */
    public static function taken(array $data): ?array
    {
        $company = ($data['role'] ?? '') === 'company';

        return match (true) {
            User::where('email', $data['email'])->exists() => ['email' => __('The email has already been taken.')],
            $company && PakistanId::ntnTaken($data['ntn']) => ['ntn' => __('This NTN is already registered with another account.')],
            ! $company && PakistanId::cnicTaken($data['nic']) => ['nic' => __('This CNIC is already registered with another account.')],
            PakistanId::phoneTaken($data['phone']) => ['phone' => __('This mobile number is already registered with another account.')],
            default => null,
        };
    }

    /**
     * Create the account. $data holds the form's fields and either the
     * password or, after an email code, password_hash (neither after Google
     * sign-in: the account gets a random one); email_verified_at is set when
     * the email was confirmed (by code or by Google).
     */
    public static function create(array $data): User
    {
        $newUsername = Str::slug($data['name']);
        $username = User::where('username', $newUsername)->exists()
            ? Str::slug($newUsername).'_'.Str::random(5)
            : $newUsername;

        $data = PakistanId::normalizeInput($data);
        if (($data['role'] ?? '') === 'company') {
            // employers give no CNIC; users.nic (required, unique) keeps the NTN
            $data['nic'] = $data['ntn'];
        }

        $user = User::create([
            'role' => in_array($data['role'], ['candidate', 'company', 'counselor']) ? $data['role'] : 'candidate',
            'name' => trim($data['name']),
            'nic' => $data['nic'],
            'phone' => $data['phone'],
            'username' => $username,
            'email' => $data['email'],
            // a sign-up confirmed by email code carries the password hashed
            'password' => $data['password_hash'] ?? Hash::make($data['password'] ?? Str::random(40)),
            'email_verified_at' => $data['email_verified_at'] ?? null,
        ]);

        if ($user->role === 'company' && ! empty($data['ntn']) && $user->company) {
            $user->company->update(['ntn' => $data['ntn']]);
        }

        // a sign-up confirmed by email code only keeps the password hashed
        $password = $data['password'] ?? $data['password_note'] ?? __('the password you chose when signing up');

        // accounts that wait for an admin are told so by email; the account
        // is made either way, so a mail server that is down cannot stop it
        if (checkMailConfig()) {
            try {
                if ($user->role == 'candidate' && ! Setting::where('candidate_account_auto_activation', 1)->count()) {
                    Notification::route('mail', $user->email)->notify(new CandidateCreateApprovalPendingNotification($user, $password));
                } elseif ($user->role == 'company' && ! Setting::where('employer_auto_activation', 1)->count()) {
                    Notification::route('mail', $user->email)->notify(new CompanyCreateApprovalPendingNotification($user, $password));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $user;
    }
}
