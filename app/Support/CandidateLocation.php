<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Where a candidate lives: one of the Sindh districts (JobLocation) or, for
 * someone outside Sindh, a city typed by name. "Complete your profile" and
 * the admin candidate form both save it this way, so the admin list,
 * profile page and export read the same columns.
 */
class CandidateLocation
{
    /** The "Other city (outside Sindh)" choice. */
    public const OTHER = 'other';

    public static function rules(): array
    {
        return [
            'district' => ['required', Rule::in([...JobLocation::ids(), self::OTHER])],
            'other_city' => ['nullable', 'required_if:district,'.self::OTHER, 'string', 'min:2', 'max:60', 'regex:/^[\pL\s.\'-]+$/u'],
        ];
    }

    public static function messages(): array
    {
        return [
            'district.required' => __('Choose the district or city.'),
            'other_city.required_if' => __('Enter the city name.'),
            'other_city.regex' => __('The city name can only have letters.'),
        ];
    }

    /** The candidates table's location columns for a district id or "other" + city name. */
    public static function columns(string $district, ?string $otherCity): array
    {
        if ($district !== self::OTHER) {
            $place = JobLocation::forCity($district);

            return [
                'country' => $place['country'],
                'region' => $place['region'],
                'district' => $place['district'],
                'place' => $place['place'],
                'exact_location' => $place['exact_location'],
                'address' => Str::slug($place['region'].'-'.$place['country']),
                'lat' => $place['lat'],
                'long' => $place['lng'],
            ];
        }

        $city = Str::title(trim(preg_replace('/\s+/u', ' ', (string) $otherCity)));

        return [
            'country' => 'Pakistan',
            'region' => '',
            'district' => $city,
            'place' => $city,
            'exact_location' => $city.',Pakistan',
            'address' => 'pakistan',
            'lat' => null,
            'long' => null,
        ];
    }

    /** [district id or "other", other city name] for what a candidate has stored. */
    public static function choiceOf($candidate): array
    {
        $stored = trim((string) ($candidate->district ?: $candidate->place));
        if ($stored === '') {
            return [null, null];
        }

        foreach (JobLocation::options() as $id => $label) {
            if (strcasecmp($label, $stored) === 0) {
                return [$id, null];
            }
        }

        return [self::OTHER, $stored];
    }
}
