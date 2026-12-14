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
 * "Complete your profile": photo, CNIC, mobile, gender, date of birth,
 * district or city, education, experience and profession. Every candidate
 * gives them once, on the website (Website\CandidateProfileCompletionController)
 * or in the app (Api\CandidateProfileCompletionController), and the rules
 * and saving are the same in both.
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

    /** What the candidate has already given, to fill the form with. */
    public static function values(User $user, Candidate $candidate): array
    {
        // a new account gets the first education, experience and profession
        // as placeholders; those are not shown as chosen until the form is done
        $done = (bool) $candidate->profile_completed_at;
        $chosen = fn ($value, $model) => $value && ($done || $value != $model::query()->min('id')) ? (int) $value : null;

        [$district, $otherCity] = CandidateLocation::choiceOf($candidate);

        return [
            'education' => $chosen($candidate->education_id, Education::class),
            'experience' => $chosen($candidate->experience_id, Experience::class),
            'profession' => $chosen($candidate->profession_id, Profession::class),
            'district' => $district,
            'other_city' => $otherCity,
            'gender' => $candidate->gender ?: null,
            'birth_date' => $candidate->birth_date ? substr((string) $candidate->birth_date, 0, 10) : null,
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

    /** @return array{0: array, 1: array} rules and messages */
    public static function rules(User $user, Candidate $candidate): array
    {
        [$idRules, $idMessages] = PakistanId::rules($user->id);

        return [$idRules + CandidateLocation::rules() + [
            'photo' => [$candidate->getRawOriginal('photo') ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.self::PHOTO_MAX_KB],
            'gender' => ['required', Rule::in(array_keys(self::GENDERS))],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(self::MIN_AGE)->toDateString(), 'after_or_equal:'.now()->subYears(self::MAX_AGE)->toDateString()],
            'education' => ['required', Rule::exists('education', 'id')],
            'experience' => ['required', Rule::exists('experiences', 'id')],
            'profession' => ['required', Rule::exists('professions', 'id')],
        ], $idMessages + CandidateLocation::messages() + [
            'photo.required' => __('Add a profile photo.'),
            'photo.image' => __('The photo must be a picture (JPG or PNG).'),
            'photo.max' => __('The photo can be at most 2 MB.'),
            'gender.required' => __('Choose your gender.'),
            'birth_date.required' => __('Enter your date of birth.'),
            'birth_date.before_or_equal' => __('You must be at least 16 years old.'),
            'birth_date.after_or_equal' => __('Check your date of birth.'),
            'education.required' => __('Choose your education.'),
            'experience.required' => __('Choose your experience.'),
            'profession.required' => __('Choose your profession.'),
        ]];
    }

    /** Save a checked request (see normalize() and rules()) and mark the profile complete. */
    public static function save(Request $request, User $user, Candidate $candidate): void
    {
        $user->update(['nic' => $request->nic, 'phone' => $request->phone]);

        if ($request->hasFile('photo')) {
            deleteImage($candidate->getRawOriginal('photo'));
            $candidate->photo = uploadImage($request->file('photo'), 'uploads/images/candidates');
        }

        $candidate->fill([
            'gender' => $request->gender,
            'birth_date' => $request->birth_date.' 00:00:00',
            'education_id' => (int) $request->education,
            'experience_id' => (int) $request->experience,
            'profession_id' => (int) $request->profession,
            'profile_completed_at' => now(),
            // the old "profile complete" counter: 0 lets the candidate apply
            'profile_complete' => 0,
        ] + CandidateLocation::columns($request->district, $request->other_city))->save();

        // the contact number admins and employers see
        $contact = $user->contactInfo;
        if ($contact && blank($contact->phone)) {
            $contact->update(['phone' => $request->phone]);
        }
    }

    /** "25-12-1995" (or 25/12/1995) as "1995-12-25"; anything else as given, for the error. */
    private static function isoDate($value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $value === '' ? null : $value;
    }
}
