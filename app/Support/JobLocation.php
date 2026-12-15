<?php

namespace App\Support;

/**
 * The Sindh cities a job can be posted in. Job forms show these in a
 * dropdown in place of the old map picker, which often landed outside Sindh.
 *
 * The ids are the same district ids as config/job_districts.php, so a job
 * posted for a city still reaches the app users subscribed to that district.
 * Job forms have one more option, "sindh", for jobs with positions all over
 * Sindh (jobOptions / jobIds). It is not a district, so it is not in that
 * config, its pushes go to every district (DistrictTopics::forJob), and the
 * city lists for candidates and skilled labour (options / ids) leave it out.
 */
class JobLocation
{
    /** Option id for a job with positions all over Sindh. */
    public const SINDH = 'sindh';

    /** The district and place saved on a job posted for all of Sindh. */
    public const SINDH_LABEL = 'All over Sindh';

    /**
     * Approximate centre of each district's main city, for the lat/long
     * columns the radius search on the jobs page uses.
     */
    private const COORDINATES = [
        'karachi' => [24.8607, 67.0011],
        'hyderabad' => [25.3960, 68.3578],
        'jamshoro' => [25.4304, 68.2809],
        'matiari' => [25.5971, 68.4467],
        'tando_allahyar' => [25.4605, 68.7197],
        'tando_muhammad_khan' => [25.1239, 68.5383],
        'dadu' => [26.7319, 67.7750],
        'thatta' => [24.7461, 67.9243],
        'sujawal' => [24.6062, 68.0739],
        'badin' => [24.6560, 68.8370],
        'sukkur' => [27.7052, 68.8574],
        'khairpur' => [27.5295, 68.7592],
        'ghotki' => [28.0060, 69.3150],
        'larkana' => [27.5570, 68.2264],
        'kambar_shahdadkot' => [27.5876, 68.0010],
        'shikarpur' => [27.9556, 68.6382],
        'jacobabad' => [28.2769, 68.4514],
        'kashmore' => [28.2457, 69.1797],
        'mirpurkhas' => [25.5276, 69.0111],
        'umerkot' => [25.3615, 69.7361],
        'tharparkar' => [24.7364, 69.7974],
        'shaheed_benazirabad' => [26.2442, 68.4100],
        'naushahro_feroze' => [26.8401, 68.1227],
        'sanghar' => [26.0465, 68.9481],
        // Roughly the middle of the province, for an all-Sindh job.
        self::SINDH => [26.0, 68.5],
    ];

    /**
     * City id => label, sorted by label: the Sindh districts only, for a
     * candidate's or labourer's location.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (array_keys(config('job_districts', [])) as $id) {
            $options[$id] = DistrictTopics::label($id);
        }

        asort($options);

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function ids(): array
    {
        return array_keys(config('job_districts', []));
    }

    /**
     * The job forms' dropdown: "All over Sindh" first, then the cities.
     *
     * @return array<string, string>
     */
    public static function jobOptions(): array
    {
        return [self::SINDH => self::SINDH_LABEL] + self::options();
    }

    /**
     * @return array<int, string>
     */
    public static function jobIds(): array
    {
        return array_merge([self::SINDH], self::ids());
    }

    /** Whether a job was posted for all of Sindh rather than one city. */
    public static function isSindhWide($job): bool
    {
        return $job->district === self::SINDH_LABEL;
    }

    /**
     * The location for a city id, in the shape updateMap() reads from the
     * session (the same keys the map picker used to send). Null for an
     * unknown id.
     */
    public static function forCity(?string $id): ?array
    {
        if (! $id || ! in_array($id, self::jobIds(), true)) {
            return null;
        }

        [$lat, $lng] = self::COORDINATES[$id] ?? [null, null];

        if ($id === self::SINDH) {
            $label = self::SINDH_LABEL;
            $exact = $label.',Pakistan';
        } else {
            $label = DistrictTopics::label($id);
            $exact = $label.',Sindh,Pakistan';
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'country' => 'Pakistan',
            'region' => 'Sindh',
            'district' => $label,
            'place' => $label,
            'exact_location' => $exact,
        ];
    }
}
