<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The salary range on the job forms of the admin and of companies. Both boxes
 * are optional.
 */
class JobSalary
{
    /** The largest number the salary columns can hold. */
    public const MAX = 2147483647;

    /**
     * Tidy the range before it is checked.
     *
     * With a custom salary ("Competitive") the form hides the range boxes, so
     * a number left in them must neither block the form nor be saved. A single
     * amount in the minimum box is the salary itself; without a maximum the
     * site would show it as "30K - 0".
     */
    public static function prepare(Request $request): void
    {
        if ($request->input('salary_mode') === 'custom') {
            $request->merge(['min_salary' => null, 'max_salary' => null]);
        } elseif (is_numeric($request->input('min_salary')) && ! $request->filled('max_salary')) {
            $request->merge(['max_salary' => $request->input('min_salary')]);
        }
    }

    public static function rules(Request $request): array
    {
        $number = ['nullable', 'numeric', 'min:0', 'max:'.self::MAX];

        return [
            'min_salary' => $number,
            'max_salary' => $request->filled('min_salary')
                ? array_merge($number, ['gte:min_salary'])
                : $number,
        ];
    }
}
