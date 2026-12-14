<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Candidate\CandidateResource;
use App\Services\Candidate\ProfileCompletionService;
use App\Support\CandidateLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * "Complete your profile" in the app: the same details, rules and saving
 * as the website's form (ProfileCompletionService).
 *
 *   GET  /api/candidate/complete-profile   what is filled in + the lists to choose from
 *   POST /api/candidate/complete-profile   save (multipart, for the photo)
 */
class CandidateProfileCompletionController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'candidate' || ! $candidate = $user->candidate) {
            return $this->notCandidate();
        }

        $options = ProfileCompletionService::options();
        $list = fn ($items) => $items->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])->values();

        $districts = collect($options['cities'])->map(fn ($name, $id) => ['id' => (string) $id, 'name' => $name])->values();
        $districts->push(['id' => CandidateLocation::OTHER, 'name' => __('Other (type your city)')]);

        return response()->json([
            'status' => true,
            'message' => $candidate->profile_completed_at ? __('Your profile is complete.') : __('Please complete your profile.'),
            'data' => [
                'profile_completed' => (bool) $candidate->profile_completed_at,
                'profile_completed_at' => $candidate->profile_completed_at,
                'values' => ProfileCompletionService::values($user, $candidate),
                'has_photo' => (bool) $candidate->getRawOriginal('photo'),
                'photo_url' => $candidate->getRawOriginal('photo') ? $candidate->photo : null,
                'options' => [
                    'districts' => $districts,
                    'educations' => $list($options['educations']),
                    'experiences' => $list($options['experiences']),
                    'professions' => $list($options['professions']),
                    'genders' => collect(ProfileCompletionService::GENDERS)->map(fn ($name, $id) => ['id' => $id, 'name' => __($name)])->values(),
                ],
                'limits' => [
                    'min_age' => ProfileCompletionService::MIN_AGE,
                    'max_age' => ProfileCompletionService::MAX_AGE,
                    'photo_max_kb' => ProfileCompletionService::PHOTO_MAX_KB,
                    'photo_types' => ['jpg', 'jpeg', 'png', 'webp'],
                    'birth_date_format' => 'YYYY-MM-DD',
                ],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'candidate' || ! $candidate = $user->candidate) {
            return $this->notCandidate();
        }

        ProfileCompletionService::normalize($request);
        [$rules, $messages] = ProfileCompletionService::rules($user, $candidate);
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->messages()], 422);
        }

        ProfileCompletionService::save($request, $user, $candidate);

        return response()->json([
            'status' => true,
            'message' => __('Thank you! Your profile is complete.'),
            'data' => [
                'profile_completed' => true,
                'user' => new CandidateResource($candidate->fresh()),
            ],
        ]);
    }

    private function notCandidate()
    {
        return response()->json(['status' => false, 'message' => __('Only candidates have this form.')], 403);
    }
}
