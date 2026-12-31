<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\JobFormRequest;
use App\Http\Traits\JobAble;
use App\Imports\JobsImport;
use App\Models\AppliedJob;
use App\Models\Benefit;
use App\Models\CandidateJobAlert;
use App\Models\Company;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobPostingLog;
use App\Models\JobRole;
use App\Models\JobType;
use App\Models\SalaryType;
use App\Models\Skill;
use App\Models\Tag;
use App\Models\TeamMember;
use App\Notifications\JobApprovalNotification;
use App\Notifications\Website\Candidate\RelatedJobNotification;
use App\Services\Admin\Job\DuplicateJobService;
use App\Services\Admin\Job\JobCreateService;
use App\Services\Admin\Job\JobListService;
use App\Services\Admin\Job\JobUpdateService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Location\Entities\Country;

class JobController extends Controller
{
    use JobAble;

    public function __construct()
    {
        $this->middleware('access_limitation')->only(['destroy', 'clone']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try {
            abort_if(! userCan('job.view'), 403);

            $jobs = (new JobListService)->execute($request);
            $job_types = JobType::all();
            $companies = Company::with('user:id,name')->get(['id', 'user_id']);
            $edited_jobs = Job::edited()->count();
            // "Posted by" filter: team members who have posted jobs, each with
            // the number of jobs the filter would list for them
            $team_members = TeamMember::whereHas('postingLogs')->orderBy('name')->get(['id', 'name', 'is_active']);
            [$posted_counts, $no_member_count] = $this->postedByCounts();

            return view('backend.Job.index', [
                'jobs' => $jobs,
                'job_types' => $job_types,
                'companies' => $companies,
                'edited_jobs' => $edited_jobs,
                'team_members' => $team_members,
                'posted_counts' => $posted_counts,
                'no_member_count' => $no_member_count,
                'locations' => $this->locationOptions(),
            ]);
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Job counts for the "Posted By" filter, counted as the list counts them
     * (edit copies left out, every status): [team member id => jobs] and
     * the jobs with no team member.
     */
    private function postedByCounts(): array
    {
        $counts = JobPostingLog::query()
            ->join('jobs', 'jobs.id', '=', 'job_posting_logs.job_id')
            ->where('jobs.waiting_for_edit_approval', false)
            ->whereNotNull('job_posting_logs.team_member_id')
            ->groupBy('job_posting_logs.team_member_id')
            ->selectRaw('job_posting_logs.team_member_id, COUNT(*) AS total')
            ->toBase()
            ->pluck('total', 'team_member_id')
            ->map(fn ($total) => (int) $total)
            ->all();

        $none = Job::withoutEdited()->whereDoesntHave('postingLog.teamMember')->count();

        return [$counts, $none];
    }

    /**
     * Job counts for the "Location" filter: Pakistan, other countries and
     * jobs with no country chosen (as in the list: edit copies left out).
     */
    private function locationOptions(): array
    {
        $rows = Job::withoutEdited()
            ->selectRaw("LOWER(TRIM(COALESCE(country, ''))) AS country_key, MIN(TRIM(country)) AS country_name, COUNT(*) AS total")
            ->groupBy('country_key')
            ->toBase()
            ->get();

        $options = ['pakistan' => 0, 'outside' => 0, 'none' => 0, 'countries' => []];

        foreach ($rows as $row) {
            if ($row->country_key === '') {
                $options['none'] += $row->total;
            } elseif ($row->country_key === 'pakistan') {
                $options['pakistan'] += $row->total;
            } else {
                $options['outside'] += $row->total;
                $options['countries'][$row->country_name] = (int) $row->total;
            }
        }

        ksort($options['countries'], SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try {
            abort_if(! userCan('job.create'), 403);

            $data['countries'] = Country::all();
            $data['companies'] = Company::with('user:id,name')->get();
            $data['job_category'] = JobCategory::all()->sortBy('name');
            $data['job_roles'] = JobRole::all()->sortBy('name');
            $data['experiences'] = Experience::all();
            $data['job_types'] = JobType::all();
            $data['salary_types'] = SalaryType::all();
            $data['educations'] = Education::all();
            $data['benefits'] = Benefit::whereNull('company_id')->get()->sortBy('name');
            $data['tags'] = Tag::all()->sortBy('name');
            $data['skills'] = Skill::all()->sortBy('name');

            return view('backend.Job.create', $data);
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    public function jobStatusChange(Job $job, Request $request)
    {
        try {
            abort_if(! userCan('job.update'), 403);

            $job->update([
                'status' => $request->status,
            ]);

            if ($request->status == 'active') {
                if ($job->company) {
                    Notification::send($job->company->user, new JobApprovalNotification($job));
                }

                $candidates = CandidateJobAlert::where('job_role_id', $job->role_id)->get();

                foreach ($candidates as $candidate) {
                    if ($candidate->candidate->received_job_alert) {
                        $candidate->candidate->user->notify(new RelatedJobNotification($job));
                    }
                }
            }

            flashSuccess(__('job_status_changed'));

            return back();
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    public function bulkJobStatusChange(Request $request)
    {
        try {
            abort_if(! userCan('job.update'), 403);

            $request->validate([
                'job_ids'   => 'required|array',
                'job_ids.*' => 'exists:jobs,id',
                'status'    => 'required|string'
            ]);

            // Bulk Update (Single Query ⚡)
            Job::whereIn('id', $request->job_ids)
                ->update(['status' => $request->status]);

            // The bulk update skips model events, so queue the job alert
            // pushes here. Jobs that were already live are skipped by the
            // push itself (push_sent_at is set).
            if ($request->status === 'active') {
                foreach ($request->job_ids as $jobId) {
                    \App\Services\Push\JobAlertPushService::queue((int) $jobId);
                }
            }

            flashSuccess(__('job_status_changed'));
            return back();

        } catch (\Exception $e) {

            flashError('An error occurred: ' . $e->getMessage());
            return back();
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(JobFormRequest $request)
    {
        try {
            abort_if(! userCan('job.create'), 403);
            (new JobCreateService)->execute($request);

            flashSuccess(__('job_created_successfully'));

            return redirect()->route('job.index');
        } catch (\Exception $e) {
            report($e);
            flashError('An error occurred: '.$e->getMessage());

            return back()->withInput();
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show(Job $job)
    {
        try {
            abort_if(! userCan('job.view'), 403);

            return view('backend.Job.show', compact('job'));
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit(Job $job)
    {
        try {
            abort_if(! userCan('job.update'), 403);

            $data['companies'] = Company::with('user:id,name')->get();
            $data['job_category'] = JobCategory::all()->sortBy('name');
            $data['job_roles'] = JobRole::all()->sortBy('name');
            $data['experiences'] = Experience::all();
            $data['job_types'] = JobType::all();
            $data['salary_types'] = SalaryType::all();
            $data['educations'] = Education::all();
            $data['benefits'] = Benefit::whereNull('company_id')->get()->sortBy('name');
            $data['tags'] = Tag::all()->sortBy('name');
            $job->load('tags', 'benefits', 'company');
            $data['job'] = $job;
            $data['lat'] = $job->lat ? floatval($job->lat) : floatval(setting('default_lat'));
            $data['long'] = $job->long ? floatval($job->long) : floatval(setting('default_long'));
            $data['skills'] = Skill::all()->sortBy('name');

            return view('backend.Job.edit', $data);
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function update(JobFormRequest $request, Job $job)
    {
        try {
            abort_if(! userCan('job.update'), 403);

            (new JobUpdateService)->execute($request, $job);

            flashSuccess(__('job_updated_successfully'));

            return back();
        } catch (\Exception $e) {
            report($e);
            flashError('An error occurred: '.$e->getMessage());

            return back()->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy(Job $job)
    {
        try {
            abort_if(! userCan('job.delete'), 403);

            if ($job->delete()) {
                flashSuccess(__('job_deleted_successfully'));

                return back();
            } else {
                flashError(__('something_went_wrong'));

                return back();
            }
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Bulk delete from the job list.
     *
     * Goes through the same service as the duplicate cleanup so that the
     * deletion is audited, the rows in company_question_job that no foreign
     * key covers are removed, and anything a candidate has already applied to
     * or bookmarked is left alone unless it is deleted deliberately, one job
     * at a time.
     */
    public function deleteSelected(Request $request, DuplicateJobService $service)
    {
        abort_if(! userCan('job.delete'), 403);

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $service->delete($request->ids);

        $message = __(':count job(s) deleted.', ['count' => $result['done']]);

        if ($result['skipped'] > 0) {
            $message .= ' '.__(':count skipped because candidates have applied to or bookmarked them.', [
                'count' => $result['skipped'],
            ]);
        }

        return response()->json([
            'deleted' => $result['done'],
            'skipped' => $result['skipped'],
            'message' => $message,
        ]);
    }

    public function clone(Job $job)
    {
        try {
            abort_if(! userCan('job.create'), 403);

            $newJob = $job->replicate();
            $newJob->created_at = now();
            $newJob->slug = Str::slug($job->title).'-'.time().'-'.uniqid();

            // A clone is an exact copy of a live job. Publishing it straight
            // away would put two identical listings on the site, so it waits
            // for approval and starts its view count from zero.
            $newJob->status = 'pending';
            $newJob->total_views = 0;
            $newJob->save();

            flashSuccess(__('job_cloned_successfully'));

            return back();
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Edited Approval job list
     */
    public function editedJobList(Request $request)
    {
        try {
            abort_if(! userCan('job.view'), 403);

            $query = Job::latest()->edited();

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
                $query->whereHas('category', function ($q) use ($request) {
                    $q->where('slug', $request->job_category);
                });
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

            $jobs = $query->with(['experience', 'job_type'])->paginate(15);
            $jobs->appends($request->all());

            $job_categories = JobCategory::all()->sortBy('name');
            $experiences = Experience::all();
            $job_types = JobType::all();

            return view('backend.Job.edited_jobs', compact('jobs', 'job_categories', 'experiences', 'job_types'));
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Show Edited job
     */
    public function editedShow(Job $job)
    {
        try {
            $parent_job = Job::FindOrFail($job->parent_job_id);

            return view('backend.Job.show_edited', compact('parent_job', 'job'));
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Show Edited job
     */
    public function editedApproved(Job $job)
    {
        try {
            $main_job = Job::FindOrFail($job->parent_job_id);

            $main_job->update([
                'title' => $job->title,
                'category_id' => $job->category_id,
                'role_id' => $job->role_id,
                'education_id' => $job->education_id,
                'experience_id' => $job->experience_id,
                'salary_mode' => $job->salary_mode,
                'custom_salary' => $job->custom_salary,
                'min_salary' => $job->min_salary,
                'max_salary' => $job->max_salary,
                'salary_type_id' => $job->salary_type_id,
                'deadline' => Carbon::parse($job->deadline)->format('Y-m-d'),
                'job_type_id' => $job->job_type_id,
                'vacancies' => $job->vacancies,
                'apply_on' => $job->apply_on,
                'apply_email' => $job->apply_email,
                'apply_url' => $job->apply_url,
                'description' => $job->description,
                'is_remote' => $job->is_remote,
                'is_internship' => $job->is_internship,
                'is_women_only' => $job->is_women_only,

                // map deatils
                'address' => $job->address,
                'neighborhood' => $job->neighborhood,
                'locality' => $job->locality,
                'place' => $job->place,
                'district' => $job->district,
                'postcode' => $job->postcode,
                'region' => $job->region,
                'country' => $job->country,
                'long' => $job->long,
                'lat' => $job->lat,
            ]);

            $job->delete();

            flashSuccess(__('job_changes_applied_successfully'));

            return redirect()->route('admin.job.edited.index');
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    public function bulkImport(Request $request)
    {
        $request->validate([
            'import_file' => 'required|mimes:csv,xlsx,xls',
            'company' => 'required|exists:companies,id',
        ]);

        try {
            Excel::import(new JobsImport($request->company), $request->import_file);

            flashSuccess('Jobs imported successfully');

            return back();
        } catch (\Throwable $th) {
            flashError($th->getMessage());

            return back();
        }
    }

    public function appliedJobs()
    {
        $applied_jobs = AppliedJob::paginate(10);
        $companies = Company::with('user:id,name')->get(['id', 'user_id']);

        return view('backend.Job.applied_index', [
            'applied_jobs' => $applied_jobs,
            'companies' => $companies,
        ]);
    }

    public function appliedJobsShow(AppliedJob $applied_job)
    {
        return view('backend.Job.applied_job_show', [
            'applied_job' => $applied_job,
        ]);
    }
}
