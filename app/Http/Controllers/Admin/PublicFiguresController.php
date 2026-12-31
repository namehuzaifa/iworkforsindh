<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardFigures;
use App\Services\Website\PublicFigures;
use Illuminate\Http\Request;

/** Settings > Website Figures: the totals the website shows. */
class PublicFiguresController extends Controller
{
    public function edit()
    {
        abort_if(! userCan('setting.view'), 403);

        $figures = [];
        foreach (PublicFigures::NAMES as $name) {
            $figures[$name] = ['entered' => PublicFigures::entered($name), 'counted' => PublicFigures::counted($name)];
        }

        return view('backend.settings.pages.figures', [
            'figures' => $figures,
            'dashboard_labels' => DashboardFigures::labels(),
            'dashboard_figures' => DashboardFigures::entered(),
        ]);
    }

    /** The numbers only the admin dashboard shows. */
    public function updateDashboard(Request $request)
    {
        abort_if(! userCan('setting.update'), 403);

        foreach (array_keys(DashboardFigures::DEFAULTS) as $name) {
            $value = trim((string) $request->input($name));
            // "8,150" is a number; "5.3 M" stays as typed
            $request->merge([$name => preg_match('/^[\d,\s]+$/', $value) ? preg_replace('/\D/', '', $value) : $value]);
        }
        $data = $request->validateWithBag('dashboard', array_fill_keys(array_keys(DashboardFigures::DEFAULTS), ['nullable', 'string', 'max:20']));

        DashboardFigures::save($data);

        flashSuccess(__('Dashboard figures updated.'));

        return back();
    }

    public function update(Request $request)
    {
        abort_if(! userCan('setting.update'), 403);

        // people write "139,000" and "5,000+"
        foreach (PublicFigures::NAMES as $name) {
            $value = $request->input($name);
            $request->merge([$name => is_string($value) ? preg_replace('/[,\s]+|\+\s*$/', '', $value) : $value]);
        }

        $rules = array_fill_keys(PublicFigures::NAMES, ['nullable', 'integer', 'min:1', 'max:99999999']);
        $data = $request->validateWithBag('figures', $rules);

        PublicFigures::save(array_map(fn ($value) => $value === null || $value === '' ? null : (int) $value, $data));

        flashSuccess(__('Website figures updated.'));

        return back();
    }
}
