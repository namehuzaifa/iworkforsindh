<?php

namespace App\Services\Admin\Job;

use App\Http\Traits\JobAble;
use App\Models\Benefit;
use App\Models\Job;
use App\Models\Skill;
use App\Models\Tag;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JobCreateService
{
    use JobAble;

    /**
     * Create job
     *
     * All or nothing: if any part cannot be saved, no half-made job is left
     * behind for the next try to duplicate.
     *
     * @return Job $jobCreated
     */
    public function execute($request): Job
    {
        return DB::transaction(fn () => $this->create($request));
    }

    private function create($request): Job
    {
        // Highlight & featured
        $highlight = $request->badge == 'highlight' ? 1 : 0;
        $featured = $request->badge == 'featured' ? 1 : 0;

        $setting = loadSetting();
        $featured_days = $setting->featured_job_days > 0 ? now()->addDays($setting->featured_job_days)->format('Y-m-d') : null;
        $highlight_days = $setting->highlight_job_days > 0 ? now()->addDays($setting->highlight_job_days)->format('Y-m-d') : null;

        if ($request->get('company_id')) {
            $companyId = $request->get('company_id');
            $companyName = null;
        } else {
            $companyId = null;
            $companyName = $request->get('company_name');
        }

        // Job create
        $jobCreated = Job::create([
            'title' => $request->title,
            'company_id' => $companyId,
            'company_name' => $companyName,
            'category_id' => $request->category_id,
            'role_id' => $request->role_id,
            'salary_mode' => $request->salary_mode,
            'custom_salary' => $request->custom_salary,
            'min_salary' => $request->min_salary,
            'max_salary' => $request->max_salary,
            'salary_type_id' => $request->salary_type,
            'deadline' => Carbon::parse($request->deadline)->format('Y-m-d'),
            'education_id' => $request->education,
            'experience_id' => $request->experience,
            'job_type_id' => $request->job_type,
            'vacancies' => $request->vacancies,
            'apply_on' => $request->apply_on,
            'apply_email' => $request->apply_email ?? null,
            'apply_url' => $request->apply_url ?? null,
            'description' => $request->description,
            'featured' => $featured,
            'highlight' => $highlight,
            'featured_until' => $featured_days,
            'highlight_until' => $highlight_days,
            'is_remote' => $request->is_remote ?? 0,
            'is_internship' => $request->boolean('is_internship'),
            'is_women_only' => $request->boolean('is_women_only'),
        ]);

        // Benefits insert
        $benefits = $request->benefits ?? null;
        if ($benefits) {
            $this->jobBenefitsInsert(JobOptionIds::from(Benefit::class, $benefits, true), $jobCreated);
        }

        // Tags insert
        $tags = $request->tags ?? null;
        if ($tags) {
            $this->jobTagsInsert(JobOptionIds::from(Tag::class, $tags), $jobCreated);
        }

        // skills insert
        $skills = $request->skills ?? null;
        if ($skills) {
            $this->jobSkillsInsert(JobOptionIds::from(Skill::class, $skills), $jobCreated);
        }

        // location insert
        updateMap($jobCreated);

        return $jobCreated;
    }
}
