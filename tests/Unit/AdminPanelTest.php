<?php

namespace Tests\Unit;

use App\Export\CandidateExport;
use App\Http\Controllers\Admin\AdminSearchController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\CounselingReviewController;
use App\Http\Controllers\Admin\PublicFiguresController;
use App\Models\Admin;
use App\Models\Candidate;
use App\Services\Admin\AdminCounts;
use App\Services\Admin\DashboardFigures;
use App\Services\Admin\DashboardStats;
use App\Services\Contact\ContactInbox;
use App\Support\AdminMenu;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Contact\Entities\Contact;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * The admin panel: who sees which page, the search, the inbox, the figures of
 * the dashboard and the candidate files. Runs on an in-memory SQLite database
 * and never touches the application's real one.
 */
class AdminPanelTest extends TestCase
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
            'database.connections.sqlite.foreign_key_constraints' => false,
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        $tables = [
            'settings' => ['sidebar_color', 'sidebar_txt_color', 'nav_color', 'nav_txt_color', 'figure_candidates', 'figure_companies', 'figure_jobs', 'updated_at', 'created_at'],
            'contacts' => ['name', 'email', 'subject', 'message', 'created_at', 'updated_at'],
            'admins' => ['name', 'email', 'password', 'created_at', 'updated_at'],
            'roles' => ['name', 'guard_name', 'created_at', 'updated_at'],
            'permissions' => ['name', 'guard_name', 'group_name', 'created_at', 'updated_at'],
            'role_has_permissions' => ['permission_id', 'role_id'],
            'model_has_roles' => ['role_id', 'model_type', 'model_id'],
            'model_has_permissions' => ['permission_id', 'model_type', 'model_id'],
            'users' => ['name', 'email', 'role', 'status', 'nic', 'phone', 'registered_via', 'email_verified_at', 'created_at', 'updated_at'],
            'candidates' => ['user_id', 'district', 'gender', 'marital_status', 'profession_id', 'education_id', 'experience_id', 'whatsapp_number', 'birth_date', 'place', 'exact_location', 'profile_completed_at', 'created_at', 'updated_at'],
            'candidate_resumes' => ['candidate_id', 'name', 'file', 'created_at', 'updated_at'],
            'companies' => ['user_id', 'document_verified_at', 'created_at', 'updated_at'],
            'bookmark_company' => ['company_id', 'candidate_id'],
            'jobs' => ['title', 'company_id', 'company_name', 'status', 'district', 'deadline', 'parent_job_id', 'waiting_for_edit_approval', 'created_at', 'updated_at'],
            'skilled_labours' => ['name', 'cnic', 'phone', 'status', 'hidden_by_owner', 'work_location', 'created_at', 'updated_at'],
            'courses' => ['is_active'],
            'applied_jobs' => ['job_id', 'candidate_id', 'created_at', 'updated_at'],
            'counseling_bookings' => ['status', 'absent_party', 'absent_disputed_at', 'created_at', 'updated_at'],
            'counseling_reviews' => ['counseling_session_id', 'counseling_booking_id', 'candidate_id', 'rating', 'comment', 'created_at', 'updated_at'],
            'earnings' => ['payment_status'],
            'media' => ['model_type', 'model_id'],
            'professions' => ['created_at'],
            'education' => ['created_at'],
            'experiences' => ['created_at'],
        ];
        foreach ($tables as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) {
                    $table->string($column)->nullable();
                }
            });
        }
        DB::table('settings')->insert(['sidebar_color' => '#092433', 'nav_color' => '#0A243E']);
        cache()->flush();
        $this->migration()->up();
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_31_120000_admin_panel_new_design.php');
    }

    /** Signs in an admin whose role has these permissions. */
    private function admin(string $role, array $permissions = []): Admin
    {
        $roleId = DB::table('roles')->insertGetId(['name' => $role, 'guard_name' => 'admin']);
        foreach ($permissions as $name) {
            DB::table('role_has_permissions')->insert(['role_id' => $roleId, 'permission_id' => DB::table('permissions')->insertGetId(['name' => $name, 'guard_name' => 'admin'])]);
        }
        $id = DB::table('admins')->insertGetId(['name' => 'Sana', 'email' => "$role@example.test"]);
        DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => Admin::class, 'model_id' => $id]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = Admin::findOrFail($id);
        auth('admin')->setUser($admin);
        auth()->shouldUse('admin');

        return $admin;
    }

    private function person(string $role, string $name, array $more = [], array $record = []): int
    {
        $user = DB::table('users')->insertGetId($more + ['name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).'@example.test', 'role' => $role, 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table($role === 'company' ? 'companies' : 'candidates')->insertGetId($record + ['user_id' => $user, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function find(string $text): array
    {
        $groups = app(AdminSearchController::class)(Request::create('/admin/search', 'GET', ['q' => $text]))->getData(true)['groups'];

        return array_column($groups, 'items', 'title');
    }

    private function menuTitles(): array
    {
        return array_column(AdminMenu::pages(), 'title');
    }

    private function forbidden(callable $call): void
    {
        try {
            $call();
            $this->fail('This should not be allowed.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_the_super_admin_may_do_everything_even_without_a_permission_row(): void
    {
        $this->admin('superadmin');

        $this->assertTrue(userCan('candidate.view'));
        $this->assertTrue(userCan('something.added.next.year'));
        $titles = $this->menuTitles();
        foreach (['All candidates', 'Companies', 'All jobs', 'Contact messages', 'Counseling reviews', 'Roles and permissions', 'Website Figures', 'Log Viewer'] as $page) {
            $this->assertContains($page, $titles);
        }
    }

    public function test_other_admins_see_only_what_their_role_allows(): void
    {
        $this->admin('editor', ['post.view']);

        $this->assertTrue(userCan('post.view'));
        $this->assertFalse(userCan('candidate.view'));
        $titles = $this->menuTitles();
        $this->assertContains('Posts', $titles);
        foreach (['All candidates', 'Companies', 'Contact messages', 'Roles and permissions', 'Admin users'] as $page) {
            $this->assertNotContains($page, $titles);
        }
        $this->assertFalse(Gate::forUser(auth('admin')->user())->allows('candidate.delete'));
    }

    public function test_every_page_of_the_menu_exists(): void
    {
        $this->admin('superadmin');

        $urls = array_column(AdminMenu::pages(), 'url');
        $this->assertGreaterThan(70, count($urls));
        foreach ($urls as $url) {
            $route = Route::getRoutes()->match(Request::create($url));
            if ($route->getActionName() !== 'Closure' && str_contains($route->getActionName(), '@')) {
                [$class, $method] = explode('@', $route->getActionName());
                $this->assertTrue(method_exists($class, $method), "$url has no page");
            }
        }
    }

    public function test_the_search_finds_people_by_name_cnic_and_mobile(): void
    {
        $this->admin('superadmin');
        $id = $this->person('candidate', 'Ayesha Memon', ['nic' => '42101-1234567-8', 'phone' => '+923001234567']);
        $this->person('company', 'Memon Traders');
        DB::table('jobs')->insert(['title' => 'Memon hall manager', 'company_name' => 'Hall', 'status' => 'active', 'waiting_for_edit_approval' => 0, 'created_at' => now()]);

        $found = $this->find('memon');
        $this->assertSame('Ayesha Memon', $found['Candidates'][0]['title']);
        $this->assertSame(route('candidate.show', $id), $found['Candidates'][0]['url']);
        $this->assertSame('Memon Traders', $found['Companies'][0]['title']);
        $this->assertCount(1, $this->find('4210112345')['Candidates']);
        $this->assertCount(1, $this->find('0300-1234567')['Candidates']);
        $this->assertArrayHasKey('Pages', $this->find('figures'));
        $this->assertSame([], $this->find('m'));
    }

    public function test_the_search_hides_people_from_admins_who_may_not_see_them(): void
    {
        $this->person('candidate', 'Ayesha Memon');
        $this->admin('editor', ['post.view']);

        $this->assertSame([], $this->find('ayesha'));
        $this->forbidden(fn () => app(CandidateController::class)->viewRegions());
        $this->forbidden(fn () => app(CandidateController::class)->candidateExport(Request::create('/'), 'csv'));
        $this->forbidden(fn () => app(ContactMessageController::class)->index(Request::create('/')));
        $this->forbidden(fn () => app(CounselingReviewController::class)->index(Request::create('/')));
    }

    public function test_a_contact_message_is_kept_until_an_admin_deletes_it(): void
    {
        Notification::fake();
        $this->admin('superadmin');

        app(ContactInbox::class)->receive(['name' => 'Bilal', 'email' => 'bilal@example.test', 'subject' => 'Help', 'message' => 'I cannot sign in'], ContactInbox::APP);

        $message = Contact::firstOrFail();
        $this->assertSame([ContactInbox::APP, null], [$message->source, $message->read_at]);
        AdminCounts::forget();
        $this->assertSame(1, AdminCounts::all()['messages']);

        $inbox = app(ContactMessageController::class);
        $inbox->show($message);
        $this->assertNotNull($message->fresh()->read_at);
        $this->assertSame(0, AdminCounts::all()['messages']);
        $inbox->unread($message);
        $this->assertNull($message->fresh()->read_at);
        $inbox->destroy($message);
        $this->assertSame(0, Contact::count());
    }

    public function test_the_dashboard_counts_real_records(): void
    {
        $this->person('candidate', 'One', ['email_verified_at' => now()], ['district' => 'Karachi']);
        $this->person('candidate', 'Two', ['created_at' => now()->subYears(3)], ['district' => 'Karachi']);
        $this->person('candidate', 'Three', [], ['district' => '']);
        $this->person('company', 'Traders');
        DB::table('jobs')->insert([['title' => 'a', 'status' => 'active', 'waiting_for_edit_approval' => 0, 'created_at' => now()], ['title' => 'b', 'status' => 'pending', 'waiting_for_edit_approval' => 0, 'created_at' => now()], ['title' => 'c', 'status' => 'expired', 'waiting_for_edit_approval' => 0, 'created_at' => now()->subMonths(2)]]);

        DashboardStats::forget();
        $stats = DashboardStats::all();

        $this->assertSame([3, 1, 1], [$stats['candidates'], $stats['companies'], $stats['verified_users']]);
        $this->assertSame(['active' => 1, 'pending' => 1, 'expired' => 1, 'all' => 3], $stats['jobs']);
        $this->assertSame(2, $stats['week']['candidates']);
        $this->assertCount(12, $stats['months']['labels']);
        $this->assertSame(2, end($stats['months']['candidates']));
        $this->assertSame([['name' => 'Karachi', 'total' => 2]], $stats['candidate_districts']['top']);
        $this->assertSame(1, $stats['candidate_districts']['none']);
    }

    public function test_the_hand_entered_dashboard_numbers_can_be_changed(): void
    {
        $this->admin('superadmin');
        $this->assertSame(['119,520', '5.3 M', '8,150'], [DashboardFigures::all()['verified_users'], DashboardFigures::all()['visitors'], DashboardFigures::all()['expired_jobs']]);

        $save = function (array $input) {
            $request = Request::create('/admin/settings/figures/dashboard', 'PUT', $input);
            $request->setLaravelSession(app('session')->driver());
            app(PublicFiguresController::class)->updateDashboard($request);
        };
        $save(['visitors' => '6.1 M', 'expired_jobs' => '9,000', 'verified_users' => '']);
        $this->assertSame(['119,520', '6.1 M', '9,000'], [DashboardFigures::all()['verified_users'], DashboardFigures::all()['visitors'], DashboardFigures::all()['expired_jobs']]);

        try {
            $save(['visitors' => str_repeat('9', 40)]);
            $this->fail('Too long a number was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('visitors', $e->errors());
        }

        $this->admin('editor', ['post.view']);
        $this->forbidden(fn () => $save(['visitors' => '1']));
    }

    public function test_the_candidate_file_can_be_one_district_and_runs_no_formulas(): void
    {
        $this->person('candidate', '=1+1', ['phone' => '+923001234567'], ['district' => 'Karachi', 'marital_status' => 'single']);
        $this->person('candidate', 'Hyderabad Person', [], ['district' => 'Hyderabad']);
        $this->person('candidate', 'Nowhere Person', [], ['district' => null]);

        $file = function ($query) {
            ob_start();
            (new CandidateExport($query))->csv('x.csv')->sendContent();

            return array_map('str_getcsv', array_filter(explode("\n", trim(ob_get_clean()))));
        };
        $all = $file(null);
        $this->assertCount(4, $all);
        $karachi = $file(Candidate::where('district', 'Karachi'));
        $this->assertCount(2, $karachi);
        $this->assertSame("'=1+1", $karachi[1][0]);
        $this->assertSame('Single', $karachi[1][array_search('Marital status', $karachi[0], true)]);
        $this->assertCount(count($karachi[0]), $karachi[1]);
    }

    public function test_candidates_without_a_district_can_be_opened(): void
    {
        $this->admin('superadmin');
        $this->person('candidate', 'Nowhere Person', [], ['district' => null]);
        $this->person('candidate', 'Blank Person', [], ['district' => ' ']);
        $this->person('candidate', 'Karachi Person', [], ['district' => 'Karachi']);

        $page = app(CandidateController::class);
        $counts = $page->viewRegions()->getData()['regionCounts']->pluck('total', 'district')->all();
        $this->assertEquals(['District not defined' => 2, 'Karachi' => 1], $counts);
        foreach (['District not defined' => 2, 'Region not defined' => 2, 'Karachi' => 1] as $district => $total) {
            $this->assertSame($total, $page->viewRegionDetail(Request::create('/'), $district)->getData()['candidates']->total());
        }
    }

    public function test_logs_and_server_tools_are_closed_to_visitors(): void
    {
        $this->assertContains('auth:admin', config('log-viewer.route.attributes.middleware'));
        foreach (['log-viewer', 'migrate/data', 'optimize-clear', 'admin/search', 'admin/contact-messages', 'admin/counseling-reviews'] as $path) {
            $route = Route::getRoutes()->match(Request::create('/'.$path));
            $this->assertContains('auth:admin', $route->gatherMiddleware(), $path);
        }
    }

    public function test_the_migration_can_be_undone(): void
    {
        $this->assertSame('#0B1B33', DB::table('settings')->value('sidebar_color'));
        $this->migration()->down();

        $this->assertSame('#092433', DB::table('settings')->value('sidebar_color'));
        $this->assertFalse(Schema::hasColumn('contacts', 'read_at'));
        $this->assertFalse(Schema::hasColumn('settings', 'dashboard_figures'));
        $this->migration()->up(); // tearDown and later tests start from a clean database anyway
        $this->assertTrue(Schema::hasColumn('settings', 'dashboard_figures'));
    }
}
