<?php

namespace App\Support;

/**
 * The Sindh cities a job can be posted in. Job forms show these in a
 * dropdown in place of the old map picker, which often landed outside Sindh.
 *
 * The ids are the same district ids as config/job_districts.php, so a job
 * posted for a city still reaches the app users subscribed to that district.
 */
class JobLocation
{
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
    ];

    /**
     * City id => label, sorted by label for the dropdown.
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
     * The location for a city id, in the shape updateMap() reads from the
     * session (the same keys the map picker used to send). Null for an
     * unknown id.
     */
    public static function forCity(?string $id): ?array
    {
        if (! $id || ! in_array($id, self::ids(), true)) {
            return null;
        }

        $label = DistrictTopics::label($id);
        [$lat, $lng] = self::COORDINATES[$id] ?? [null, null];

        return [
            'lat' => $lat,
            'lng' => $lng,
            'country' => 'Pakistan',
            'region' => 'Sindh',
            'district' => $label,
            'place' => $label,
            'exact_location' => $label.',Sindh,Pakistan',
        ];
    }
}
