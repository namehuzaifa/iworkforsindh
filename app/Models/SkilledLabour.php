<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkilledLabour extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        // 'email',
        'vage_per_day',
        'work_location',
        'description',
        'profession_id',
        'skill_id',
        'cnic',
        'gender',
        'marital_status',
        'birth_date',
        'phone',
        'image',
        'cnic_front_image',
        'cnic_back_image',
        // 'fingerprint_right_hand_image',
        // 'fingerprint_left_hand_image',
        'role',
        'status',
        'hidden_by_owner',
    ];

    protected $casts = [
        'hidden_by_owner' => 'boolean',
    ];

    /**
     * The CNIC number and pictures are for the admin only: never sent in
     * JSON (the public API).
     */
    protected $hidden = [
        'cnic',
        'cnic_front_image',
        'cnic_back_image',
    ];

    /**
     * Shown on the website and in the app: approved by the admin and not
     * hidden by the candidate who listed themself.
     */
    public function scopeOnWebsite($query)
    {
        return $query->where('status', 1)->where('hidden_by_owner', false);
    }

    public function isOnWebsite(): bool
    {
        return (int) $this->status === 1 && ! $this->hidden_by_owner;
    }

    /**
     * Delete a listing a candidate made themself, with its photo and CNIC
     * pictures: they removed it, or deleted their account. Listings that
     * riders registered are never deleted.
     */
    public function deleteWithFiles(): void
    {
        $files = $this->uploadedFiles();

        $this->delete();

        foreach ($files as $path) {
            self::deleteUnusedFile($path);
        }
    }

    /** The photo and CNIC picture paths, as stored. */
    public function uploadedFiles(): array
    {
        return array_values(array_unique(array_filter([
            $this->getRawOriginal('image'),
            $this->getRawOriginal('cnic_front_image'),
            $this->getRawOriginal('cnic_back_image'),
        ])));
    }

    /**
     * Delete a labour photo / CNIC file, only if it is inside uploads/labour
     * and no other listing still uses it.
     */
    public static function deleteUnusedFile(string $stored): void
    {
        $path = ltrim(str_replace(chr(92), '/', $stored), '/');

        if (! str_starts_with($path, 'uploads/labour/') || str_contains($path, '..')) {
            return;
        }

        $values = array_unique([$stored, $path]);
        $stillUsed = self::query()
            ->whereIn('image', $values)
            ->orWhereIn('cnic_front_image', $values)
            ->orWhereIn('cnic_back_image', $values)
            ->exists();

        if (! $stillUsed && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }

    /**
     * Sindh cities a labourer can pick as work location (same list as the
     * job forms), by name.
     *
     * @return array<int, string>
     */
    public static function cities(): array
    {
        return array_values(\App\Support\JobLocation::options());
    }

    /**
     * Validation for work_location: one of the cities, or the record's
     * current (older, free-text) value so an edit does not have to change it.
     */
    public static function locationRule(?string $current = null): \Illuminate\Validation\Rules\In
    {
        $allowed = self::cities();
        if ($current !== null && $current !== '') {
            $allowed[] = $current;
        }

        return \Illuminate\Validation\Rule::in($allowed);
    }

    /**
     * Professions offered on the skilled labour forms. Matched by name
     * against the professions the admin created (case and spaces around
     * "/" ignored), so ids do not need to be the same on every server.
     */
    public const PROFESSIONS = [
        'Ambulance Driver', 'Auto Mechanic', 'Baker', 'Barista', 'Car Mechanic',
        'Chef', 'CNC Machine Operator', 'Crane Operator', 'Delivery Bike Riders',
        'Driver', 'Electrician', 'Embroidery Worker', 'Fabric Cutter', 'Fishermen',
        'Forklift Operator', 'Gardener', 'Hairdresser / Barber', 'Heavy Machine Operator',
        'Housekeeping Staff', 'Kaleen Maker', 'Labourer', 'Loader Driver', 'Makeup Artist',
        'Mason / Mistri', 'Mobile Phone Technician', 'Painter', 'Phatta Driver', 'Plumber',
        'Poultry Worker', 'Security Guard', 'Solar Panel Installer', 'Tailor', 'Tea Maker',
        'Tutor', 'Welder', 'Wood Worker',
    ];

    /**
     * Ids of the PROFESSIONS that exist (the oldest one when a name is
     * there twice). Falls back to every profession if none match, so the
     * forms never end up with an empty list.
     *
     * @return array<int, int>
     */
    public static function professionIds(): array
    {
        $wanted = array_flip(array_map([self::class, 'professionKey'], self::PROFESSIONS));
        $ids = [];

        $translations = \App\Models\ProfessionTranslation::query()
            ->orderBy('profession_id')
            ->get(['profession_id', 'name']);

        foreach ($translations as $translation) {
            $key = self::professionKey((string) $translation->name);
            if (isset($wanted[$key]) && ! isset($ids[$key])) {
                $ids[$key] = (int) $translation->profession_id;
            }
        }

        return $ids ? array_values(array_unique($ids)) : Profession::pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * The professions for a skilled labour form or filter, by name. Extra
     * ids (e.g. a listing's current, older profession) are kept in the list.
     */
    public static function professionOptions(array $extraIds = []): \Illuminate\Support\Collection
    {
        $extraIds = array_map('intval', array_filter($extraIds));
        $ids = array_unique(array_merge(self::professionIds(), $extraIds));

        // one entry per name; a listing's own (duplicate-named) profession wins
        return Profession::whereIn('id', $ids)->get()
            ->sortByDesc(fn ($profession) => in_array((int) $profession->id, $extraIds, true))
            ->unique(fn ($profession) => self::professionKey((string) $profession->name))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Every profession id with the same name as $id (an admin can create a
     * name twice), so a filter on one finds listings saved with the other.
     *
     * @return array<int, int>
     */
    public static function sameNameProfessionIds(int $id): array
    {
        $keys = \App\Models\ProfessionTranslation::where('profession_id', $id)->pluck('name')
            ->map(fn ($name) => self::professionKey((string) $name))->unique();

        $ids = \App\Models\ProfessionTranslation::query()->get(['profession_id', 'name'])
            ->filter(fn ($translation) => $keys->contains(self::professionKey((string) $translation->name)))
            ->pluck('profession_id')->map(fn ($profession) => (int) $profession)->unique()->values()->all();

        return $ids ?: [$id];
    }

    /**
     * Validation for profession_id: one of the PROFESSIONS, or the record's
     * current profession so an edit does not have to change it.
     */
    public static function professionRule(?int $current = null): \Illuminate\Validation\Rules\In
    {
        return \Illuminate\Validation\Rule::in(array_filter(array_merge(self::professionIds(), [$current])));
    }

    private static function professionKey(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = preg_replace('/\s*\/\s*/', '/', $name);

        return preg_replace('/\s+/', ' ', $name);
    }

     // Relationships

    public function profession()
    {
        return $this->belongsTo(Profession::class);
    }
 
    public function skill()
    {
        return $this->belongsTo(Skill::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // public function candidate()
    // {
    //     return $this->belongsTo(User::class, 'id'); 
    // }
}