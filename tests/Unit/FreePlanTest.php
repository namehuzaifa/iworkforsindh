<?php

namespace Tests\Unit;

use App\Http\Middleware\Api\HasPlanApiMiddleware;
use App\Http\Middleware\HasPlanMiddleware;
use App\Models\Company;
use App\Models\User;
use App\Models\UserPlan;
use App\Services\Company\FreePlan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * No company has to choose a plan: one without a plan gets the free plan, and
 * a plan a company already has stays as it is. Runs on an in-memory SQLite
 * database.
 */
class FreePlanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Run with php -d extension=pdo_sqlite.');
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('default_plan')->default(1);
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('role')->nullable();
            $table->timestamps();
        });
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
        Schema::create('application_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('name');
            $table->integer('order');
            $table->boolean('is_deleteable')->default(true);
            $table->timestamps();
        });
        Schema::create('earnings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('payment_status');
        });
        foreach (['plans', 'user_plans'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                if ($name === 'plans') {
                    $table->string('label');
                    $table->float('price');
                } else {
                    $table->unsignedBigInteger('company_id');
                    $table->unsignedBigInteger('plan_id');
                }
                foreach (['job_limit', 'featured_job_limit', 'highlight_job_limit', 'candidate_cv_view_limit'] as $limit) {
                    $table->unsignedBigInteger($limit)->default(0);
                }
                $table->string('candidate_cv_view_limitation')->default('limited');
                $table->timestamps();
            });
        }

        DB::table('settings')->insert(['default_plan' => 3]);
        DB::table('users')->insert(['id' => 1, 'name' => 'Mill', 'role' => 'company']);
        DB::table('plans')->insert([
            ['id' => 1, 'label' => 'Gold', 'price' => 50, 'job_limit' => 9, 'candidate_cv_view_limitation' => 'limited'],
            ['id' => 2, 'label' => 'Small', 'price' => 0, 'job_limit' => 5, 'candidate_cv_view_limitation' => 'limited'],
            ['id' => 3, 'label' => 'Free Plan', 'price' => 0, 'job_limit' => 20000, 'candidate_cv_view_limitation' => 'unlimited'],
        ]);
    }

    /** A company from before, made without the events of the model. */
    private function olderCompany(): Company
    {
        return Company::findOrFail(DB::table('companies')->insertGetId(['user_id' => 1]));
    }

    private function visit(string $middleware)
    {
        $this->app['auth']->forgetGuards();
        $user = User::findOrFail(1);
        $this->actingAs($user, 'sanctum');
        $this->actingAs($user, 'user');

        return app($middleware)->handle(Request::create('/company/dashboard'), fn () => 'the page');
    }

    public function test_a_new_company_has_the_free_plan_at_once(): void
    {
        $company = Company::create(['user_id' => 1]);

        $plans = UserPlan::where('company_id', $company->id)->get();
        $this->assertCount(1, $plans);
        $this->assertEquals([3, 20000, 'unlimited'], [$plans[0]->plan_id, $plans[0]->job_limit, $plans[0]->candidate_cv_view_limitation]);
        $this->assertSame(5, DB::table('application_groups')->where('company_id', $company->id)->count());
    }

    public function test_a_company_without_a_plan_opens_the_page_and_gets_the_free_plan(): void
    {
        foreach ([HasPlanMiddleware::class, HasPlanApiMiddleware::class] as $middleware) {
            DB::table('user_plans')->delete();
            DB::table('companies')->delete();
            $company = $this->olderCompany();

            $this->assertSame('the page', $this->visit($middleware));
            $this->assertSame('the page', $this->visit($middleware));
            $this->assertSame(1, UserPlan::where('company_id', $company->id)->count());
        }
    }

    public function test_the_plan_a_company_has_is_never_touched(): void
    {
        $company = $this->olderCompany();
        DB::table('user_plans')->insert(['company_id' => $company->id, 'plan_id' => 1, 'job_limit' => 0, 'featured_job_limit' => 2, 'updated_at' => '2025-01-01 00:00:00']);
        $before = DB::table('user_plans')->get()->toArray();

        $this->assertSame('the page', $this->visit(HasPlanMiddleware::class));
        $this->assertSame('the page', $this->visit(HasPlanApiMiddleware::class));
        $this->assertEquals(1, FreePlan::ensure($company)->plan_id);
        $this->assertEquals($before, DB::table('user_plans')->get()->toArray());
    }

    public function test_a_paid_plan_is_never_given_away(): void
    {
        DB::table('settings')->update(['default_plan' => 1]);
        $this->assertEquals(2, FreePlan::ensure($this->olderCompany())->plan_id);

        DB::table('user_plans')->delete();
        DB::table('companies')->delete();
        DB::table('plans')->where('price', 0)->delete();
        $company = Company::create(['user_id' => 1]);
        $this->assertNull(FreePlan::ensure($company));
        // then the plans page is the only way, as before
        $this->assertSame(route('website.plan'), $this->visit(HasPlanMiddleware::class)->getTargetUrl());
    }

    public function test_a_problem_with_plans_does_not_stop_a_sign_up(): void
    {
        Schema::drop('plans');
        $this->assertTrue(Company::create(['user_id' => 1])->exists);
    }
}
