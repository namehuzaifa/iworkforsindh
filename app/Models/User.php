<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Blog\Entities\PostComment;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $guarded = [];

    protected $appends = ['image_url'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        // CNIC (an employer's NTN): only the admin and the person see it. Where
        // people get their own record, it is added with makeVisible('nic').
        'nic',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /** Where an account was made (users.registered_via). */
    public const SIGNUP_APP = 'app';

    public const SIGNUP_WEBSITE = 'website';

    public const SIGNUP_ADMIN = 'admin';

    public const SIGNUP_SOURCES = [self::SIGNUP_APP => 'App', self::SIGNUP_WEBSITE => 'Website', self::SIGNUP_ADMIN => 'Admin'];

    private static ?bool $hasSignupColumn = null;

    /**
     * Where the account being made now comes from: the app (it uses /api),
     * the admin panel, or the website. Null from the command line (seeders, imports).
     */
    public static function signupSource(): ?string
    {
        if (app()->runningInConsole()) {
            return null;
        }

        $request = request();
        if ($request->is('api', 'api/*')) {
            return self::SIGNUP_APP;
        }
        if ($request->is('admin', 'admin/*') || auth('admin')->check()) {
            return self::SIGNUP_ADMIN;
        }

        return self::SIGNUP_WEBSITE;
    }

    /** "App", "Website", "Admin", or null for accounts made before this was kept. */
    public function signupSourceLabel(): ?string
    {
        return self::SIGNUP_SOURCES[$this->registered_via] ?? null;
    }

    protected static function booted()
    {
        static::creating(function ($user) {
            // until the migration has run on a server, there is no column to fill
            self::$hasSignupColumn ??= \Illuminate\Support\Facades\Schema::hasColumn('users', 'registered_via');
            if (self::$hasSignupColumn && blank($user->registered_via)) {
                $user->registered_via = self::signupSource();
            }
        });

        static::created(function ($user) {
            if (! $user->is_demo_field) {
                if ($user->role == 'company') {
                    if (! setting('employer_auto_activation')) {
                        $user->update(['status' => 0]);
                    }

                    $user->company()->create([
                        'industry_type_id' => IndustryType::first()->id,
                        'organization_type_id' => OrganizationType::first()->id,
                        'team_size_id' => TeamSize::first()->id,
                    ]);
                } elseif ($user->role == 'counselor') {
                    // A counselor can log in only after an admin approves the account
                    $user->update(['status' => 0]);

                    // Create counselor profile record
                    $user->counselor()->create([]);
                } else {
                    if (! setting('candidate_account_auto_activation')) {
                        $user->update(['status' => 0]);
                    }

                    $user->candidate()->create([
                        'role_id' => JobRole::first()->id,
                        'profession_id' => Profession::first()->id,
                        'experience_id' => Experience::first()->id,
                        'education_id' => Education::first()->id,
                    ]);
                }
                $user->contactInfo()->create([
                    'phone' => '',
                    'secondary_phone' => '',
                    'email' => '',
                    'secondary_email' => '',
                ]);
            }
        });
    }

    public const COUNSELOR_NOT_APPROVED = 'Your counselor account is not active yet. You can log in after an admin approves it. We will email you when it is approved.';

    /**
     * A counselor account that admin has not approved yet (or has turned off).
     * Such an account cannot log in.
     */
    public function isInactiveCounselor(): bool
    {
        return $this->role === 'counselor' && ! $this->status;
    }

    public function skilledLabors()
    {
        return $this->hasMany(SkilledLabour::class, 'user_id');
    }

    public function getImageAttributes($image)
    {
        if ($image) {
            return $image;
        } else {
            return 'backend/image/default.png';
        }
    }

    public function getImageUrlAttribute()
    {
        if (! $this->image) {
            return asset('backend/image/default.png');
        }

        return asset($this->image);
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function candidate(): HasOne
    {
        return $this->hasOne(Candidate::class)->withCount('bookmarkCandidates');
    }

    public function counselor(): HasOne
    {
        return $this->hasOne(Counselor::class);
    }

    public function counselingSessions(): HasManyThrough
    {
        return $this->hasManyThrough(CounselingSession::class, Counselor::class);
    }

    public function contactInfo(): HasOne
    {
        return $this->hasOne(ContactInfo::class, 'user_id');
    }

    public function socialInfo(): HasMany
    {
        return $this->hasMany(SocialLink::class, 'user_id');
    }

    public function comments()
    {
        return $this->hasMany(PostComment::class, 'author_id', 'id');
    }

    public function companyId()
    {
        return $this->company->id;
    }

    public function candidateId()
    {
        return $this->candidate->id;
    }

    /**
     * User Pricing Plan
     */
    public function userPlan(): HasOne
    {
        return $this->hasOne(UserPlan::class, 'company_id');
    }

    /**
     * Get the user's application groups.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function application_groups()
    {
        return $this->belongsToMany(ApplicationGroup::class, 'application_group_user', 'application_group_id', 'user_id')->withTimestamps();
    }

    /**
     * Get the user's verification codes.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function verificationCodes()
    {
        return $this->hasMany(VerificationCode::class, 'user_id');
    }

    public function messages()
    {
        return $this->hasMany(Messenger::class, 'from');
    }
}
