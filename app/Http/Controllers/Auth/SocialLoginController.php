<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\Auth\RegistrationService;
use App\Support\PakistanId;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialUser;
use Laravel\Socialite\Facades\Socialite;

/**
 * "Continue with Google" (and the other providers, when switched on).
 *
 * Google tells us the email address is the person's own, so no code is
 * emailed. An account with that email is opened directly (and remembers
 * the Google id); someone new gives the details every account needs, as on
 * the sign-up form (role, CNIC or the company's NTN, mobile number), on
 * /auth/social/register.
 */
class SocialLoginController extends Controller
{
    private const PROVIDERS = ['google', 'facebook', 'github', 'twitter', 'linkedin-openid'];

    public function redirect($provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $this->forgetSocialSessions();

        return Socialite::driver($provider)->redirect();
    }

    public function callback($provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        $this->forgetSocialSessions();

        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            // cancelled on Google's page (no code), the link opened twice, or
            // Google refused the keys: the reason goes to the log
            if (request()->filled('code')) {
                Log::warning("Sign-in with $provider failed: ".class_basename($e).': '.Str::limit($e->getMessage(), 500));
            }

            return redirect()->route('login')->with('error', __('Signing in with :provider did not finish. Please try again.', ['provider' => $this->label($provider)]));
        }

        $email = strtolower(trim((string) $social->getEmail()));
        $verified = $this->emailVerified($provider, $social);

        $user = User::where('provider', $provider)->where('provider_id', (string) $social->getId())->first();
        $byEmail = $email !== '' ? User::whereRaw('LOWER(email) = ?', [$email])->first() : null;

        if (! $user && $byEmail) {
            // only an address the provider has confirmed opens someone's account
            if (! $verified) {
                return redirect()->route('login')->with('error', __('An account with this email already exists. Log in with your password.'));
            }

            $user = $byEmail;
            $user->forceFill(array_filter([
                'provider' => $user->provider ? null : $provider,
                'provider_id' => $user->provider ? null : (string) $social->getId(),
                'email_verified_at' => $user->email_verified_at ? null : now(),
            ]))->save();
        }

        if ($user) {
            return $this->logIn($user);
        }

        if ($email === '') {
            return redirect()->route('login')->with('error', __(':provider did not share an email address. Please sign up with the form.', ['provider' => $this->label($provider)]));
        }

        session(['social_signup' => [
            'provider' => $provider,
            'id' => (string) $social->getId(),
            'name' => trim((string) $social->getName()),
            'email' => $email,
            'verified' => $verified,
        ]]);

        return redirect()->route('social.register.form');
    }

    /** The details every account needs, for someone new from Google. */
    public function showRegisterForm()
    {
        $social = session('social_signup');
        if (! $social) {
            return redirect()->route('login');
        }

        return view('frontend.auth.social-register', [
            'social' => $social,
            'providerLabel' => $this->label($social['provider']),
        ]);
    }

    public function register(Request $request)
    {
        $social = session('social_signup');
        if (! $social) {
            return redirect()->route('login')->with('error', __('Please sign in with Google again.'));
        }

        $request->merge(PakistanId::normalizeInput($request->only('nic', 'phone', 'ntn')));
        $data = $request->only('role', 'name', 'nic', 'phone', 'ntn', 'terms') + ['email' => $social['email']];

        [$rules, $messages] = RegistrationService::rules($data, ['candidate', 'company']);
        unset($rules['password']);

        $validator = Validator::make($data, $rules + ['terms' => 'accepted'], $messages + [
            'email.unique' => __('An account with this email already exists. Log in with your password.'),
            'terms.accepted' => __('Please agree to the Terms of Service.'),
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user = RegistrationService::create(array_merge($validator->validated(), [
            'email' => $social['email'],
            'email_verified_at' => $social['verified'] ? now() : null,
            // the pending-approval email names the password; there is none to name
            'password_note' => __('none: you sign in with :provider', ['provider' => $this->label($social['provider'])]),
        ]));
        $user->forceFill(['provider' => $social['provider'], 'provider_id' => $social['id']])->save();

        event(new Registered($user));

        $this->forgetSocialSessions();

        return $this->logIn($user);
    }

    /** Back to the sign-up form, without the Google details. */
    public function cancel()
    {
        $this->forgetSocialSessions();

        return redirect()->route('register');
    }

    private function logIn(User $user)
    {
        if ($user->isInactiveCounselor()) {
            return redirect()->route('login')->with('error', User::COUNSELOR_NOT_APPROVED);
        }

        Auth::guard('user')->login($user);
        session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /** Whether the provider says the address belongs to this person (Google does). */
    private function emailVerified(string $provider, SocialUser $social): bool
    {
        if ($provider !== 'google') {
            return false;
        }

        $raw = method_exists($social, 'getRaw') ? $social->getRaw() : [];

        return filter_var($raw['email_verified'] ?? $raw['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private function label(string $provider): string
    {
        return $provider === 'linkedin-openid' ? 'LinkedIn' : ucfirst($provider);
    }

    protected function forgetSocialSessions()
    {
        session()->forget(['social_signup', 'provider', 'socialiteUserId', 'socialiteUserName', 'socialiteUseremail', 'socialiteUserimage']);
    }
}
