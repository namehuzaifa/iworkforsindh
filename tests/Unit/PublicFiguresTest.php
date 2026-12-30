<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\PublicFiguresController;
use App\Services\Website\PublicFigures;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * The totals on the website: the admin's figure when there is one, the real
 * count when the box is empty. Runs on an in-memory SQLite database.
 */
class PublicFiguresTest extends TestCase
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
            $table->string('app_country_type')->nullable();
            $table->unsignedBigInteger('app_country')->nullable();
            $table->timestamps();
        });
        Schema::create('cms', function (Blueprint $table) {
            $table->id();
            $table->string('footer_facebook_link')->nullable();
            $table->string('footer_twitter_link')->nullable();
            $table->timestamps();
        });
        foreach (['candidates', 'companies'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->timestamps();
            });
        }
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active');
        });
        DB::table('courses')->insert([['is_active' => 1], ['is_active' => 1], ['is_active' => 0]]);
        DB::table('settings')->insert(['app_country_type' => 'multiple_base']);
        DB::table('cms')->insert(['footer_facebook_link' => 'https://www.facebook.com/old']);
        DB::table('candidates')->insert([['id' => 1], ['id' => 2], ['id' => 3]]);
        DB::table('companies')->insert([['id' => 1], ['id' => 2]]);
        cache()->flush();
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_30_100000_add_public_figures_and_tiktok_link.php');
    }

    private function submit(array $input, bool $allowed = true): void
    {
        $admin = new class(['id' => 1]) extends GenericUser
        {
            public bool $allowed = true;

            public function can($ability)
            {
                return $this->allowed;
            }
        };
        $admin->allowed = $allowed;
        auth('admin')->setUser($admin);

        $request = Request::create('/admin/settings/figures', 'PUT', $input);
        $request->setLaravelSession(app('session')->driver());
        app(PublicFiguresController::class)->update($request);
    }

    public function test_real_counts_show_before_the_migration_has_run(): void
    {
        $this->assertSame(3, candidate());
        $this->assertSame(2, companies());
    }

    public function test_the_migration_fills_in_the_figures_and_links_once(): void
    {
        candidate(); // the old settings row is now cached
        $this->migration()->up();

        $this->assertSame([139000, 737, 13456], [candidate(), companies(), livejob()]);
        $this->assertSame(['139,000', '5,000+', '1,800+'], array_map([PublicFigures::class, 'text'], ['candidates', 'workers', 'courses']));
        $cms = DB::table('cms')->first();
        $this->assertSame('https://www.facebook.com/share/1AHqPWYKNi/', $cms->footer_facebook_link);
        $this->assertSame('https://x.com/i_Work_4_Sindh', $cms->footer_twitter_link);
        $this->assertSame('https://www.tiktok.com/@iwork4sindh', $cms->footer_tiktok_link);

        PublicFigures::save(['candidates' => 5, 'companies' => 6, 'jobs' => 7]);
        $this->migration()->up();
        $this->assertSame([5, 6, 7], [candidate(), companies(), livejob()]);
    }

    public function test_the_admin_can_enter_a_figure_with_commas_and_empty_a_box(): void
    {
        $this->migration()->up();

        $this->submit(['candidates' => '140,250', 'companies' => '', 'jobs' => ' 14 000 ']);

        $this->assertSame(140250, candidate());
        $this->assertSame(2, companies());
        $this->assertSame(14000, livejob());
        $this->assertNull(PublicFigures::entered('companies'));
        $this->assertSame(3, PublicFigures::counted('candidates'));
    }

    public function test_the_plus_is_only_for_an_entered_round_figure(): void
    {
        $this->migration()->up();
        $this->submit(['candidates' => '9', 'companies' => '9', 'jobs' => '9', 'workers' => '6000+', 'courses' => '']);

        $this->assertSame('6,000+', PublicFigures::text('workers'));
        $this->assertSame('2', PublicFigures::text('courses'));
        $this->assertSame('9', PublicFigures::text('companies'));
    }

    /** Every list page: previous and next only, no page numbers and no total. */
    public function test_the_pager_has_only_previous_and_next(): void
    {
        $page = fn (int $number) => new LengthAwarePaginator(range(1, 12), 96793, 12, $number, ['path' => 'http://portal.test/candidates']);

        foreach (['resources/views', 'resources/themes/modern'] as $design) {
            $view = fn (int $number) => view()->file(base_path($design.'/vendor/pagination/frontend.blade.php'), ['paginator' => $page($number), 'elements' => [[1 => '#', 2 => '#']]])->render();

            $middle = $view(5);
            $this->assertSame(2, substr_count($middle, '<a '), $design);
            $this->assertStringContainsString('page=4', $middle);
            $this->assertStringContainsString('page=6', $middle);
            $text = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('~<style>.*?</style>~s', '', $middle))));
            $this->assertDoesNotMatchRegularExpression('/\d/', $text);
            $this->assertStringNotContainsString('rel="prev"', $view(1));
            $this->assertStringNotContainsString('rel="next"', $view(8067));
        }
    }

    public function test_words_and_negative_numbers_are_refused(): void
    {
        $this->migration()->up();

        foreach (['many', '-5', '0', '12.5'] as $bad) {
            try {
                $this->submit(['candidates' => $bad, 'companies' => '737', 'jobs' => '13456']);
                $this->fail("$bad was accepted");
            } catch (ValidationException $e) {
                $this->assertSame(['candidates'], array_keys($e->errors()));
            }
        }
        $this->assertSame(139000, candidate());
    }

    public function test_an_admin_without_the_settings_permission_is_refused(): void
    {
        $this->migration()->up();

        try {
            $this->submit(['candidates' => '1', 'companies' => '1', 'jobs' => '1'], false);
            $this->fail('The change was accepted.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame(139000, candidate());
    }
}
