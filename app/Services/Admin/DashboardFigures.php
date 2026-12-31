<?php

namespace App\Services\Admin;

use App\Services\Website\PublicFigures;
use Illuminate\Support\Facades\Cache;

/**
 * The "Website figures" side of the admin dashboard: numbers the admin enters
 * by hand in Settings > Website Figures. Candidates, companies and active jobs
 * are the ones the website shows; the rest are only seen on the dashboard.
 */
class DashboardFigures
{
    /** What the dashboard shows until an admin enters something else. */
    public const DEFAULTS = [
        'verified_users' => '119520',
        'expired_jobs' => '8150',
        'pending_jobs' => '20',
        'all_jobs' => '25450',
        'learn_enrolled' => '5056',
        'courses_completed' => '2885',
        'courses_ongoing' => '2171',
        'visitors' => '5.3 M',
    ];

    private const WEBSITE = ['candidates' => 119520, 'companies' => 695, 'jobs' => 17300];

    /** @return array<string, string> name => name on the page */
    public static function labels(): array
    {
        return [
            'verified_users' => __('total_verified_users'),
            'expired_jobs' => __('expired_jobs'),
            'pending_jobs' => __('pending_jobs'),
            'all_jobs' => __('all_jobs'),
            'learn_enrolled' => __('Learn & Earn enrolled candidates'),
            'courses_completed' => __('Courses completed'),
            'courses_ongoing' => __('Ongoing courses'),
            'visitors' => __('Visitors'),
        ];
    }

    /** What was entered for each figure, as text; null when it was left empty. */
    public static function entered(): array
    {
        $saved = json_decode((string) loadSetting()?->dashboard_figures, true) ?: [];

        return array_map(fn ($name) => $saved[$name] ?? null, array_combine(array_keys(self::DEFAULTS), array_keys(self::DEFAULTS)));
    }

    /** Every figure as it is written on the dashboard. */
    public static function all(): array
    {
        $figures = [];
        foreach (self::WEBSITE as $name => $default) {
            $figures[$name] = number_format(PublicFigures::entered($name) ?? $default);
        }
        foreach (self::entered() as $name => $value) {
            $figures[$name] = self::text($value ?? self::DEFAULTS[$name]);
        }

        return $figures;
    }

    /** 8150 becomes 8,150; "5.3 M" stays as it was typed. */
    public static function text(string $value): string
    {
        return ctype_digit($value) ? number_format((int) $value) : $value;
    }

    /** @param array<string, string|null> $figures */
    public static function save(array $figures): void
    {
        $keep = array_filter(array_intersect_key($figures, self::DEFAULTS), fn ($value) => $value !== null && $value !== '');
        loadSetting()->update(['dashboard_figures' => $keep ? json_encode($keep) : null]);

        // the same settings row is cached under two names
        Cache::forget('setting');
        Cache::forget('setting_data');
    }
}
