<?php

namespace Tests\Unit;

use App\Http\Middleware\ApplyTheme;
use App\Models\Setting;
use App\Services\Theme\ThemeManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The website's designs: one switch in the admin, going back is the same
 * switch, a preview touches nobody else, and a page the new design does not
 * have still opens. Runs on an in-memory SQLite database.
 */
class WebsiteThemeTest extends TestCase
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
            $table->string('email')->nullable();
            $table->timestamps();
        });
        DB::table('settings')->insert(['email' => 'site@example.test']);
        cache()->flush();
    }

    private function migrate(): void
    {
        (require database_path('migrations/2026_12_29_100000_add_website_theme_to_settings_table.php'))->up();
    }

    private function themes(): ThemeManager
    {
        return app(ThemeManager::class);
    }

    /** The Blade file a page opens for the current visitor. */
    private function fileOf(string $view, string $path = '/'): string
    {
        // every visit starts from the classic folder
        config(['view.paths' => [resource_path('views')]]);
        $finder = view()->getFinder();
        $finder->setPaths(config('view.paths'));
        $finder->flush();

        $request = Request::create($path);
        $request->setLaravelSession(app('session.store'));
        app()->instance('request', $request);
        app(ApplyTheme::class)->handle($request, fn () => response('ok'));

        return str_replace('\\', '/', $finder->find($view));
    }

    public function test_the_site_stays_classic_until_the_admin_switches_even_before_the_migration(): void
    {
        $this->assertSame('classic', $this->themes()->active());
        $this->assertStringContainsString('resources/views/frontend/pages/jobs', $this->fileOf('frontend.pages.jobs'));

        $this->migrate();
        $this->assertSame('classic', $this->themes()->active());
        $this->assertStringContainsString('resources/views/frontend/pages/jobs', $this->fileOf('frontend.pages.jobs'));
    }

    public function test_one_switch_changes_the_design_and_the_same_switch_goes_back(): void
    {
        $this->migrate();

        $this->themes()->activate('modern');
        $this->assertSame('modern', Setting::first()->website_theme);
        $this->assertStringContainsString('themes/modern/frontend/pages/jobs', $this->fileOf('frontend.pages.jobs'));

        $this->themes()->activate('classic');
        $this->assertStringContainsString('resources/views/frontend/pages/jobs', $this->fileOf('frontend.pages.jobs'));
    }

    public function test_a_page_the_new_design_does_not_have_opens_the_classic_file(): void
    {
        $this->migrate();
        $this->themes()->activate('modern');

        $this->assertFileDoesNotExist(resource_path('themes/modern/frontend/pages/company/editjob.blade.php'));
        $this->assertStringContainsString('resources/views/frontend/pages/company/editjob', $this->fileOf('frontend.pages.company.editjob'));
        // …inside the layout of the new design
        $this->assertStringContainsString('themes/modern/frontend/layouts/app', $this->fileOf('frontend.layouts.app'));
    }

    public function test_error_pages_are_in_the_new_design_too(): void
    {
        $this->migrate();
        $this->themes()->activate('modern');
        $this->fileOf('frontend.pages.jobs');

        // Laravel looks for errors/404 in these folders, in this order
        $this->assertSame(resource_path('themes/modern'), config('view.paths')[0]);
    }

    public function test_the_admin_panel_never_changes(): void
    {
        $this->migrate();
        $this->themes()->activate('modern');

        $this->assertStringContainsString('resources/views/frontend/pages/jobs', $this->fileOf('frontend.pages.jobs', '/admin/settings/theme'));
    }

    public function test_an_unknown_theme_in_the_database_shows_the_classic_design(): void
    {
        $this->migrate();
        DB::table('settings')->update(['website_theme' => 'gone']);
        cache()->flush();

        $this->assertSame('classic', $this->themes()->active());
    }

    public function test_a_preview_shows_the_new_design_only_in_that_browser(): void
    {
        $this->migrate();
        $this->fileOf('frontend.pages.jobs'); // a request with a session

        $this->themes()->startPreview('modern');
        $this->assertSame('modern', $this->themes()->current());
        $this->assertSame('classic', $this->themes()->active());
        $this->assertStringContainsString('themes/modern/frontend/pages/jobs', $this->fileOf('frontend.pages.jobs'));

        $this->themes()->stopPreview();
        $this->assertStringContainsString('resources/views/frontend/pages/jobs', $this->fileOf('frontend.pages.jobs'));
    }

    public function test_the_preview_link_is_signed(): void
    {
        $url = $this->themes()->previewUrl('modern');

        $this->assertTrue(URL::hasValidRelativeSignature(Request::create($url)));
        $this->assertFalse(URL::hasValidRelativeSignature(Request::create(str_replace('modern', 'classic', $url))));
        $this->travel(8)->days();
        $this->assertFalse(URL::hasValidRelativeSignature(Request::create($url)));
    }

    public function test_files_come_from_the_address_the_visitor_opened(): void
    {
        // the live APP_URL is www., but most visitors open the site without it;
        // browsers refuse icon fonts and the app script from the other host
        $this->assertNull(config('app.asset_url'));

        foreach (['https://iwork4sindh.com', 'https://www.iwork4sindh.com'] as $site) {
            url()->setRequest(Request::create($site.'/jobs'));
            $this->assertStringStartsWith($site.'/', asset('frontend/assets/js/app.js'));
            $this->assertStringStartsWith($site.'/themes/modern/css/', iw_asset('css/bootstrap-icons.css'));
        }
    }

    public function test_every_file_of_the_new_design_compiles(): void
    {
        $files = collect(File::allFiles(resource_path('themes/modern')))->filter(fn ($file) => str_ends_with($file->getFilename(), '.blade.php'));
        $this->assertGreaterThan(30, $files->count());

        // components of the theme are only found while the theme is on
        view()->getFinder()->prependLocation(resource_path('themes/modern'));

        foreach ($files as $file) {
            $php = Blade::compileString($file->getContents());
            try {
                token_get_all($php, TOKEN_PARSE);
            } catch (\ParseError $e) {
                $this->fail($file->getRelativePathname().': '.$e->getMessage());
            }
        }
    }
}
