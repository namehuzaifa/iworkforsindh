<?php

namespace App\Services\Admin\Job;

use App\Models\Job;

class JobListService
{
    /**
     * Get job list
     */
    public function execute($request): mixed
    {
        $query = Job::query()->with('role', 'category', 'salary_type', 'company');

        // keyword
        if ($request->title && $request->title != null) {
            $query->where('title', 'LIKE', "%$request->title%");
        }

        // status
        if ($request->status && $request->status != null) {
            if ($request->status != 'all') {
                $query->where('status', $request->status);
            }
        }

        // job_category
        if ($request->job_category && $request->job_category != null) {
            $query->where('category_id', $request->job_category);
        }

        // experience
        if ($request->experience && $request->experience != null) {
            $query->whereHas('experience', function ($q) use ($request) {
                $q->where('slug', $request->experience);
            });
        }

        // job_type
        if ($request->job_type && $request->job_type != null) {
            $query->whereHas('job_type', function ($q) use ($request) {
                $q->where('slug', $request->job_type);
            });
        }

        // filter_by
        if ($request->filter_by && $request->filter_by != null) {
            $query->where('status', $request->filter_by);
        }

        // location: pakistan, outside (another country), none (no country
        // chosen), or one country by name
        $location = trim((string) $request->location);
        if ($location === 'pakistan') {
            $query->whereRaw("LOWER(TRIM(country)) = 'pakistan'");
        } elseif ($location === 'outside') {
            $query->whereRaw("TRIM(country) <> ''")->whereRaw("LOWER(TRIM(country)) <> 'pakistan'");
        } elseif ($location === 'none') {
            $query->where(fn ($q) => $q->whereNull('country')->orWhereRaw("TRIM(country) = ''"));
        } elseif ($location !== '') {
            $query->whereRaw('LOWER(TRIM(country)) = ?', [mb_strtolower($location)]);
        }

        // posted_by: a team member's id, or "none" for jobs without one
        // (the "Posted By" column shows a dash for those)
        $postedBy = (string) $request->posted_by;
        if ($postedBy === 'none') {
            $query->whereDoesntHave('postingLog.teamMember');
        } elseif (ctype_digit($postedBy)) {
            $query->whereHas('postingLog', fn ($q) => $q->where('team_member_id', (int) $postedBy));
        }

        // postingLog is eager loaded so the "posted by" column does not fire a
        // query per row; it stays null for companies without job tracking.
        $jobs = $query->withoutEdited()
            ->with(['experience', 'job_type', 'category', 'postingLog.teamMember', 'postingLog.source'])
            ->latest()
            ->paginate(15);
        $jobs->appends($request->all());

        return $jobs;
    }
}
