<?php

namespace App\Support;

use App\Models\EducationTranslation;
use App\Models\ExperienceTranslation;
use App\Models\JobTypeTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The job_type, education and experience filters of the jobs API.
 *
 * Each takes either the id (as /api/job-types, /api/educations and
 * /api/experiences list it) or the name, as the website's ?job_type=Govt Job
 * does. Names live in the translation tables, matched without regard to case.
 * A value that matches nothing returns no jobs rather than all of them.
 */
class JobAttributeFilter
{
    /** query parameter => [jobs column, translation model] */
    private const FILTERS = [
        'job_type' => ['job_type_id', JobTypeTranslation::class],
        'education' => ['education_id', EducationTranslation::class],
        'experience' => ['experience_id', ExperienceTranslation::class],
    ];

    public static function apply(Builder $query, Request $request): void
    {
        foreach (self::FILTERS as $param => [$column, $translation]) {
            $value = $request->input($param);

            if ($value === null || $value === '') {
                continue;
            }

            $id = self::resolveId($translation, $column, $value);

            if ($id === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where($column, $id);
            }
        }
    }

    /**
     * The id for an id or a name, or null when it matches nothing.
     */
    public static function resolveId(string $translation, string $column, mixed $value): ?int
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (ctype_digit($value)) {
            return (int) $value;
        }

        $id = $translation::where('name', $value)->value($column);

        return $id === null ? null : (int) $id;
    }
}
