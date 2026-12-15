<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * Where a company is: one of the Sindh districts, or a city outside Sindh
 * typed by name (the same choice as a candidate's, CandidateLocation). The
 * company forms show it as a dropdown in place of the old map picker, which
 * opened in the wrong country. Once a company has a location, leaving the
 * dropdown on "Keep current location" leaves it as it is.
 */
class CompanyLocation
{
    /** The location the company already has, as shown ("Karachi,Sindh,Pakistan"), or null. */
    public static function current($company): ?string
    {
        $text = trim((string) ($company?->exact_location ?: $company?->district));

        return $text !== '' ? $text : null;
    }

    /** Rules for the dropdown: a place must be chosen unless the company already has one. */
    public static function rules($company): array
    {
        return [
            'district' => [self::current($company) ? 'nullable' : 'required', Rule::in([...JobLocation::ids(), CandidateLocation::OTHER])],
            'other_city' => CandidateLocation::rules()['other_city'],
        ];
    }

    public static function messages(): array
    {
        return ['district.required' => __('Choose the city where the company is.')] + CandidateLocation::messages();
    }

    /** Save the chosen place on the company; an empty choice keeps its current location. */
    public static function apply($company, ?string $district, ?string $otherCity): void
    {
        if (! $company || blank($district)) {
            return;
        }

        $company->forceFill(CandidateLocation::columns($district, $otherCity) + [
            // left over from the map picker
            'neighborhood' => '', 'locality' => '', 'postcode' => '',
        ])->save();
    }
}
