<?php

namespace App\Services\Website;

use App\Models\Job;
use App\Models\JobType;
use Illuminate\Support\Collection;

/** "Latest Jobs" on the home page of the new design: the newest jobs of each tab. */
class HomeJobTabs
{
    private const PER_TAB = 6;

    /** @return array<string, array{label: string, url: string, jobs: Collection}> */
    public function get(): array
    {
        $tabs = ['all' => ['label' => __('All Jobs'), 'url' => route('website.job'), 'jobs' => $this->latest()]];

        // "Govt Job", "Pvt Job"… as the admin named them
        foreach (JobType::all() as $type) {
            $jobs = $this->latest(fn ($query) => $query->where('job_type_id', $type->id));
            if ($jobs->isNotEmpty()) {
                $tabs['type-'.$type->id] = ['label' => $type->name, 'url' => route('website.job', ['job_type' => $type->name]), 'jobs' => $jobs];
            }
        }

        $tabs['internships'] = [
            'label' => __('Internships'),
            'url' => route('website.job', ['is_internship' => 1]),
            'jobs' => $this->latest(fn ($query) => $query->where('is_internship', true)),
        ];

        return $tabs;
    }

    private function latest(?callable $where = null): Collection
    {
        $candidateId = auth('user')->user()?->candidate?->id;

        return Job::query()->withoutEdited()->active()
            ->when($where, $where)
            ->with('company.user', 'job_type', 'category')
            ->withCount(['bookmarkJobs as bookmarked' => fn ($query) => $query->where('candidate_id', $candidateId ?? 0)])
            ->latest()->latest('id')->take(self::PER_TAB)->get();
    }
}
