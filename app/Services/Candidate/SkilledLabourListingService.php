<?php

namespace App\Services\Candidate;

use App\Models\Admin;
use App\Models\Profession;
use App\Models\SkilledLabour;
use App\Models\User;
use App\Notifications\Admin\NewSkilledLabourListingNotification;
use App\Support\PakistanId;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A candidate's own skilled labour listing, made on the website
 * (Website\CandidateSkilledLabourController) or in the app
 * (Api\CandidateSkilledLabourController); the rules and saving are the same
 * in both. One listing per candidate, hidden until an admin approves it.
 *
 * Only for candidates: a rider's user id owns the listings they registered
 * for other people, and those must never be changed or deleted here.
 */
class SkilledLabourListingService
{
    public const IMAGE_MAX_KB = 2048;

    public const GENDERS = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];

    public const MARITAL_STATUSES = ['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed'];

    /** The picture fields and where each is kept under public/uploads. */
    private const FILES = [
        'image' => 'labour/images/',
        'cnic_front_image' => 'labour/cnic/',
        'cnic_back_image' => 'labour/cnic/',
    ];

    /** The candidate's own listing; nothing for any other role. */
    public static function find(User $user): ?SkilledLabour
    {
        if ($user->role !== 'candidate') {
            return null;
        }

        return SkilledLabour::where('user_id', $user->id)->oldest()->first();
    }

    /**
     * CNIC as 42101-1234567-1 (how every listing has it, so the same CNIC
     * typed without dashes is still found as listed), mobile as 03001234567
     * and the date of birth as 1995-12-25.
     */
    public static function normalize(Request $request): void
    {
        $given = array_filter(
            $request->only('cnic', 'phone', 'vage_per_day', 'birth_date'),
            fn ($value) => is_scalar($value) && ! is_bool($value)
        );
        $clean = array_map('strval', $given);

        if (isset($clean['cnic'])) {
            $clean['cnic'] = PakistanId::formatCnic($clean['cnic']);
        }
        if (isset($clean['phone'])) {
            $clean['phone'] = PakistanId::normalizePhone($clean['phone']) ?? trim($clean['phone']);
        }
        if (isset($clean['birth_date'])) {
            $clean['birth_date'] = ProfileCompletionService::isoDate($clean['birth_date']);
        }

        $request->merge($clean);
    }

    /**
     * For a new listing ($labor null) or a change to one.
     *
     * @return array{0: array, 1: array} rules and messages
     */
    public static function rules(User $user, ?SkilledLabour $labor): array
    {
        $required = self::requiredFiles($user, $labor);
        $picture = fn (string $field) => ($required[$field] ? 'required' : 'nullable').'|image|max:'.self::IMAGE_MAX_KB;

        return [[
            'name' => 'required|string|max:255',
            'cnic' => ['required', 'string', 'max:20', Rule::unique('skilled_labours', 'cnic')->ignore($labor?->id)],
            'phone' => 'required|string|max:20',
            'gender' => ['required', Rule::in(array_keys(self::GENDERS))],
            'marital_status' => ['nullable', Rule::in(array_keys(self::MARITAL_STATUSES))],
            'birth_date' => 'required|date|before:today',
            'profession_id' => ['required', 'exists:professions,id', SkilledLabour::professionRule($labor?->profession_id)],
            'vage_per_day' => 'required|string|max:255',
            'work_location' => ['required', 'string', 'max:255', SkilledLabour::locationRule($labor?->work_location)],
            'description' => 'required|string|max:5000',
            'image' => $picture('image'),
            'cnic_front_image' => $picture('cnic_front_image'),
            'cnic_back_image' => $picture('cnic_back_image'),
        ], [
            'cnic.unique' => __('This CNIC is already listed as a skilled labourer.'),
            'birth_date.before' => __('Please enter a valid date of birth.'),
        ]];
    }

    /**
     * Which pictures must be sent: none when changing a listing; for a new
     * one both CNIC sides, and a photo unless the profile already has one.
     *
     * @return array<string, bool>
     */
    public static function requiredFiles(User $user, ?SkilledLabour $labor): array
    {
        return [
            'image' => ! $labor && ! self::profilePhotoPath($user),
            'cnic_front_image' => ! $labor,
            'cnic_back_image' => ! $labor,
        ];
    }

    /**
     * Save a new listing and tell the admins. Null when the candidate has
     * one already (the form sent twice at once: the second waits here).
     */
    public static function create(User $user, array $data, Request $request): ?SkilledLabour
    {
        $labor = DB::transaction(function () use ($user, $data, $request) {
            User::whereKey($user->id)->lockForUpdate()->first();

            if (self::find($user)) {
                return null;
            }

            $files = self::upload($request);
            // no new photo chosen: use (a copy of) the profile photo
            $files['image'] ??= self::copyProfilePhoto($user);

            return SkilledLabour::create(self::fields($data) + $files + [
                'user_id' => $user->id,
                'role' => 'skilledlabor',
                'status' => false,
            ]);
        });

        if ($labor) {
            self::notifyAdmins($labor);
        }

        return $labor;
    }

    /** Save changes; the listing goes back to the admin for approval. */
    public static function update(SkilledLabour $labor, array $data, Request $request): void
    {
        // a new file replaces the old one in the listing; old files are kept
        $labor->update(self::fields($data) + self::upload($request) + ['status' => false]);

        self::notifyAdmins($labor);
    }

    /**
     * Hide the listing from the website and app, or show it again. The
     * admin's approval is kept, so showing it needs no new approval.
     *
     * @return string what to tell the candidate
     */
    public static function setHidden(SkilledLabour $labor, bool $hidden): string
    {
        $labor->update(['hidden_by_owner' => $hidden]);

        return match (true) {
            $hidden => __('Your listing is now hidden from the website.'),
            (int) $labor->status === 1 => __('Your listing is shown on the website again.'),
            default => __('Your listing will be shown on the website after admin approval.'),
        };
    }

    /** Form values: the listing when changing it, else the candidate's profile. */
    public static function values(User $user, ?SkilledLabour $labor): array
    {
        $candidate = $user->candidate;

        return $labor ? [
            'name' => $labor->name,
            'cnic' => $labor->cnic,
            'phone' => $labor->phone,
            'gender' => $labor->gender,
            'marital_status' => $labor->marital_status,
            'birth_date' => self::dateOnly($labor->birth_date),
            'profession_id' => $labor->profession_id,
            'vage_per_day' => $labor->vage_per_day,
            'work_location' => $labor->work_location,
            'description' => $labor->description,
        ] : [
            'name' => $user->name,
            'cnic' => $user->nic,
            'phone' => $user->phone,
            'gender' => $candidate?->gender,
            'marital_status' => $candidate?->marital_status,
            'birth_date' => self::dateOnly($candidate?->birth_date),
            'profession_id' => self::profileProfession($user)?->id,
        ];
    }

    /**
     * The profession the candidate chose in their profile settings, when it
     * is one of the skilled labour professions. Sign-up fills in the first
     * profession by default, so that one does not count as chosen.
     */
    public static function profileProfession(User $user): ?Profession
    {
        $professionId = (int) $user->candidate?->profession_id;

        if (! $professionId
            || $professionId === (int) Profession::first()?->id
            || ! in_array($professionId, SkilledLabour::professionIds(), true)) {
            return null;
        }

        return Profession::find($professionId);
    }

    /** The candidate's profile photo (path under public/), if the file exists. */
    public static function profilePhotoPath(User $user): ?string
    {
        $raw = $user->candidate?->getRawOriginal('photo');

        if (! $raw) {
            return null;
        }

        $raw = ltrim(str_replace(chr(92), '/', $raw), '/');

        if (str_contains($raw, '..') || str_starts_with($raw, 'http')) {
            return null;
        }

        return is_file(public_path($raw)) ? $raw : null;
    }

    /**
     * Copy the profile photo into the labour images, so the listing keeps
     * its photo even if the profile photo is later changed or removed.
     */
    private static function copyProfilePhoto(User $user): ?string
    {
        $source = self::profilePhotoPath($user);

        if (! $source) {
            return null;
        }

        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION)) ?: 'jpg';
        $target = 'uploads/labour/images/'.Str::random(40).'.'.$extension;

        File::ensureDirectoryExists(public_path('uploads/labour/images'));
        File::copy(public_path($source), public_path($target));

        return $target;
    }

    /** @return array<string, mixed> the stored path of each picture sent */
    private static function upload(Request $request): array
    {
        $stored = [];

        foreach (self::FILES as $field => $path) {
            if ($request->hasFile($field)) {
                $stored[$field] = uploadFileToPublic($request->file($field), $path);
            }
        }

        return $stored;
    }

    private static function fields(array $data): array
    {
        return ['birth_date' => self::dateOnly($data['birth_date'])] + collect($data)->only([
            'name', 'cnic', 'phone', 'gender', 'marital_status',
            'profession_id', 'vage_per_day', 'work_location', 'description',
        ])->all();
    }

    private static function dateOnly($value): string
    {
        return $value ? Carbon::parse($value)->toDateString() : '';
    }

    private static function notifyAdmins(SkilledLabour $labor): void
    {
        try {
            foreach (Admin::all() as $admin) {
                $admin->notify(new NewSkilledLabourListingNotification($labor));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
