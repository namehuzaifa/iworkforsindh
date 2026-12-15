<?php

namespace App\Http\Middleware\Api;

use App\Services\Candidate\ProfileCompletionService;
use Closure;
use Illuminate\Http\Request;

/**
 * The app's side of "Complete your profile": once the new app is out
 * (MOBILE_APP_STRICT_SIGNUP=true), a candidate without a complete profile
 * gets 403 + profile_incomplete from the candidate APIs and the app opens
 * the complete-profile screen. Off, older app versions keep working.
 */
class CandidateProfileApiMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! config('mobileapp.strict_signup')) {
            return $next($request);
        }

        $user = $request->user();
        $candidate = $user && $user->role === 'candidate' ? $user->candidate : null;

        if ($candidate && ! $this->open($request) && ! ProfileCompletionService::isComplete($user)) {
            return response()->json([
                'status' => false,
                'profile_incomplete' => true,
                'message' => __('Please complete your profile first.'),
            ], 403);
        }

        return $next($request);
    }

    /** The form itself, the profile, and closing the account are always open. */
    private function open(Request $request): bool
    {
        $path = trim($request->path(), '/');

        return in_array($path, ['api/candidate', 'api/candidate/complete-profile'], true)
            || ($path === 'api/candidate/settings' && ($request->isMethod('get') || $request->input('type') === 'account-delete'));
    }
}
