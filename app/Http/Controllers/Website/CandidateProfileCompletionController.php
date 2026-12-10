<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profession;
use App\Support\CandidateLocation;
use App\Support\JobLocation;
use App\Support\PakistanId;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Complete your profile": the details every candidate gives before using
 * the dashboard, so admins and employers see a real profile. Candidates
 * who registered earlier fill it in at their next visit, with what they
 * already gave filled in for them.
 */
class CandidateProfileCompletionController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $candidate = $user->candidate;

        // a new account gets the first education, experience and profession
        // as placeholders; those are not shown as chosen
        $chosen = fn ($value, $model) => $value && $value != $model::query()->min('id') ? $value : null;

        [$district, $otherCity] = CandidateLocation::choiceOf($candidate);

        return view('frontend.pages.candidate.complete-profile', [
            'user' => $user,
            'candidate' => $candidate,
            'hasPhoto' => (bool) $candidate->getRawOriginal('photo'),
            'educations' => Education::query()->orderBy('id')->get(),
            'experiences' => Experience::query()->orderBy('id')->get(),
            'professions' => Profession::query()->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'cities' => JobLocation::options(),
            'selected' => [
                'education' => $chosen($candidate->education_id, Education::class),
                'experience' => $chosen($candidate->experience_id, Experience::class),
                'profession' => $chosen($candidate->profession_id, Profession::class),
                'district' => $district,
                'other_city' => $otherCity,
                'birth_date' => $candidate->birth_date ? substr((string) $candidate->birth_date, 0, 10) : null,
                'nic' => preg_match('/^\d{13}$/', PakistanId::digits($user->nic)) ? PakistanId::formatCnic($user->nic) : '',
                'phone' => PakistanId::normalizePhone($user->phone) ? PakistanId::formatPhone($user->phone) : '',
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $candidate = $user->candidate;

        $request->merge(PakistanId::normalizeInput($request->only('nic', 'phone')));
        // the calendar gives 25-12-1995; it is checked and stored as 1995-12-25
        $request->merge(['birth_date' => $this->isoDate($request->birth_date)]);
        [$idRules, $idMessages] = PakistanId::rules($user->id);

        $request->validate($idRules + CandidateLocation::rules() + [
            'photo' => [$candidate->getRawOriginal('photo') ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(16)->toDateString(), 'after_or_equal:'.now()->subYears(70)->toDateString()],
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
        ]);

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

        flashSuccess(__('Thank you! Your profile is complete.'));

        return redirect()->route('candidate.dashboard');
    }

    /** "25-12-1995" (or 25/12/1995) as "1995-12-25"; anything else as typed, for the error. */
    private function isoDate($value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $value === '' ? null : $value;
    }
}
