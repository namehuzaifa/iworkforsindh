<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\Candidate\ProfileCompletionService;
use Illuminate\Http\Request;

/**
 * "Complete your profile": the details every candidate gives before using
 * the dashboard, so admins and employers see a real profile. Candidates
 * who registered earlier fill it in at their next visit, with what they
 * already gave filled in for them. The app has the same form
 * (Api\CandidateProfileCompletionController); both use ProfileCompletionService.
 */
class CandidateProfileCompletionController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $candidate = $user->candidate;

        return view('frontend.pages.candidate.complete-profile', ProfileCompletionService::options() + [
            'user' => $user,
            'candidate' => $candidate,
            'hasPhoto' => (bool) $candidate->getRawOriginal('photo'),
            'selected' => ProfileCompletionService::values($user, $candidate),
            'asks' => ProfileCompletionService::asks($user, $candidate),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $candidate = $user->candidate;

        ProfileCompletionService::normalize($request);
        [$rules, $messages] = ProfileCompletionService::rules($user, $candidate);
        $request->validate($rules, $messages);

        ProfileCompletionService::save($request, $user, $candidate);

        flashSuccess(__('Thank you! Your profile is complete.'));

        return redirect()->route('candidate.dashboard');
    }
}
