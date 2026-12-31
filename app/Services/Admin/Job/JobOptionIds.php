<?php

namespace App\Services\Admin\Job;

/**
 * The tags, benefits and skills boxes of the admin job form take both entries
 * from the list (sent as ids) and new names typed by the admin.
 */
class JobOptionIds
{
    /**
     * Ids for what was chosen, adding the names that do not exist yet.
     *
     * @param  class-string  $model  Tag, Benefit or Skill
     * @return array<int, int>
     */
    public static function from(string $model, $values, bool $sharedOnly = false): array
    {
        $ids = [];

        foreach ((array) $values as $value) {
            $value = trim((string) $value);

            if ($value === '') {
                continue;
            }

            if (ctype_digit($value) && $model::whereKey($value)->exists()) {
                $ids[] = (int) $value;

                continue;
            }

            $existing = $model::whereTranslation('name', $value)
                // A company's own benefits are not on the admin's list.
                ->when($sharedOnly, fn ($query) => $query->whereNull('company_id'))
                ->first();

            $ids[] = $existing ? $existing->id : self::add($model, $value);
        }

        return array_values(array_unique($ids));
    }

    private static function add(string $model, string $name): int
    {
        $option = new $model;
        $option->save();

        foreach (loadLanguage() as $language) {
            $option->translateOrNew($language->code)->name = $name;
        }

        $option->save();

        return $option->id;
    }
}
