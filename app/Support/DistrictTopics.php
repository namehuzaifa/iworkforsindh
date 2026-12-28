<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Maps a job's free-text location to the district ids the mobile app
 * subscribes to (config/job_districts.php).
 */
class DistrictTopics
{
    /**
     * @return string[] district ids, e.g. ['karachi']; every id for a job
     *                  posted for all of Sindh
     */
    public static function forJob($job): array
    {
        if (JobLocation::isSindhWide($job)) {
            return array_keys(config('job_districts', []));
        }

        $text = ' '.self::norm(implode(' ', array_filter([
            $job->district,
            $job->place,
            $job->locality,
            $job->exact_location,
        ]))).' ';

        $ids = [];

        foreach (config('job_districts', []) as $id => $names) {
            foreach ($names as $name) {
                if (str_contains($text, ' '.self::norm($name).' ')) {
                    $ids[] = $id;
                    break;
                }
            }
        }

        return $ids;
    }

    /**
     * Display name for a district id, e.g. "tando_allahyar" => "Tando Allahyar".
     */
    public static function label(string $id): string
    {
        return config("job_districts.$id.0") ?? Str::title(str_replace('_', ' ', $id));
    }

    /**
     * Every name for a district given by any of its names or its id, in lower
     * case, e.g. "Nawabshah" => ["shaheed benazirabad", "nawabshah",
     * "benazirabad"]. A place that is not in the config is only itself.
     *
     * @return string[]
     */
    public static function names(string $district): array
    {
        $wanted = self::norm($district);

        foreach (config('job_districts', []) as $id => $names) {
            $names = array_map([self::class, 'norm'], $names);
            if ($wanted === self::norm($id) || in_array($wanted, $names, true)) {
                return $names;
            }
        }

        return $wanted === '' ? [] : [$wanted];
    }

    private static function norm(?string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii((string) $s))));
    }
}
