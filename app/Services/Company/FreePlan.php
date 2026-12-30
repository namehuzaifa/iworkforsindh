<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\UserPlan;
use Illuminate\Support\Facades\DB;
use Modules\Plan\Entities\Plan;

/**
 * Posting jobs is free, so no company has to choose a plan: one without a
 * plan gets the free plan by itself. A plan a company already has is never
 * touched.
 */
class FreePlan
{
    /** The company's plan; null only when it has none and the admin offers no free plan. */
    public static function ensure(Company $company): ?UserPlan
    {
        if ($company->userPlan) {
            return $company->userPlan;
        }

        if (! $plan = self::plan()) {
            return null;
        }

        $userPlan = DB::transaction(function () use ($company, $plan) {
            // two requests at the same moment must not make two plans
            Company::whereKey($company->id)->lockForUpdate()->value('id');

            return UserPlan::where('company_id', $company->id)->first() ?? UserPlan::create([
                'company_id' => $company->id,
                'plan_id' => $plan->id,
                'job_limit' => $plan->job_limit,
                'featured_job_limit' => $plan->featured_job_limit,
                'highlight_job_limit' => $plan->highlight_job_limit,
                'candidate_cv_view_limit' => $plan->candidate_cv_view_limit,
                'candidate_cv_view_limitation' => $plan->candidate_cv_view_limitation,
            ]);
        });

        $company->setRelation('userPlan', $userPlan);

        return $userPlan;
    }

    /** The admin's default plan if it is free, else the first free one. */
    private static function plan(): ?Plan
    {
        $free = Plan::where('price', 0)->orderBy('id')->get();

        return $free->firstWhere('id', setting('default_plan')) ?? $free->first();
    }
}
