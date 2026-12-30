<?php

namespace App\Services\Website;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Courses;
use App\Models\Job;
use App\Models\SkilledLabour;
use Illuminate\Support\Facades\Cache;
use Modules\Location\Entities\Country;

/**
 * The totals the public sees: candidates, companies, jobs, skilled workers and courses.
 * The admin can enter each one in Settings > Website Figures. A figure left empty is counted from the database.
 */
class PublicFigures
{
    public const NAMES = ['candidates', 'companies', 'jobs', 'workers', 'courses'];

    /** Round figures: what the admin enters is written with a plus, "5,000+". */
    public const WITH_PLUS = ['workers', 'courses'];

    /** The figure to show on the website. */
    public static function shown(string $name): int
    {
        return self::entered($name) ?? self::counted($name);
    }

    /** The figure as it is written on the page. */
    public static function text(string $name): string
    {
        $plus = in_array($name, self::WITH_PLUS, true) && self::entered($name) !== null;

        return number_format(self::shown($name)).($plus ? '+' : '');
    }

    /** What the admin entered, or null when it was left empty. */
    public static function entered(string $name): ?int
    {
        $value = loadSetting()?->{'figure_'.$name};

        return $value === null ? null : (int) $value;
    }

    /** The real number of records. */
    public static function counted(string $name): int
    {
        return match ($name) {
            'candidates' => Candidate::count(),
            'companies' => Company::count(),
            'jobs' => self::openJobs(),
            'workers' => SkilledLabour::onWebsite()->count(),
            'courses' => Courses::where('is_active', 1)->count(),
        };
    }

    /** @param array<string, int|null> $figures */
    public static function save(array $figures): void
    {
        $columns = [];
        foreach (self::NAMES as $name) {
            $columns['figure_'.$name] = $figures[$name] ?? null;
        }

        loadSetting()->update($columns);

        // the same settings row is cached under two names
        Cache::forget('setting');
        Cache::forget('setting_data');
    }

    private static function openJobs(): int
    {
        $jobs = Job::withoutEdited()->openPosition();

        $selected_country = session()->get('selected_country');

        if ($selected_country && $selected_country != 'all') {
            $country = selected_country()->name;
            $jobs->where('country', 'LIKE', "%$country%");
        } else {
            $setting = loadSetting();
            if ($setting?->app_country_type == 'single_base' && $setting->app_country) {
                $country = Country::where('id', $setting->app_country)->first();
                if ($country) {
                    $jobs->where('country', 'LIKE', "%$country->name%");
                }
            }
        }

        return $jobs->count();
    }
}
