<?php

namespace App\Http\Requests;

use App\Support\JobLocation;
use App\Support\JobSalary;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobFormRequest extends FormRequest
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

    protected function prepareForValidation()
    {
        JobSalary::prepare($this);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        if ($this->method() == 'PUT') {
            return [
                'title' => 'required|string|max:255',
                'company_id' => 'nullable',
                'company_name' => 'required_if:company_id,null',
                'category_id' => 'required|numeric',
                'role_id' => 'required|numeric',
                'experience' => 'required',
                'education' => 'required',
                'vacancies' => 'required|string',
                'job_type' => 'required',
                'salary_mode' => 'required',
                'custom_salary' => 'required_if:salary_mode,==,custom',
                ...JobSalary::rules($this),
                'salary_type' => 'required',
                'deadline' => 'required|date',
                'description' => 'required|string|min:50',
                'apply_on' => 'required|in:app,email,custom_url',
                'apply_email' => 'nullable|required_if:apply_on,email|email',
                'apply_url' => 'nullable|required_if:apply_on,custom_url|url',
                'featured' => 'nullable|numeric',
                'highlight' => 'nullable|numeric',
                'is_remote' => 'nullable|numeric',
                'is_internship' => 'sometimes|boolean',
                'is_women_only' => 'sometimes|boolean',
                // Empty keeps the job's current location.
                'job_city' => ['nullable', Rule::in(JobLocation::jobIds())],
            ];
        } elseif ($this->method() == 'POST') {
            return [
                'title' => 'required|string|max:255',
                'company_name' => 'required_if:company_id,null',
                'company_id' => 'required_if:company_name,null',
                'category_id' => 'required|numeric',
                'role_id' => 'required|numeric',
                'experience' => 'required',
                'education' => 'required|numeric',
                'vacancies' => 'required|string',
                'job_type' => 'nullable',
                'salary_mode' => 'required',
                'custom_salary' => 'required_if:salary_mode,==,custom',
                ...JobSalary::rules($this),
                'salary_type' => 'nullable',
                'deadline' => 'required|date',
                'description' => 'required|string|min:50',
                'apply_on' => 'required|in:app,email,custom_url',
                'apply_email' => 'nullable|required_if:apply_on,email|email',
                'apply_url' => 'nullable|required_if:apply_on,custom_url|url',
                'featured' => 'nullable|numeric',
                'highlight' => 'nullable|numeric',
                'is_remote' => 'nullable|numeric',
                'is_internship' => 'sometimes|boolean',
                'is_women_only' => 'sometimes|boolean',
                'job_city' => ['required', Rule::in(JobLocation::jobIds())],
            ];
        }
    }

    public function attributes()
    {
        return [
            'job_city' => __('city'),
            'apply_on' => __('receive_applications'),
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
}
