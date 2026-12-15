<?php

namespace App\Http\Requests;

use App\Support\CompanyLocation;
use App\Support\PakistanId;
use Illuminate\Foundation\Http\FormRequest;

class CompanyCreateFormRequest extends FormRequest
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
            'username' => 'sometimes|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required',
            'contact_phone' => 'required',
            'contact_email' => 'required',
            'organization_type_id' => 'required',
            'industry_type_id' => 'required',
            'team_size_id' => 'nullable',
            'establishment_date' => 'nullable',
            'website' => 'nullable|url|max:255',
            // the account's NTN (kept in place of a CNIC) and mobile number, as on sign-up
            'ntn' => PakistanId::ntnRules(),
            'phone' => PakistanId::rules()[0]['phone'],
        ] + CompanyLocation::rules(null);
    }

    public function messages()
    {
        $phone = array_filter(PakistanId::rules()[1], fn ($key) => str_starts_with($key, 'phone.'), ARRAY_FILTER_USE_KEY);

        return PakistanId::ntnMessages() + [
            'phone.required' => __('Enter the company\'s mobile number.'),
        ] + $phone + CompanyLocation::messages();
    }

    /** NTN typed with or without the dash, mobile number as 03001234567 */
    protected function prepareForValidation()
    {
        $this->merge(PakistanId::normalizeInput($this->only('ntn', 'phone')));
    }
}
