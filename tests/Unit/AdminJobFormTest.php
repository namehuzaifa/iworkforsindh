<?php

namespace Tests\Unit;

use App\Events\JobDeleted;
use App\Events\JobSaved;
use App\Models\Admin;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** The job form of the admin, and the salary rule it shares with the company form. */
class AdminJobFormTest extends TestCase
{
    private User $companyUser;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Run with php -d extension=pdo_sqlite for the isolated admin job form tests.');
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'cache.default' => 'array',
            'session.driver' => 'array',
            'mail.default' => 'array',
            'templatecookie.default_job_provider' => null,
            'templatecookie.map_show' => true,
            'app.locale' => 'en',
            'translatable.locale' => 'en',
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        $this->createFixtureSchema();
        (require database_path('migrations/2026_11_16_000000_add_is_internship_to_jobs_table.php'))->up();
        (require database_path('migrations/2026_12_16_100000_add_is_women_only_to_jobs_table.php'))->up();

        Event::fake([JobSaved::class, JobDeleted::class]);
        Notification::fake();
        Http::preventStrayRequests();
        // Keep sessions, authentication and route-model binding active.
        $this->withoutMiddleware([
            \Modules\Language\Http\Middleware\SetLangMiddleware::class,
            \App\Http\Middleware\CheckForAppMode::class,
            \App\Http\Middleware\AutoSetCountryLanguageCurrency::class,
            \App\Http\Middleware\HasPlanMiddleware::class,
            \App\Http\Middleware\CompanyProfileCompletion::class,
            \App\Http\Middleware\CompanyMiddleware::class,
            \App\Http\Middleware\UserActiveMiddleware::class,
            \App\Http\Middleware\EmailVerifiedMiddleware::class,
        ]);
        $this->app['request']->setLaravelSession($this->app['session.store']);
        view()->share('errors', new ViewErrorBag);

        DB::table('users')->insert([
            'id' => 1, 'name' => 'Test Company', 'username' => 'test-company',
            'email' => 'company@example.test', 'password' => 'unused', 'role' => 'company',
        ]);
        DB::table('admins')->insert(['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@example.test', 'password' => 'unused']);
        DB::table('companies')->insert(['id' => 1, 'user_id' => 1, 'is_profile_verified' => 1, 'is_job_tracking' => 0]);
        DB::table('user_plans')->insert(['company_id' => 1, 'job_limit' => 100, 'featured_job_limit' => 100, 'highlight_job_limit' => 100]);
        DB::table('settings')->insert([
            'id' => 1, 'job_auto_approved' => 1, 'edited_job_auto_approved' => 1,
            'featured_job_days' => 0, 'highlight_job_days' => 0, 'app_country_type' => 'multiple_base',
        ]);
        foreach (['job_categories', 'job_roles', 'job_types', 'education', 'experiences', 'salary_types'] as $table) {
            DB::table($table)->insert(['id' => 1, 'name' => $table === 'job_types' ? 'Full Time' : 'Technology', 'slug' => 'technology']);
        }
        foreach (['job_category' => 'job_category_translations', 'job_role' => 'job_role_translations', 'job_type' => 'job_type_translations', 'experience' => 'experience_translations', 'education' => 'education_translations', 'salary_type' => 'salary_type_translations', 'skill' => 'skill_translations', 'tag' => 'tag_translations'] as $foreign => $table) {
            DB::table($table)->insert([$foreign.'_id' => 1, 'locale' => 'en', 'name' => $foreign === 'job_type' ? 'Full Time' : 'Technology']);
        }

        $this->companyUser = User::findOrFail(1);
        $this->companyUser->setRelation('company', Company::findOrFail(1));
        foreach (['job.create', 'job.update', 'job.view'] as $index => $permission) {
            DB::table('permissions')->insert(['id' => $index + 1, 'name' => $permission, 'guard_name' => 'admin']);
            DB::table('model_has_permissions')->insert([
                'permission_id' => $index + 1, 'model_id' => 1, 'model_type' => Admin::class,
            ]);
        }
        $this->app->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * A small job-domain fixture avoids the legacy global seeders and never
     * connects to, refreshes, or writes the application's real database.
     */
    private function createFixtureSchema(): void
    {
        foreach (['users', 'admins'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                foreach (['name', 'email', 'password', 'username', 'role'] as $column) {
                    $table->string($column)->nullable();
                }
                $table->timestamps();
            });
        }
        foreach (['permissions', 'roles'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
            });
        }
        foreach (['model_has_permissions' => 'permission_id', 'model_has_roles' => 'role_id'] as $name => $foreign) {
            Schema::create($name, function (Blueprint $table) use ($foreign) {
                $table->unsignedBigInteger($foreign);
                $table->unsignedBigInteger('model_id');
                $table->string('model_type');
            });
        }
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->boolean('is_job_tracking')->default(false);
            $table->boolean('is_profile_verified')->default(true);
            $table->timestamps();
        });
        Schema::create('user_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->integer('job_limit')->default(100);
            $table->integer('featured_job_limit')->default(100);
            $table->integer('highlight_job_limit')->default(100);
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            foreach (['job_auto_approved', 'edited_job_auto_approved', 'duplicate_check_enabled'] as $column) {
                $table->boolean($column)->default(false);
            }
            $table->integer('featured_job_days')->default(0);
            $table->integer('highlight_job_days')->default(0);
            $table->string('app_country_type')->nullable();
            $table->unsignedBigInteger('app_country')->nullable();
            $table->timestamps();
        });
        foreach (['job_categories', 'job_roles', 'job_types', 'education', 'experiences', 'salary_types', 'skills', 'tags', 'countries'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug')->nullable();
                $table->boolean('show_popular_list')->default(false);
                $table->timestamps();
            });
        }
        foreach (['job_category' => 'job_category_translations', 'job_role' => 'job_role_translations', 'job_type' => 'job_type_translations', 'experience' => 'experience_translations', 'education' => 'education_translations', 'salary_type' => 'salary_type_translations', 'skill' => 'skill_translations', 'tag' => 'tag_translations'] as $foreign => $name) {
            Schema::create($name, function (Blueprint $table) use ($foreign) {
                $table->id();
                $table->unsignedBigInteger($foreign.'_id');
                $table->string('locale');
                $table->string('name');
                $table->timestamps();
            });
        }
        require_once database_path('migrations/2022_01_29_133751_create_jobs_table.php');
        (new \CreateJobsTable)->up();
        require_once database_path('migrations/2022_12_20_094532_change_salary_column_to_jobs_table.php');
        (new \ChangeSalaryColumnToJobsTable)->up();
        Schema::table('jobs', function (Blueprint $table) {
            $table->string('salary_mode')->default('range');
            $table->string('custom_salary')->nullable();
            $table->string('company_name')->nullable();
            $table->date('featured_until')->nullable();
            $table->date('highlight_until')->nullable();
            $table->unsignedBigInteger('parent_job_id')->nullable();
            $table->boolean('waiting_for_edit_approval')->default(false);
            foreach (['address', 'neighborhood', 'locality', 'place', 'district', 'postcode', 'region', 'country', 'long', 'lat', 'exact_location'] as $column) {
                $table->string($column)->nullable();
            }
        });
        foreach (['bookmark_candidate_job', 'applied_jobs'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->unsignedBigInteger('job_id');
                $table->unsignedBigInteger('candidate_id');
                $table->timestamps();
            });
        }
        Schema::create('job_tag', function (Blueprint $table) {
            $table->unsignedBigInteger('job_id');
            $table->unsignedBigInteger('tag_id');
        });
        foreach (['benefit' => 'benefit_translations'] as $foreign => $name) {
            Schema::create($name, function (Blueprint $table) use ($foreign) {
                $table->id();
                $table->unsignedBigInteger($foreign.'_id');
                $table->string('locale');
                $table->string('name');
                $table->timestamps();
            });
        }
        Schema::create('benefits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->timestamps();
        });
        Schema::create('job_benefit', function (Blueprint $table) {
            $table->unsignedBigInteger('job_id');
            $table->unsignedBigInteger('benefit_id');
        });
        Schema::create('job_skills', function (Blueprint $table) {
            $table->unsignedBigInteger('job_id');
            $table->unsignedBigInteger('skill_id');
        });
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->timestamps();
        });
        DB::table('languages')->insert(['name' => 'English', 'code' => 'en']);
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('candidate_job_alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_role_id');
            $table->unsignedBigInteger('candidate_id');
        });
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Admin form test '.uniqid(),
            'company_id' => 1, 'category_id' => 1, 'role_id' => 1,
            'education' => 1, 'experience' => 1, 'job_type' => 1,
            'salary_mode' => 'range', 'custom_salary' => 'Competitive', 'min_salary' => 10000, 'max_salary' => 30000,
            'min_age' => 17, 'max_age' => 40, 'salary_type' => 1,
            'vacancies' => '2', 'deadline' => now()->addMonth()->format('Y-m-d'),
            'description' => 'A meaningful job description that explains the role, responsibilities, skills, and practical opportunities.',
            'apply_on' => 'app', 'tags' => [], 'benefits' => [],
            'job_city' => 'karachi',
        ], $overrides);
    }

    private function send(array $overrides): \Illuminate\Testing\TestResponse
    {
        $this->actingAs(Admin::findOrFail(1), 'admin');

        return $this->from('/admin/job/create')->post(route('job.store'), $this->payload($overrides));
    }

    private function saved(array $overrides): Job
    {
        $this->send($overrides)->assertSessionHasNoErrors()->assertRedirect(route('job.index'));
        $this->assertNull(session('error'), (string) session('error'));

        return Job::latest('id')->firstOrFail();
    }

    /** What was typed (min, max) => what is saved. */
    private const SALARIES = [
        [['20000', '30000'], [20000, 30000]],
        [['20000', ''], [20000, 20000]],
        [['', '30000'], [null, 30000]],
        [['', ''], [null, null]],
        [['20000', '20000'], [20000, 20000]],
    ];

    public function test_one_salary_box_may_be_left_empty(): void
    {
        foreach (self::SALARIES as [$typed, $kept]) {
            $job = $this->saved(['min_salary' => $typed[0], 'max_salary' => $typed[1]]);
            $this->assertEquals($kept, [$job->min_salary, $job->max_salary]);

            $this->put(route('job.update', $job->id), $this->payload(['min_salary' => $typed[0], 'max_salary' => $typed[1]]))->assertSessionHasNoErrors();
            $this->assertEquals($kept, [$job->fresh()->min_salary, $job->fresh()->max_salary]);
        }
    }

    public function test_the_company_form_has_the_same_salary_rule(): void
    {
        $this->actingAs($this->companyUser, 'user');
        foreach (self::SALARIES as [$typed, $kept]) {
            $payload = $this->payload(['min_salary' => $typed[0], 'max_salary' => $typed[1]]);
            $this->post(route('company.job.store'), $payload);
            $job = Job::where('title', $payload['title'])->firstOrFail();
            $this->assertEquals($kept, [$job->min_salary, $job->max_salary]);
        }
    }

    public function test_wrong_salaries_get_a_message_and_no_job(): void
    {
        foreach ([['30000', '20000'], ['20000', '99999999999'], ['', '-5'], ['20000', 'abc']] as [$min, $max]) {
            $this->send(['min_salary' => $min, 'max_salary' => $max])->assertRedirect('/admin/job/create')->assertSessionHasErrors('max_salary');
        }
        $this->send(['min_salary' => 'abc', 'max_salary' => '20000'])->assertSessionHasErrors('min_salary');
        $this->assertSame(0, Job::count());
    }

    public function test_a_custom_salary_ignores_the_hidden_range(): void
    {
        $job = $this->saved(['salary_mode' => 'custom', 'custom_salary' => 'Negotiable', 'min_salary' => '5000', 'max_salary' => '10']);
        $this->assertSame('Negotiable', $job->custom_salary);
        $this->assertNull($job->min_salary);
        $this->assertNull($job->max_salary);
    }

    public function test_typed_tags_skills_and_benefits_are_added_once(): void
    {
        foreach ([1, 2] as $_) {
            $job = $this->saved(['tags' => ['Night shift'], 'skills' => ['3D Max'], 'benefits' => ['Free lunch']]);
            $this->assertSame(['Night shift'], $job->tags->pluck('name')->all());
            $this->assertSame(['3D Max'], $job->skills->pluck('name')->all());
            $this->assertSame(['Free lunch'], $job->benefits->pluck('name')->all());
        }
        foreach (['tags', 'skills', 'benefits'] as $table) {
            $this->assertSame(1, DB::table($table)->count());
        }
        $this->put(route('job.update', $job->id), $this->payload(['benefits' => ['1', 'Transport']]))->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['Free lunch', 'Transport'], $job->fresh()->benefits->pluck('name')->all());
    }

    public function test_applying_by_email_or_link_needs_the_address(): void
    {
        $this->send(['apply_on' => ''])->assertSessionHasErrors('apply_on');
        $this->send(['apply_on' => 'email'])->assertSessionHasErrors('apply_email');
        $this->send(['apply_on' => 'custom_url'])->assertSessionHasErrors('apply_url');
        $this->assertSame(0, Job::count());
        $this->assertSame('hr@example.test', $this->saved(['apply_on' => 'email', 'apply_email' => 'hr@example.test'])->apply_email);
    }

    public function test_a_failure_halfway_leaves_no_job_and_keeps_what_was_typed(): void
    {
        Schema::drop('job_skills');
        $response = $this->send(['title' => 'Half made', 'skills' => ['Welding']]);
        $response->assertRedirect('/admin/job/create');
        $this->assertStringContainsString('job_skills', session('error'));
        $this->assertSame('Half made', session()->getOldInput('title'));
        $this->assertSame(0, Job::count());
        $this->assertSame(0, DB::table('skills')->count());
    }

    public function test_an_edit_can_empty_the_optional_lists_and_older_forms_keep_them(): void
    {
        $job = $this->saved(['tags' => ['Night shift'], 'skills' => ['Welding'], 'benefits' => ['Free lunch']]);
        $counts = fn () => [$job->tags()->count(), $job->skills()->count(), $job->benefits()->count()];

        $payload = $this->payload();
        unset($payload['tags'], $payload['benefits']);
        $this->put(route('job.update', $job->id), $payload)->assertSessionHasNoErrors();
        $this->assertSame([1, 1, 1], $counts());

        $this->put(route('job.update', $job->id), $payload + ['tags' => '', 'skills' => '', 'benefits' => ''])->assertSessionHasNoErrors();
        $this->assertNull(session('error'), (string) session('error'));
        $this->assertSame([0, 0, 0], $counts());
    }

    private function companyFields(?Job $job, array $old = []): string
    {
        session()->put('_old_input', $old);

        return (string) $this->blade('<x-forms.job-company :companies="$companies" :job="$job" />', [
            'companies' => Company::with('user:id,name')->get(), 'job' => $job,
        ]);
    }

    public function test_only_the_company_or_the_name_is_asked_for(): void
    {
        $account = $this->saved([]);
        $nameOnly = (new Job)->forceFill(['company_id' => null, 'company_name' => 'Corner Shop']);

        foreach ([[null, [], false], [$account, [], false], [$nameOnly, [], true],
            [null, ['title' => 'x', 'is_just_name' => '1'], true], [$nameOnly, ['title' => 'x'], false]] as [$job, $old, $justName]) {
            $html = $this->companyFields($job, $old);
            $this->assertSame($justName, (bool) preg_match('/class="[^"]*d-none[^"]*" id="company-input-select"/', $html));
            $this->assertSame(! $justName, (bool) preg_match('/class="[^"]*d-none[^"]*" id="company_name_container"/', $html));
            $this->assertSame($justName, (bool) preg_match('/id="just_name"\s+checked/', $html));
        }
    }

    public function test_tags_benefits_and_skills_are_not_shown_as_required(): void
    {
        session()->put('_old_input', []);
        DB::table('tags')->insert(['id' => 5]);
        DB::table('tag_translations')->insert(['tag_id' => 5, 'locale' => 'en', 'name' => 'Listed']);
        $draw = fn () => (string) $this->blade('<x-forms.job-options name="tags" :options="$tags" />', ['tags' => \App\Models\Tag::all()]);
        $this->assertStringNotContainsString('*', strip_tags($draw()));
        $this->assertStringNotContainsString('selected', $draw());

        session()->put('_old_input', ['tags' => ['5', 'Typed one']]);
        $this->assertMatchesRegularExpression('/value="5"\s+selected/', $draw());
        $this->assertStringContainsString('<option value="Typed one" selected>', $draw());
    }

    public function test_the_form_has_one_email_box(): void
    {
        $form = file_get_contents(resource_path('views/backend/Job/create.blade.php'));
        $this->assertSame(1, substr_count($form, '<input id="apply_email"'));
        $this->assertSame(1, substr_count($form, 'id="apply_email_div"'));
    }
}
