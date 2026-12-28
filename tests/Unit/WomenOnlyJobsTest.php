<?php

namespace Tests\Unit;

use App\Events\JobDeleted;
use App\Events\JobSaved;
use App\Http\Controllers\Admin\JobController;
use App\Models\Admin;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Services\Website\Job\JobListService;
use App\Support\DistrictTopics;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class WomenOnlyJobsTest extends TestCase
{
    private User $companyUser;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Run with php -d extension=pdo_sqlite for the isolated women-only job tests.');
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
            'id' => 1, 'name' => 'Internship Test Company', 'username' => 'internship-test-company',
            'email' => 'internship-company@example.test', 'password' => 'unused', 'role' => 'company',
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
     * The actual new migration is exercised against this existing jobs table.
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
            'title' => 'Women only test '.uniqid(),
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

    private function location(): array
    {
        return ['country' => 'Pakistan', 'region' => 'Sindh', 'district' => 'Karachi', 'lng' => 67.01, 'lat' => 24.86];
    }

    private function job(array $overrides = []): Job
    {
        return Job::create(array_replace([
            'title' => 'Technology position '.uniqid(), 'company_id' => 1,
            'category_id' => 1, 'role_id' => 1, 'experience_id' => 1, 'education_id' => 1,
            'job_type_id' => 1, 'salary_type_id' => 1, 'vacancies' => '2',
            'min_salary' => 10000, 'max_salary' => 30000, 'salary_mode' => 'range',
            'deadline' => now()->addMonth()->format('Y-m-d'), 'description' => 'Technology opportunity in Karachi',
            'status' => 'active', 'apply_on' => 'app', 'country' => 'Pakistan', 'address' => 'karachi-sindh-pakistan',
        ], $overrides));
    }

    private function search(array $parameters = [], ?string $category = null): array
    {
        $request = Request::create('/jobs', 'GET', $parameters);
        $request->setLaravelSession($this->app['session.store']);
        $this->app->instance('request', $request);

        return $category
            ? (new JobListService)->categoryJobs($request, $category)
            : (new JobListService)->jobs($request);
    }


    public function test_migration_defaults_existing_jobs_to_open_to_everyone_and_is_reversible(): void
    {
        $job = $this->job();
        $this->assertFalse($job->fresh()->is_women_only);
        $migration = require database_path('migrations/2026_12_16_100000_add_is_women_only_to_jobs_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('jobs', 'is_women_only'));
        $this->assertTrue(Schema::hasColumn('jobs', 'is_internship'));
        $migration->up();
        $this->assertSame(1, Job::count());
        $this->assertFalse($job->fresh()->is_women_only);
    }

    public function test_admin_can_create_women_only_and_open_jobs_through_the_real_route(): void
    {
        $this->actingAs(Admin::findOrFail(1), 'admin');
        foreach ([1, 0, null] as $flag) {
            $payload = $this->payload();
            if ($flag !== null) {
                $payload['is_women_only'] = $flag;
            }
            $response = $this->withSession(['location' => $this->location()])
                ->post(route('job.store'), $payload);
            $this->assertNull(session('error'), (string) session('error'));
            $response->assertSessionHasNoErrors()->assertRedirect(route('job.index'));
            $job = Job::where('title', $payload['title'])->firstOrFail();
            $this->assertSame($flag === 1, $job->is_women_only);
            $this->assertFalse($job->is_internship);
            $this->assertSame(1, $job->job_type_id);
        }
    }

    public function test_company_can_create_women_only_and_open_jobs_through_the_real_route(): void
    {
        $this->actingAs($this->companyUser, 'user');
        foreach (['1', '0', null] as $flag) {
            $payload = $this->payload();
            if ($flag !== null) {
                $payload['is_women_only'] = $flag;
            }
            $response = $this->withSession(['location' => $this->location()])
                ->post(route('company.job.store'), $payload);
            $job = Job::where('title', $payload['title'])->firstOrFail();
            $response->assertRedirect(route('company.job.promote.show', $job->slug))->assertSessionHasNoErrors();
            $this->assertSame($flag === '1', $job->is_women_only);
        }
        $this->assertSame(3, Job::count());
    }

    public function test_a_job_can_be_both_an_internship_and_women_only(): void
    {
        $this->actingAs($this->companyUser, 'user');
        $payload = $this->payload(['is_internship' => '1', 'is_women_only' => '1']);
        $this->withSession(['location' => $this->location()])
            ->post(route('company.job.store'), $payload)->assertSessionHasNoErrors();
        $job = Job::where('title', $payload['title'])->firstOrFail();
        $this->assertTrue($job->is_internship);
        $this->assertTrue($job->is_women_only);
    }

    public function test_pay_per_job_creation_saves_the_women_only_flag(): void
    {
        $this->actingAs($this->companyUser, 'user');
        foreach ([1, 0, null] as $flag) {
            $payload = $this->payload();
            if ($flag !== null) {
                $payload['is_women_only'] = $flag;
            }
            session()->put('job_request', $payload);
            session()->put('location', $this->location());
            $job = (new \App\Services\Website\Job\PayPerJobService)->execute();
            $this->assertSame($flag === 1, $job->fresh()->is_women_only);
        }
    }

    public function test_an_invalid_flag_is_rejected_without_creating_a_job(): void
    {
        $this->actingAs($this->companyUser, 'user');
        $this->withSession(['location' => $this->location()])
            ->post(route('company.job.store'), $this->payload(['is_women_only' => 'not-a-boolean']))
            ->assertSessionHasErrors('is_women_only');
        $this->actingAs(Admin::findOrFail(1), 'admin');
        $this->withSession(['location' => $this->location()])
            ->post(route('job.store'), $this->payload(['is_women_only' => ['1']]))
            ->assertSessionHasErrors('is_women_only');
        $this->assertSame(0, Job::count());
    }

    public function test_admin_edit_can_check_uncheck_and_keep_the_flag_for_older_forms(): void
    {
        $this->actingAs(Admin::findOrFail(1), 'admin');
        $job = $this->job(['is_women_only' => true]);
        $payload = $this->payload(['title' => $job->title]);
        $this->put(route('job.update', $job->id), $payload)->assertSessionHasNoErrors();
        $this->assertTrue($job->fresh()->is_women_only);
        foreach ([0, 1] as $flag) {
            $this->put(route('job.update', $job->id), $payload + ['is_women_only' => $flag])->assertSessionHasNoErrors();
            $this->assertSame((bool) $flag, $job->fresh()->is_women_only);
        }
    }

    public function test_company_edit_can_check_uncheck_and_keep_the_flag_for_older_forms(): void
    {
        $this->actingAs($this->companyUser, 'user');
        $job = $this->job(['is_women_only' => true]);
        $payload = $this->payload(['title' => $job->title]);
        $this->put(route('company.job.update', $job->slug), $payload)->assertRedirect(route('company.myjob'));
        $this->assertTrue($job->fresh()->is_women_only);
        foreach ([0, 1] as $flag) {
            $this->put(route('company.job.update', $job->slug), $payload + ['is_women_only' => $flag])
                ->assertRedirect(route('company.myjob'))->assertSessionHasNoErrors();
            $this->assertSame((bool) $flag, $job->fresh()->is_women_only);
        }
    }

    public function test_pending_edit_and_admin_approval_keep_the_flag(): void
    {
        DB::table('settings')->update(['edited_job_auto_approved' => 0]);
        $this->actingAs($this->companyUser, 'user');
        $job = $this->job(['is_women_only' => false]);
        $payload = $this->payload(['title' => $job->title, 'is_women_only' => 1]);
        $this->put(route('company.job.update', $job->slug), $payload)->assertRedirect(route('company.myjob'));
        $draft = Job::where('parent_job_id', $job->id)->firstOrFail();
        $this->assertTrue($draft->is_women_only);
        $this->assertFalse($job->fresh()->is_women_only);

        $this->put(route('company.job.update', $job->slug), array_replace($payload, ['is_women_only' => 0]))
            ->assertRedirect(route('company.myjob'));
        $this->assertFalse($draft->fresh()->is_women_only);

        $this->put(route('company.job.update', $job->slug), $payload)->assertRedirect(route('company.myjob'));
        (new JobController)->editedApproved($draft->fresh());
        $this->assertTrue($job->fresh()->is_women_only);
        $this->assertNull($draft->fresh());
    }

    public function test_website_filter_returns_only_the_right_jobs(): void
    {
        $women = $this->job(['is_women_only' => true]);
        $open = $this->job(['is_women_only' => false]);
        $this->job(['is_women_only' => true, 'status' => 'pending']);
        $this->job(['is_women_only' => true, 'waiting_for_edit_approval' => true]);
        $this->assertEqualsCanonicalizing([$women->id, $open->id], $this->search()['jobs']->pluck('id')->all());
        $this->assertSame([$women->id], $this->search(['is_women_only' => '1'])['jobs']->pluck('id')->all());
        $this->assertSame([$open->id], $this->search(['is_women_only' => '0'])['jobs']->pluck('id')->all());
        foreach (['', 'invalid', ['1']] as $invalid) {
            $this->assertSame(2, $this->search(['is_women_only' => $invalid])['jobs']->total());
        }
    }

    public function test_women_only_and_internship_filters_work_together_and_with_other_filters(): void
    {
        $both = $this->job(['title' => 'Target developer', 'is_women_only' => true, 'is_internship' => true]);
        $womenJob = $this->job(['title' => 'Target developer', 'is_women_only' => true, 'is_internship' => false]);
        $this->job(['title' => 'Target developer', 'is_women_only' => false, 'is_internship' => true]);
        $this->job(['title' => 'Different role', 'is_women_only' => true, 'is_internship' => true]);
        $this->job(['title' => 'Target developer', 'is_women_only' => true, 'max_salary' => 90000]);

        $base = ['keyword' => 'Target', 'location' => 'Karachi', 'category' => 'technology',
            'job_type' => 'Full Time', 'price_min' => 5000, 'price_max' => 40000];
        $this->assertSame([$both->id], $this->search($base + ['is_women_only' => '1', 'is_internship' => '1'])['jobs']->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$both->id, $womenJob->id],
            $this->search($base + ['is_women_only' => '1'])['jobs']->pluck('id')->all());
    }

    public function test_category_and_featured_results_respect_the_filter(): void
    {
        $women = $this->job(['is_women_only' => true, 'featured' => 1]);
        $open = $this->job(['is_women_only' => false, 'featured' => 1]);
        $found = $this->search(['is_women_only' => '1'], 'technology');
        $this->assertSame([$women->id], $found['jobs']->pluck('id')->all());
        $this->assertSame([$women->id], $found['featured_jobs']->pluck('id')->all());
        $this->assertSame([$open->id], $this->search(['is_women_only' => '0'], 'technology')['jobs']->pluck('id')->all());
        $this->assertSame(2, $this->search([], 'technology')['jobs']->total());
    }

    public function test_load_more_keeps_the_filter_and_never_mixes_in_outside_jobs(): void
    {
        for ($i = 0; $i < 21; $i++) {
            $this->job(['is_women_only' => true]);
            if ($i % 4 === 0) {
                $this->job(['is_women_only' => false]);
            }
        }
        $data = $this->search(['is_women_only' => '1']);
        $this->assertSame(21, $data['jobs']->total());
        $this->assertCount(18, $data['jobs']);
        $this->assertStringContainsString('is_women_only=1', $data['jobs']->nextPageUrl());
        $request = Request::create('/loadmore', 'GET', ['is_women_only' => '1', 'page' => 1, 'id' => $data['jobs']->last()->id]);
        $more = (new JobListService)->loadMore($request);
        $this->assertCount(3, $more);
        $this->assertTrue($more->every(fn ($job) => $job->is_women_only));
        $this->assertEmpty(array_intersect($data['jobs']->pluck('id')->all(), $more->pluck('id')->all()));

        config(['templatecookie.default_job_provider' => 'careerjet', 'templatecookie.careerjet_id' => 'must-not-be-called']);
        $service = \Mockery::mock(JobListService::class)->makePartial();
        $service->shouldNotReceive('getCareerjetJobs');
        $service->shouldNotReceive('getCareerjetJobsCategory');
        $service->jobs(Request::create('/jobs', 'GET', ['is_women_only' => '0', 'keyword' => 'nothing matches']));
        $service->categoryJobs(Request::create('/jobs', 'GET', ['is_women_only' => '1']), 'technology');
        $this->assertTrue($service->loadMore(Request::create('/loadmore', 'GET', ['is_women_only' => '1', 'page' => 2]))->isEmpty());
    }

    public function test_checkbox_filter_and_active_chip_render(): void
    {
        $job = $this->job(['is_women_only' => true]);
        $checked = Blade::render('<x-forms.women-only-checkbox :job="$job" />', ['job' => $job]);
        $this->assertMatchesRegularExpression('/id="is_women_only"[^>]*checked/s', $checked);
        $this->assertStringContainsString('This job is only for women', $checked);
        session()->put('_old_input', ['is_women_only' => '0']);
        $unchecked = Blade::render('<x-forms.women-only-checkbox :job="$job" />', ['job' => $job]);
        $this->assertDoesNotMatchRegularExpression('/id="is_women_only"[^>]*checked/s', $unchecked);
        $this->assertStringContainsString('type="hidden" name="is_women_only" value="0"', $unchecked);
        session()->forget('_old_input');
        $empty = Blade::render('<x-forms.women-only-checkbox />');
        $this->assertDoesNotMatchRegularExpression('/id="is_women_only"[^>]*checked/s', $empty);

        $this->search(['is_women_only' => '1', 'keyword' => 'Technology']);
        $filter = Blade::render('<x-website.job.women-only-filter />');
        $this->assertStringContainsString('Jobs for Women', $filter);
        $this->assertSame(1, substr_count($filter, 'type="radio"'));
        $this->assertMatchesRegularExpression('/id="women-only-filter"[^>]*name="is_women_only"[^>]*value="1"[^>]*checked/s', $filter);

        $this->search(['keyword' => 'Technology']);
        $this->assertDoesNotMatchRegularExpression('/id="women-only-filter"[^>]*checked/s', Blade::render('<x-website.job.women-only-filter />'));
        $this->assertSame('', trim(Blade::render('<x-website.job.women-only-active-filter />')));

        $this->search(['is_women_only' => '1', 'keyword' => 'Technology']);
        $active = Blade::render('<x-website.job.women-only-active-filter />');
        $this->assertStringContainsString('Women only', $active);
        $this->assertStringContainsString("namedItem('is_women_only').checked = false", $active);
        $this->assertStringContainsString('requestSubmit()', $active);
    }

    public function test_app_job_lists_filter_and_every_job_carries_the_flag(): void
    {
        $women = $this->job(['is_women_only' => true]);
        $open = $this->job(['is_women_only' => false]);
        $api = function (string $service, array $parameters) {
            $request = Request::create('/api/jobs', 'GET', $parameters);
            $this->app->instance('request', $request);
            $result = (new $service)->execute($request);

            return collect($result instanceof \Illuminate\Http\Resources\Json\ResourceCollection
                ? $result->toArray($request) : $result->items());
        };

        foreach ([\App\Services\API\Website\JobApiService::class, \App\Services\API\Website\JobPageService::class] as $service) {
            $all = $api($service, []);
            $this->assertEqualsCanonicalizing([$women->id, $open->id], $all->pluck('id')->all(), $service);
            $this->assertSame([$women->id => true, $open->id => false],
                $all->mapWithKeys(fn ($job) => [$job['id'] => $job['is_women_only']])->sortKeys()->all(), $service);
            $this->assertSame([$women->id], $api($service, ['is_women_only' => '1'])->pluck('id')->all(), $service);
            $this->assertSame([$open->id], $api($service, ['is_women_only' => '0'])->pluck('id')->all(), $service);
            $this->assertSame([$women->id], $api($service, ['is_women_only' => 1])->pluck('id')->all(), $service);
        }

        // The fixture has no benefits or tags tables; the job has none.
        $fresh = $women->fresh()->setRelation('benefits', collect())->setRelation('tags', collect());
        $detail = (new \App\Http\Resources\Job\JobDetailResource($fresh))->toArray(request());
        $this->assertTrue($detail['is_women_only']);
        $this->assertFalse($detail['is_internship']);
    }

    public function test_app_job_lists_filter_by_district_and_its_other_names(): void
    {
        // SQLite has no REGEXP of its own; MySQL and MariaDB do
        DB::connection()->getPdo()->sqliteCreateFunction('regexp',
            fn ($pattern, $value) => $value === null ? null : preg_match('/'.$pattern.'/', $value), 2);

        $none = ['district' => null, 'place' => null, 'exact_location' => null, 'address' => 'pakistan'];
        $ids = array_map(fn (array $where) => $this->job($where + $none)->id, [
            'karachi' => ['district' => 'Karachi Division'],
            'malir' => ['exact_location' => 'MALIR,Pakistan'],
            'nawabshah' => ['place' => 'Nawabshah'],
            'mirpur khas' => ['address' => 'mirpur-khas-sindh-pakistan'],
            'mithi' => ['district' => 'Mithi'],
            'tharwala' => ['district' => 'Tharwala'],
            'lahore' => ['district' => 'Lahore'],
            'sindh' => ['district' => 'All over Sindh', 'place' => 'All over Sindh', 'exact_location' => 'All over Sindh,Pakistan'],
        ]);
        $names = array_flip($ids);

        foreach ([\App\Services\API\Website\JobApiService::class, \App\Services\API\Website\JobPageService::class] as $service) {
            $found = function ($district, array $more = []) use ($service, $names) {
                $request = Request::create('/api/jobs', 'GET', ['district' => $district] + $more);
                $this->app->instance('request', $request);

                return collect((new $service)->execute($request)->items())->map(fn ($job) => $names[$job['id']])->sort()->values()->all();
            };

            $this->assertSame(['karachi', 'malir', 'sindh'], $found('karachi'), $service);
            $this->assertSame(['karachi', 'malir', 'sindh'], $found('Keamari'), $service);
            $this->assertSame(['nawabshah', 'sindh'], $found('Shaheed Benazirabad'), $service);
            $this->assertSame(['mirpur khas', 'sindh'], $found('Mirpurkhas'), $service);
            // whole words only
            $this->assertSame(['mithi', 'sindh'], $found('Tharparkar'), $service);
            // a place outside Sindh is matched by its own name only
            $this->assertSame(['lahore'], $found('Lahore'), $service);
            $this->assertSame(['sindh'], $found('Sukkur'), $service);
            $this->assertSame(['sindh'], $found('All over Sindh'), $service);
            $this->assertSame([], $found('---'), $service);
            // together with another filter
            $this->assertSame([], $found('Karachi', ['is_women_only' => '1']), $service);
            // empty or not sent: every job
            $this->assertCount(8, $found(''), $service);
            $this->assertCount(8, $found(null), $service);
        }
    }

    public function test_home_section_lists_remote_women_jobs_and_links_to_the_women_filter_only(): void
    {
        $job = $this->job(['title' => 'Female Science Teacher', 'is_women_only' => true, 'is_remote' => true, 'district' => 'Karachi']);
        $filterUrl = e(route('website.job', ['is_women_only' => 1]));
        $this->assertStringEndsWith('/jobs?is_women_only=1', $filterUrl);

        $html = Blade::render("@include('frontend.partials.women-jobs')", [
            'women_jobs' => collect([$job->fresh()->load('company.user', 'job_type')]),
            'women_jobs_count' => 1,
        ]);
        $this->assertStringContainsString('Remote Jobs', $html);
        $this->assertStringContainsString('Your next workday starts at home.', $html);
        $this->assertStringContainsString('Female Science Teacher', $html);
        $this->assertStringContainsString('Internship Test Company · Karachi', $html);
        $this->assertStringContainsString(route('website.job.details', $job->slug), $html);
        $this->assertSame(2, substr_count($html, 'href="'.$filterUrl.'"'));
        $this->assertStringNotContainsString('is_remote', $html);
        $this->assertStringContainsString('Explore Jobs for Women', $html);
        $this->assertStringContainsString('View all jobs for women', $html);
        $this->assertMatchesRegularExpression('/<strong>1<\/strong>\s*job for women/', $html);
        $this->assertDoesNotMatchRegularExpression('/<\/strong>\s*remote job/', $html);
        $this->assertStringNotContainsString('No remote jobs for women right now', $html);

        $empty = Blade::render("@include('frontend.partials.women-jobs')", ['women_jobs' => collect(), 'women_jobs_count' => 0]);
        $this->assertStringContainsString('No remote jobs for women right now', $empty);
        $this->assertStringNotContainsString('women-jobs-count', $empty);
        $this->assertSame(1, substr_count($empty, 'href="'.$filterUrl.'"'));
    }

    public function test_website_filters_women_only_and_remote_together(): void
    {
        $match = $this->job(['is_women_only' => true, 'is_remote' => true]);
        $this->job(['is_women_only' => true, 'is_remote' => false]);
        $this->job(['is_women_only' => false, 'is_remote' => true]);
        $this->assertSame([$match->id], $this->search(['is_women_only' => '1', 'is_remote' => '1'])['jobs']->pluck('id')->all());
    }

    public function test_company_and_admin_can_post_a_job_for_all_over_sindh(): void
    {
        view()->share('errors', new ViewErrorBag);
        $select = Blade::render('<x-forms.job-city-select />');
        $this->assertMatchesRegularExpression('/Select a city<\/option>\s*<option value="sindh"\s*>All over Sindh<\/option>/', $select);

        $this->actingAs($this->companyUser, 'user');
        $payload = $this->payload(['job_city' => 'sindh']);
        $this->post(route('company.job.store'), $payload)->assertSessionHasNoErrors();
        $job = Job::where('title', $payload['title'])->firstOrFail();
        $this->assertSame('All over Sindh', $job->district);
        $this->assertSame('All over Sindh,Pakistan', $job->exact_location);
        $this->assertSame('Sindh', $job->region);
        $this->assertSame(array_keys(config('job_districts')), DistrictTopics::forJob($job));

        $this->actingAs(Admin::findOrFail(1), 'admin');
        $payload = $this->payload(['job_city' => 'sindh']);
        $this->post(route('job.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('job.index'));
        $this->assertSame('All over Sindh', Job::where('title', $payload['title'])->firstOrFail()->district);

        $this->post(route('job.store'), $this->payload(['job_city' => 'lahore']))->assertSessionHasErrors('job_city');
    }

    public function test_home_page_shows_the_women_section_on_desktop_only_and_no_internship_on_mobile(): void
    {
        $page = file_get_contents(resource_path('views/frontend/pages/index-3.blade.php'));
        $mobileStart = strpos($page, "@section('mobile')");
        $this->assertNotFalse($mobileStart);
        $desktop = substr($page, 0, $mobileStart);
        $mobile = substr($page, $mobileStart);

        $this->assertStringContainsString("@include('frontend.partials.women-jobs')", $desktop);
        $this->assertStringContainsString("@include('frontend.partials.women-jobs-styles')", $desktop);
        $this->assertStringContainsString("@include('frontend.partials.internship-programs'", $desktop);
        $this->assertStringNotContainsString('women-jobs', $mobile);
        $this->assertStringNotContainsString('internship-programs', $mobile);
    }
}
