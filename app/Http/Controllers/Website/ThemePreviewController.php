<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\Theme\ThemeManager;

/** Look at a theme before it is switched on for everyone (signed link from Settings > Theme). */
class ThemePreviewController extends Controller
{
    public function start(ThemeManager $themes, string $theme)
    {
        abort_unless($themes->exists($theme), 404);
        $themes->startPreview($theme);

        return redirect()->route('website.home');
    }

    public function stop(ThemeManager $themes)
    {
        $themes->stopPreview();

        return redirect()->route('website.home');
    }
}
