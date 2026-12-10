<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Traits\HasCountryBasedJobs;
use App\Mail\SendCandidateMail;
use App\Models\Admin;
use App\Models\Candidate;
use App\Models\EmailTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Admin\NewCounselorRegisteredNotification;
use App\Notifications\Admin\NewUserRegisteredNotification;
use App\Notifications\CandidateCreateApprovalPendingNotification;
use App\Notifications\CandidateCreateNotification;
use App\Notifications\CompanyCreateApprovalPendingNotification;
use App\Notifications\CompanyCreatedNotification;
use App\Notifications\RegistrationCodeNotification;
use App\Providers\RouteServiceProvider;
use App\Support\PakistanId;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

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

    /** How long a sign-up code works, and how many wrong tries it allows. */
    private const CODE_MINUTES = 15;

    private const CODE_TRIES = 5;

    /** Seconds before another code can be sent. */
    private const RESEND_AFTER = 60;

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
        if (! $this->mailReady()) {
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
            'resendIn' => max(0, ($pending['sent_at'] + self::RESEND_AFTER) - now()->timestamp),
            'minutes' => self::CODE_MINUTES,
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
            if ($pending['attempts'] >= self::CODE_TRIES) {
                $pending['code'] = Hash::make(bin2hex(random_bytes(16)));   // no guessing on
                $request->session()->put('pending_registration', $pending);

                return back()->withErrors(['code' => __('Too many wrong codes. Send a new code.')]);
            }
            $request->session()->put('pending_registration', $pending);

            return back()->withErrors(['code' => trans_choice('Wrong code. :count try left.|Wrong code. :count tries left.', self::CODE_TRIES - $pending['attempts'], ['count' => self::CODE_TRIES - $pending['attempts']])]);
        }

        $data = $pending['data'];
        $request->session()->forget('pending_registration');

        // someone may have taken the email, CNIC / NTN or number in the meantime
        $company = ($data['role'] ?? '') === 'company';
        $taken = match (true) {
            User::where('email', $data['email'])->exists() => ['email' => __('The email has already been taken.')],
            $company && PakistanId::ntnTaken($data['ntn']) => ['ntn' => __('This NTN is already registered with another account.')],
            ! $company && PakistanId::cnicTaken($data['nic']) => ['nic' => __('This CNIC is already registered with another account.')],
            PakistanId::phoneTaken($data['phone']) => ['phone' => __('This mobile number is already registered with another account.')],
            default => null,
        };
        if ($taken) {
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

        if (now()->timestamp < $pending['sent_at'] + self::RESEND_AFTER) {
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
        $code = (string) random_int(100000, 999999);

        try {
            \Illuminate\Support\Facades\Notification::route('mail', $pending['data']['email'])
                ->notify(new RegistrationCodeNotification($pending['data']['name'], $code, self::CODE_MINUTES));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        $request->session()->put('pending_registration', array_merge($pending, [
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_MINUTES)->timestamp,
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

    /** Whether mail is set up (as checkMailConfig(), without its warning). */
    private function mailReady(): bool
    {
        return config('mail.mailers.smtp.transport') && config('mail.mailers.smtp.host') && config('mail.mailers.smtp.port')
            && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password') && config('mail.mailers.smtp.encryption')
            && config('mail.from.address') && config('mail.from.name');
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
        [$idRules, $idMessages] = PakistanId::rules();
        // an employer gives the company's NTN in place of a CNIC
        $company = ($data['role'] ?? '') === 'company';

        return Validator::make(
            $data,
            [
                // a person's name: letters only (an employer's name may have digits or "&")
                'name' => $company
                    ? ['required', 'string', 'min:2', 'max:255']
                    : ['required', 'string', 'min:3', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
                'nic' => $company ? ['nullable'] : $idRules['nic'],
                'phone' => $idRules['phone'],
                // 7 digits and a check digit, one account per NTN
                'ntn' => $company ? PakistanId::ntnRules() : ['nullable'],
                'email' => [
                    'required',
                    'string',
                    'email',
                    'max:255',
                    'unique:users',
                ],
                'role' => ['required', 'in:candidate,company,counselor'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'g-recaptcha-response' => config('captcha.active') ? 'required|captcha' : '',
            ],
            $idMessages + PakistanId::ntnMessages() + [
                'name.regex' => __('Your name can only have letters and spaces.'),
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
        $newUsername = Str::slug($data['name']);
        $oldUserName = User::where('username', $newUsername)->first();

        if ($oldUserName) {
            $username = Str::slug($newUsername).'_'.Str::random(5);
        } else {
            $username = Str::slug($newUsername);
        }
        // if (checkMailConfig()) {
        //     if ($data['role'] == 'candidate') {
        //         $template = EmailTemplate::where('type', 'new_candidate')->first();
        //         Mail::to($data['email'])->send(new SendCandidateMail($username, $template->subject, $template->message));
        //     } else {
        //         $template = EmailTemplate::where('type', 'new_company')->first();
        //         Mail::to($data['email'])->send(new SendCandidateMail($username, $template->subject, $template->message));
        //     }
        // }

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
            'password' => $data['password_hash'] ?? Hash::make($data['password']),
            'email_verified_at' => $data['email_verified_at'] ?? null,
        ]);

        if ($user->role === 'company' && ! empty($data['ntn']) && $user->company) {
            $user->company->update(['ntn' => $data['ntn']]);
        }
        try {
            // $admins = Admin::all();
            // foreach ($admins as $admin) {
            //     Notification::send($admin, new NewUserRegisteredNotification($admin, $user));
            // }
        } catch (\Throwable $th) {
        }

        // This code is commented only to reduce bounce rate

        // a sign-up confirmed by email code only keeps the password hashed
        $password = $data['password'] ?? __('the password you chose when signing up');

        // if mail configured, send notification to candidate and company
        if (checkMailConfig()) {
            if ($user->role == 'candidate') {
                $candidate_account_auto_activation_enabled = Setting::where('candidate_account_auto_activation', 1)->count();

                if ($candidate_account_auto_activation_enabled) {
                    // Notification::route('mail', $user->email)->notify(new CandidateCreateNotification($user, $data['password']));
                } else {
                    Notification::route('mail', $user->email)->notify(new CandidateCreateApprovalPendingNotification($user, $password));
                }
            } elseif ($user->role == 'company') {
                $employer_auto_activation_enabled = Setting::where('employer_auto_activation', 1)->count();

                if ($employer_auto_activation_enabled) {
                    // Notification::route('mail', $user->email)->notify(new CompanyCreatedNotification($user, $data['password']));
                } else {
                    Notification::route('mail', $user->email)->notify(new CompanyCreateApprovalPendingNotification($user, $password));
                }
            }
        }

        // This code is commented only to reduce bounce rate

        return $user;
    }
}
