<?php

namespace App\Http\Middleware;

use App\Services\Candidate\ProfileCompletionService;
use Closure;
use Illuminate\Http\Request;

/**
 * A candidate fills in "Complete your profile" (photo, CNIC, mobile, gender,
 * date of birth, district, education, experience, profession) before using
 * the candidate dashboard. Candidates who registered before this page
 * existed go straight in when their profile already has every detail;
 * otherwise they are sent there and asked only for what is missing.
 */
class CandidateProfileCompletion
{
    /** Pages a candidate can open before the profile is complete. */
    private const OPEN = ['candidate.complete-profile', 'candidate.complete-profile.store'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $candidate = $user && $user->role === 'candidate' ? $user->candidate : null;

        if ($candidate && ! $request->routeIs(...self::OPEN) && ! $this->closingAccount($request) && ! ProfileCompletionService::isComplete($user)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Please complete your profile first.'), 'redirect' => route('candidate.complete-profile')], 403);
            }

            return redirect()->route('candidate.complete-profile');
        }

        return $next($request);
    }

    /** Closing the account is always allowed, profile or not. */
    private function closingAccount(Request $request): bool
    {
        return $request->routeIs('candidate.settingUpdate') && $request->input('type') === 'account-delete';
    }
}
