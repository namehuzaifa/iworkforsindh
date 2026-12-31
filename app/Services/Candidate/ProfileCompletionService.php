<?php

namespace App\Services\Candidate;

use App\Models\Candidate;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profession;
use App\Models\User;
use App\Support\CandidateLocation;
use App\Support\JobLocation;
use App\Support\PakistanId;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Complete your profile": photo, CNIC, mobile, gender, date of birth, marital
 * status, district or city, education, experience and profession. Every candidate
 * gives them once, on the website (Website\CandidateProfileCompletionController)
 * or in the app (Api\CandidateProfileCompletionController), and the rules
 * and saving are the same in both.
 *
 * Only the details an account does not have yet are asked (asks()): sign-up
 * already takes the CNIC and mobile, and older accounts may have given
 * the rest in Settings. What is already there is shown, not asked again;
 * anything sent for it is ignored, and it is changed in Settings. An older
 * account that already has every detail is let straight in (isComplete());
 * the marital status, asked since 2026-12-31, does not hold anyone back then.
 */
class ProfileCompletionService
{
    public const MIN_AGE = 16;

    public const MAX_AGE = 70;

    public const PHOTO_MAX_KB = 2048;

    public const GENDERS = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];

    /** The lists the form chooses from. */
    public static function options(): array
    {
        return [
            'educations' => Education::query()->orderBy('id')->get(),
            'experiences' => Experience::query()->orderBy('id')->get(),
            'professions' => Profession::query()->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'cities' => JobLocation::options(),
        ];
    }

    /** The form's fields, in order. */
    public const FIELDS = ['photo', 'nic', 'phone', 'gender', 'birth_date', 'marital_status', 'district', 'education', 'experience', 'profession'];

    /**
     * Which details the form still asks for (true): those the account does
     * not have, or has in a form the form would not accept (a 15-digit CNIC,
     * a date of birth under 16). A CNIC or mobile counts as given when it is
     * well formed, even if an older account shares it, so nobody is stopped
     * by "already registered" for their own number.
     *
     * @return array<string, bool>
     */
    public static function asks(User $user, Candidate $candidate): array
    {
        $have = self::values($user, $candidate);
        $birth = $have['birth_date'];

        return [
            'photo' => ! $candidate->getRawOriginal('photo'),
            'nic' => $have['nic'] === '',
            'phone' => $have['phone'] === '',
            'gender' => ! array_key_exists((string) $have['gender'], self::GENDERS),
            'birth_date' => ! $birth || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth)
                || $birth > now()->subYears(self::MIN_AGE)->toDateString()
                || $birth < now()->subYears(self::MAX_AGE)->toDateString(),
            'marital_status' => ! $have['marital_status'],
            'district' => ! $have['district'],
            'education' => ! $have['education'],
            'experience' => ! $have['experience'],
            'profession' => ! $have['profession'],
        ];
    }

    /**
     * Whether the candidate can go on without the form. An account made
     * before the form that already has every detail is marked complete the
     * first time it is checked (at login, or on its first page), so its owner
     * goes straight in on the website and in the app.
     */
    public static function isComplete(User $user): bool
    {
        $candidate = $user->role === 'candidate' ? $user->candidate : null;
        if (! $candidate) {
            return $user->role !== 'candidate';
        }

        if ($candidate->profile_completed_at) {
            return true;
        }

        // the marital status is asked with the rest of the form, but does not
        // bring back an older account that has everything else
        $missing = array_filter(self::asks($user, $candidate));
        unset($missing['marital_status']);
        if ($missing) {
            return false;
        }

        // the same marks as saving the form
        $candidate->forceFill(['profile_completed_at' => now(), 'profile_complete' => 0])->save();
        self::fillContactPhone($user);

        return true;
    }

    /** What the candidate has already given, to fill the form with. */
    public static function values(User $user, Candidate $candidate): array
    {
        // a new account gets the first education, experience and profession
        // as placeholders; those are not shown as chosen until the form is done
        $done = (bool) $candidate->profile_completed_at;
        $chosen = fn ($value, $model) => $value && ($done || $value != $model::query()->min('id')) ? (int) $value : null;

        [$district, $otherCity] = CandidateLocation::choiceOf($candidate);
        // the admin form used to save its own label here when none was chosen
        $marital = strtolower((string) $candidate->marital_status);

        return [
            'education' => $chosen($candidate->education_id, Education::class),
            'experience' => $chosen($candidate->experience_id, Experience::class),
            'profession' => $chosen($candidate->profession_id, Profession::class),
            'district' => $district,
            'other_city' => $otherCity,
            'gender' => $candidate->gender ?: null,
            'birth_date' => $candidate->birth_date ? substr((string) $candidate->birth_date, 0, 10) : null,
            'marital_status' => isset(SkilledLabourListingService::MARITAL_STATUSES[$marital]) ? $marital : null,
            'nic' => preg_match('/^\d{13}$/', PakistanId::digits($user->nic)) ? PakistanId::formatCnic($user->nic) : '',
            'phone' => PakistanId::normalizePhone($user->phone) ? PakistanId::formatPhone($user->phone) : '',
        ];
    }

    /**
     * CNIC and mobile as stored (digits, 03001234567) and the date of birth
     * as 1995-12-25, whether it came as 25-12-1995, 25/12/1995 or 1995-12-25.
     */
    public static function normalize(Request $request): void
    {
        $request->merge(PakistanId::normalizeInput($request->only('nic', 'phone')));
        $request->merge(['birth_date' => self::isoDate($request->birth_date)]);
    }

    /** @return array{0: array, 1: array} rules and messages, for the details the form asks for */
    public static function rules(User $user, Candidate $candidate): array
    {
        [$idRules, $idMessages] = PakistanId::rules($user->id);

        // what the account already has is not checked again; the photo can
        // always be replaced (required only when there is none)
        $asked = array_keys(array_filter(self::asks($user, $candidate)));
        if (in_array('district', $asked, true)) {
            $asked[] = 'other_city';
        }
        $asked[] = 'photo';

        $rules = $idRules + CandidateLocation::rules() + [
            'photo' => [$candidate->getRawOriginal('photo') ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.self::PHOTO_MAX_KB],
            'gender' => ['required', Rule::in(array_keys(self::GENDERS))],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(self::MIN_AGE)->toDateString(), 'after_or_equal:'.now()->subYears(self::MAX_AGE)->toDateString()],
            'marital_status' => ['required', Rule::in(array_keys(SkilledLabourListingService::MARITAL_STATUSES))],
            'education' => ['required', Rule::exists('education', 'id')],
            'experience' => ['required', Rule::exists('experiences', 'id')],
            'profession' => ['required', Rule::exists('professions', 'id')],
        ];

        return [array_intersect_key($rules, array_flip($asked)), $idMessages + CandidateLocation::messages() + [
            'photo.required' => __('Add a profile photo.'),
            'photo.image' => __('The photo must be a picture (JPG or PNG).'),
            'photo.max' => __('The photo can be at most 2 MB.'),
            'gender.required' => __('Choose your gender.'),
            'birth_date.required' => __('Enter your date of birth.'),
            'birth_date.before_or_equal' => __('You must be at least 16 years old.'),
            'birth_date.after_or_equal' => __('Check your date of birth.'),
            'marital_status.required' => __('Choose your marital status.'),
            'education.required' => __('Choose your education.'),
            'experience.required' => __('Choose your experience.'),
            'profession.required' => __('Choose your profession.'),
        ]];
    }

    /**
     * Save a checked request (see normalize() and rules()) and mark the
     * profile complete. Only the details the form asked for are saved; what
     * the account already had stays as it is.
     */
    public static function save(Request $request, User $user, Candidate $candidate): void
    {
        $asks = self::asks($user, $candidate);

        $identity = array_keys(array_filter(array_intersect_key($asks, array_flip(['nic', 'phone']))));
        if ($identity) {
            $user->update($request->only($identity));
        }

        if ($request->hasFile('photo')) {
            deleteImage($candidate->getRawOriginal('photo'));
            $candidate->photo = uploadImage($request->file('photo'), 'uploads/images/candidates');
        }

        $details = array_filter([
            'gender' => $asks['gender'] ? $request->gender : null,
            'birth_date' => $asks['birth_date'] ? $request->birth_date.' 00:00:00' : null,
            'marital_status' => $asks['marital_status'] ? $request->marital_status : null,
            'education_id' => $asks['education'] ? (int) $request->education : null,
            'experience_id' => $asks['experience'] ? (int) $request->experience : null,
            'profession_id' => $asks['profession'] ? (int) $request->profession : null,
        ], fn ($value) => $value !== null);
        if ($asks['district']) {
            $details += CandidateLocation::columns($request->district, $request->other_city);
        }

        $candidate->fill($details + [
            'profile_completed_at' => now(),
            // the old "profile complete" counter: 0 lets the candidate apply
            'profile_complete' => 0,
        ])->save();

        self::fillContactPhone($user);
    }

    /** The contact number admins and employers see, if it is still empty. */
    private static function fillContactPhone(User $user): void
    {
        $contact = $user->contactInfo;
        if ($contact && blank($contact->phone) && filled($user->phone)) {
            $contact->update(['phone' => $user->phone]);
        }
    }

    /** "25-12-1995" (or 25/12/1995) as "1995-12-25"; anything else as given, for the error. */
    public static function isoDate($value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $value === '' ? null : $value;
    }
}
