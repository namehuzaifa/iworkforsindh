<?php

namespace App\Http\Middleware;

use App\Services\Theme\ThemeManager;
use Closure;
use Illuminate\Http\Request;

/** Shows the website in the theme the admin picked, or the one this visitor previews. */
class ApplyTheme
{
    public function __construct(private ThemeManager $themes)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if (! $request->is('admin', 'admin/*')) {
            $this->themes->apply();
        }

        return $next($request);
    }
}
