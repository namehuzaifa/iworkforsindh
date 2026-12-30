<?php

namespace App\Services\Theme;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/**
 * Which design the website shows (config/themes.php). The admin's choice is
 * settings.website_theme; a browser that opened a preview link sees the
 * previewed theme instead, for that visitor only.
 */
class ThemeManager
{
    private const PREVIEW = 'theme_preview';

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        return config('themes.themes');
    }

    public function exists(?string $theme): bool
    {
        return $theme !== null && array_key_exists($theme, $this->all());
    }

    /** The theme every visitor sees. */
    public function active(): string
    {
        // null until the migration has run on a server
        $theme = loadSetting()?->website_theme;

        return $this->exists($theme) ? $theme : config('themes.default');
    }

    /** The theme this visitor sees. */
    public function current(): string
    {
        return $this->previewing() ?? $this->active();
    }

    public function is(string $theme): bool
    {
        return $this->current() === $theme;
    }

    /** Make $theme the website's theme, for everyone. */
    public function activate(string $theme): void
    {
        loadSetting()->update(['website_theme' => $theme]);

        // the same settings row is cached under two names
        Cache::forget('setting');
        Cache::forget('setting_data');
    }

    /** The theme this browser is previewing, if any. */
    public function previewing(): ?string
    {
        $theme = request()->hasSession() ? session(self::PREVIEW) : null;

        return $this->exists($theme) ? $theme : null;
    }

    public function startPreview(string $theme): void
    {
        session([self::PREVIEW => $theme]);
    }

    public function stopPreview(): void
    {
        session()->forget(self::PREVIEW);
    }

    /** A link that shows $theme only to whoever opens it. Works for 7 days. */
    public function previewUrl(string $theme): string
    {
        return url(URL::temporarySignedRoute('theme.preview', now()->addDays(7), ['theme' => $theme], false));
    }

    /** Search the current theme's views before the classic ones. */
    public function apply(): void
    {
        $views = $this->all()[$this->current()]['views'] ?? null;

        if ($views && is_dir($views)) {
            view()->getFinder()->prependLocation($views);
            view()->getFinder()->flush();
            // abort(404) and the like look for errors/ in these folders
            config(['view.paths' => array_values(array_unique([$views, ...config('view.paths')]))]);
        }
    }
}
