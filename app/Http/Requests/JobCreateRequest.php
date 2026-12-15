<?php

namespace App\Http\Requests;

use App\Support\JobLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'category_id' => 'required',
            'role_id' => 'required',
            'experience' => 'required',
            'education' => 'required',
            'job_type' => 'required',
            'vacancies' => 'required',
            'salary_mode' => 'required',
            'custom_salary' => 'required_if:salary_mode,==,custom',
            'min_salary' => 'nullable|numeric',
            'max_salary' => 'nullable|numeric',
            'salary_type' => 'required',
            'deadline' => 'required|date',
            'description' => 'required|string|min:50',
            'featured' => 'nullable|numeric',
            'is_remote' => 'nullable|numeric',
            'is_internship' => 'sometimes|boolean',
            'is_women_only' => 'sometimes|boolean',
            'apply_on' => 'required',
            // Sindh city from the dropdown. On edit it may be left empty to
            // keep the job's current location.
            'job_city' => [$this->isMethod('PUT') ? 'nullable' : 'required', Rule::in(JobLocation::jobIds())],

            // Only the in-house accounts record who posted and where the job
            // came from; for every other company these stay optional and the
            // fields are not even rendered. They are only asked for when the
            // job is first posted; on edit they are shown locked and never sent.
            'team_member_id' => [Rule::requiredIf($this->tracksJobPosting()), 'nullable', 'exists:team_members,id'],
            'job_source_id' => [Rule::requiredIf($this->tracksJobPosting()), 'nullable', 'exists:job_sources,id'],
            'source_note' => 'nullable|string|max:255',
        ];
    }

    public function messages()
    {
        return [
            'team_member_id.required' => __('Please select who is posting this job.'),
            'job_source_id.required' => __('Please select where this job came from.'),
        ];
    }

    public function attributes()
    {
        return [
            'job_city' => __('city'),
        ];
    }

    /**
     * The job services save session('location') onto the job (updateMap),
     * so the chosen city goes there. With no city (edit, keep current
     * location) anything left in the session is dropped so the job's
     * location stays as it is.
     */
    protected function passedValidation()
    {
        $location = JobLocation::forCity($this->input('job_city'));

        if ($location) {
            session()->put('location', $location);
        } else {
            session()->forget('location');
        }
    }

    protected function tracksJobPosting(): bool
    {
        if ($this->isMethod('PUT')) {
            return false;
        }

        return (bool) optional(currentCompany())->is_job_tracking;
    }
}
