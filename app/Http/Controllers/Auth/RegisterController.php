<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Traits\HasCountryBasedJobs;
use App\Models\Admin;
use App\Models\Candidate;
use App\Notifications\Admin\NewCounselorRegisteredNotification;
use App\Providers\RouteServiceProvider;
use App\Services\Auth\RegistrationService;
use App\Support\PakistanId;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use HasCountryBasedJobs, RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Check the form, then email a 6-digit code. The account is created only
     * when the code is typed in (verifyCode), so every account has a working
     * email address that belongs to its owner.
     */
    public function register(Request $request)
    {
        $data = PakistanId::normalizeInput($request->all());
        $this->validator($data)->validate();

        // without working mail the code could never arrive
        if (! RegistrationService::mailReady()) {
            return $this->finishRegistration($request, $data);
        }

        $request->session()->put('pending_registration', [
            'data' => Arr::only($data, ['role', 'name', 'nic', 'phone', 'email', 'ntn']) + [
                'password_hash' => Hash::make($data['password']),
            ],
        ]);

        if (! $this->sendCode($request)) {
            $request->session()->forget('pending_registration');

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => __('We could not send the verification code to this email. Check the address and try again.')]);
        }

        return redirect()->route('register.verify');
    }

    /** The "enter the code we emailed you" page. */
    public function showVerifyForm(Request $request)
    {
        $pending = $request->session()->get('pending_registration');
        if (! $pending) {
            return redirect()->route('register');
        }

        return view('frontend.auth.register-verify', [
            'email' => $pending['data']['email'],
            'resendIn' => max(0, ($pending['sent_at'] + RegistrationService::RESEND_AFTER) - now()->timestamp),
            'minutes' => RegistrationService::CODE_MINUTES,
        ]);
    }

    /** The code is right: create the account, with the email verified. */
    public function verifyCode(Request $request)
    {
        $pending = $request->session()->get('pending_registration');
        if (! $pending) {
            return redirect()->route('register')->with('error', __('Your sign-up has expired. Please fill in the form again.'));
        }

        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => __('Enter the 6-digit code from the email.'),
            'code.digits' => __('The code has 6 digits.'),
        ]);

        if (now()->timestamp > $pending['expires_at']) {
            return back()->withErrors(['code' => __('This code has expired. Send a new code.')]);
        }

        if (! Hash::check($request->code, $pending['code'])) {
            $pending['attempts']++;
            if ($pending['attempts'] >= RegistrationService::CODE_TRIES) {
                $pending['code'] = Hash::make(bin2hex(random_bytes(16)));   // no guessing on
                $request->session()->put('pending_registration', $pending);

                return back()->withErrors(['code' => __('Too many wrong codes. Send a new code.')]);
            }
            $request->session()->put('pending_registration', $pending);

            return back()->withErrors(['code' => trans_choice('Wrong code. :count try left.|Wrong code. :count tries left.', RegistrationService::CODE_TRIES - $pending['attempts'], ['count' => RegistrationService::CODE_TRIES - $pending['attempts']])]);
        }

        $data = $pending['data'];
        $request->session()->forget('pending_registration');

        // someone may have taken the email, CNIC / NTN or number in the meantime
        if ($taken = RegistrationService::taken($data)) {
            return redirect()->route('register')->withInput(Arr::except($data, ['password_hash']))->withErrors($taken);
        }

        return $this->finishRegistration($request, $data + ['email_verified_at' => now()]);
    }

    /** Email a new code (at most once a minute). */
    public function resendCode(Request $request)
    {
        $pending = $request->session()->get('pending_registration');
        if (! $pending) {
            return redirect()->route('register');
        }

        if (now()->timestamp < $pending['sent_at'] + RegistrationService::RESEND_AFTER) {
            return back()->withErrors(['code' => __('Please wait a minute before asking for a new code.')]);
        }

        if (! $this->sendCode($request)) {
            return back()->withErrors(['code' => __('We could not send the code. Please try again in a minute.')]);
        }

        return back()->with('success', __('A new code has been sent to your email.'));
    }

    /** Drop the pending sign-up, to correct the email or another detail. */
    public function cancelPending(Request $request)
    {
        $pending = $request->session()->pull('pending_registration');

        return redirect()->route('register')->withInput($pending ? Arr::except($pending['data'], ['password_hash']) : []);
    }

    /** A fresh code for the pending sign-up, emailed; false if sending failed. */
    private function sendCode(Request $request): bool
    {
        $pending = $request->session()->get('pending_registration');
        $code = RegistrationService::sendCode($pending['data']['email'], $pending['data']['name']);
        if ($code === null) {
            return false;
        }

        $request->session()->put('pending_registration', array_merge($pending, [
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(RegistrationService::CODE_MINUTES)->timestamp,
            'sent_at' => now()->timestamp,
            'attempts' => 0,
        ]));

        return true;
    }

    /** As RegistersUsers::register() after validation. */
    private function finishRegistration(Request $request, array $data)
    {
        event(new Registered($user = $this->create($data)));

        $this->guard()->login($user);

        if ($response = $this->registered($request, $user)) {
            return $response;
        }

        return $request->wantsJson()
            ? new \Illuminate\Http\JsonResponse([], 201)
            : redirect($this->redirectPath());
    }

    /**
     * Show the application registration form.
     *
     * @return \Illuminate\View\View
     */
    public function showRegistrationForm()
    {
        $data['candidates'] = Candidate::count();

        return view('frontend.auth.register', $data);
    }

    /**
     * A new counselor waits for admin approval: tell the admins, and do not
     * keep the counselor logged in.
     */
    protected function registered(Request $request, $user)
    {
        if ($user->role !== 'counselor') {
            return null;
        }

        try {
            foreach (Admin::all() as $admin) {
                $admin->notify(new NewCounselorRegisteredNotification($user));
            }
        } catch (\Throwable $th) {
            report($th);
        }

        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Your counselor account has been created. An admin will review it, and we will email you once it is approved. After that you can log in and add your sessions.');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        [$rules, $messages] = RegistrationService::rules($data);

        return Validator::make(
            $data,
            $rules + ['g-recaptcha-response' => config('captcha.active') ? 'required|captcha' : ''],
            $messages + [
                'g-recaptcha-response.required' => 'Please verify that you are not a robot.',
                'g-recaptcha-response.captcha' => 'Captcha error! try again later or contact site admin.',
            ],
        );
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        return RegistrationService::create($data);
    }
}
