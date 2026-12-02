<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use F9Web\ApiResponseHelpers;

/**
 * Candidates following companies from the app. Same table as the website's
 * company bookmark (bookmark_candidate_company); followers get a push when the
 * company posts a job.
 */
class FollowCompanyController extends Controller
{
    use ApiResponseHelpers;

    public function index()
    {
        $candidate = auth('sanctum')->user()->candidate;
        abort_if(! $candidate, 403, 'Only candidates can follow companies.');

        $companies = $candidate->bookmarkCompanies()
            ->with('user:id,name')
            ->get()
            ->map(fn (Company $company) => [
                'id' => $company->id,
                'name' => $company->user?->name,
                'logo' => $company->logo_url,
            ]);

        return $this->respondWithSuccess(['data' => $companies]);
    }

    public function toggle(Company $company)
    {
        $candidate = auth('sanctum')->user()->candidate;
        abort_if(! $candidate, 403, 'Only candidates can follow companies.');

        $result = $company->bookmarkCandidateCompany()->toggle($candidate->id);
        $following = ! empty($result['attached']);

        return $this->respondWithSuccess([
            'data' => [
                'message' => $following ? 'Company followed' : 'Company unfollowed',
                'following' => $following,
            ],
        ]);
    }
}
