<?php

namespace App\Services\API\Website;

use App\Models\Company;
use App\Models\IndustryTypeTranslation;
use App\Models\OrganizationTypeTranslation;
use App\Models\Setting;
use App\Support\JobAttributeFilter;
use F9Web\ApiResponseHelpers;
use Modules\Location\Entities\Country;

class CompanyListService
{
    use ApiResponseHelpers;

    public function execute($request)
    {
        if (auth('sanctum')->check() && auth('sanctum')->user()->role == 'company') {
            return $this->respondError(__('unauthorized_access'));
        }

        $query = Company::with('user', 'user.contactInfo', 'industry.translations', 'organization.translations')->withCount([
            'jobs as activejobs' => function ($q) {
                $q->where('status', 'active');

                $selected_country = request()->header('selected_country');
                if ($selected_country && $selected_country != null && $selected_country != 'all') {
                    $q->where('country', 'LIKE', "%$selected_country%");
                } else {

                    $setting = Setting::first();
                    if ($setting->app_country_type == 'single_base') {
                        if ($setting->app_country) {

                            $country = Country::where('id', $setting->app_country)->first();
                            if ($country) {
                                $q->where('country', 'LIKE', "%$country->name%");
                            }
                        }
                    }
                }
            },
        ])->withCount([
            'bookmarkCandidateCompany as candidatemarked' => function ($q) {
                $q->where('user_id', auth('sanctum')->id());
            },
        ])
            ->withCasts(['candidatemarked' => 'boolean'])->active();

        // Keyword search
        if ($request->has('keyword') && $request->keyword != null) {
            $keyword = $request->keyword;
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->where('name', 'LIKE', "%$keyword%");
            });
        }

        // location: a place name and/or a point (see applyLocation)
        $this->applyLocation($query, $request);

        // industry_type / organization_type: the id (as /api/industry-types and
        // /api/organization-types list it) or the name, like the job filters.
        // A value that matches nothing returns no companies.
        foreach ([
            'industry_type' => ['industry_type_id', IndustryTypeTranslation::class],
            'organization_type' => ['organization_type_id', OrganizationTypeTranslation::class],
        ] as $param => [$column, $translation]) {
            $value = $request->input($param);

            if ($value === null || $value === '') {
                continue;
            }

            $id = JobAttributeFilter::resolveId($translation, $column, $value);

            if ($id === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where($column, $id);
            }
        }
        // sortBy search
        if ($request->has('sortBy') && $request->sortBy) {
            if ($request->sortBy == 'latest') {
                $query->latest();
            } else {
                $query->oldest();
            }
        } else {
            $query->latest();
        }

        $paginate = $request->has('paginate') ? $request->paginate : 12;

        if ($request->input('sort') === 'activejobs') {
            // Most active jobs first, replacing the date order above
            $query->reorder()->orderByDesc('activejobs');
        } else {
            $query->latest('activejobs');
        }

        // id last, so companies with equal values keep one order and a
        // company never shows on two pages or on none
        return $query->orderByDesc('id')
            ->paginate($paginate)
            ->withQueryString()
            ->through(function ($data) {
                return [
                    'id' => $data->id,
                    'name' => $data->user->name,
                    'username' => $data->user->username,
                    'country' => $data->country,
                    'logo_url' => $data->logo_url,
                    'activejobs' => $data->activejobs,
                    'industry_type' => $data->industry ? ['id' => $data->industry->id, 'name' => $data->industry->name] : null,
                    'organization_type' => $data->organization ? ['id' => $data->organization->id, 'name' => $data->organization->name] : null,
                ];
            });
    }

    /**
     * location: a place name such as Karachi, Hyderabad or Sindh, matched
     * (case-insensitive, part of the text) against the company's map address:
     * district, place, region, exact_location and country.
     * lat + long: companies within 50 km of that point.
     * With both, a company matching either is returned.
     */
    private function applyLocation($query, $request): void
    {
        $name = trim((string) $request->input('location', ''));
        $point = is_numeric($request->input('lat')) && is_numeric($request->input('long'));

        if ($name === '' && ! $point) {
            return;
        }

        $query->where(function ($q) use ($name, $point, $request) {
            if ($name !== '') {
                $like = '%'.addcslashes($name, '%_\\').'%';

                $q->where(function ($q) use ($like) {
                    foreach (['district', 'place', 'region', 'exact_location', 'country'] as $column) {
                        $q->orWhere($column, 'LIKE', $like);
                    }
                });
            }

            if ($point) {
                $q->orWhereIn('id', $this->company_location_filter((float) $request->input('lat'), (float) $request->input('long')));
            }
        });
    }

    /** Ids of companies within 50 km of the point. */
    public function company_location_filter(float $latitude, float $longitude): array
    {
        // LEAST(1, ..): rounding can push the cosine just above 1 for a company
        // at the exact point, and acos() of that is NULL
        $haversine = '(6371 * acos(LEAST(1,
            cos(radians(?)) * cos(radians(`lat`)) * cos(radians(`long`) - radians(?))
            + sin(radians(?)) * sin(radians(`lat`))
        )))';

        return Company::query()
            ->whereNotNull('lat')
            ->whereNotNull('long')
            ->whereRaw("$haversine <= ?", [$latitude, $longitude, $latitude, 50])
            ->pluck('id')
            ->all();
    }
}
