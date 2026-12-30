<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Theme\ThemeManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Settings > Theme: which design the website shows. */
class WebsiteThemeController extends Controller
{
    public function update(Request $request, ThemeManager $themes)
    {
        abort_if(! userCan('setting.update'), 403);

        $data = $request->validate([
            'website_theme' => ['required', Rule::in(array_keys($themes->all()))],
        ]);

        $themes->activate($data['website_theme']);
        // the admin should see what visitors see, not an old preview
        $themes->stopPreview();

        flashSuccess(__(':theme is now live on the website.', ['theme' => $themes->all()[$data['website_theme']]['name']]));

        return back();
    }
}
