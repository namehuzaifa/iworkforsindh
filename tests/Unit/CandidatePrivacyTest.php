<?php

namespace Tests\Unit;

use App\Http\Controllers\Website\WebsiteController;
use App\Http\Resources\Candidate\CandidateShortListResource;
use App\Models\Candidate;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Name, phone and email of candidates only after a login, on the website and
 * in the app; the CNIC never, except in the person's own record. Runs on an in-memory SQLite database.
 */
class CandidatePrivacyTest extends TestCase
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

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'username', 'email', 'role', 'nic', 'image'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
        // read by the controller's constructor
        Schema::create('settings', fn (Blueprint $table) => $table->id());
        DB::table('settings')->insert(['id' => 1]);
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Sana Khan', 'username' => 'sana', 'nic' => '4210112345671', 'email' => 'sana@example.test', 'role' => 'candidate'],
            ['id' => 2, 'name' => 'Ali Raza', 'username' => 'ali', 'nic' => '4210112345672', 'email' => 'ali@example.test', 'role' => 'candidate'],
            ['id' => 3, 'name' => 'Rider', 'username' => 'rider', 'nic' => '4210112345673', 'email' => 'rider@example.test', 'role' => 'rider'],
        ]);
    }

    private function listed(): array
    {
        $candidate = (new Candidate)->forceFill(['id' => 1, 'title' => 'Tailor', 'photo' => 'x.jpg']);
        foreach (['experience', 'profession'] as $relation) {
            $candidate->setRelation($relation, null);
        }
        $candidate->setRelation('user', User::find(1));

        return (new CandidateShortListResource($candidate))->toArray(new Request);
    }

    public function test_a_guest_is_sent_to_the_login_page_for_any_username(): void
    {
        foreach (['sana', 'nobody-has-this'] as $username) {
            foreach ([[], ['ajax' => 1]] as $query) {
                $response = app(WebsiteController::class)->candidateDetails(new Request($query), $username);
                $this->assertSame(route('login'), $response->getTargetUrl());
            }
        }
    }

    public function test_the_app_gets_details_only_with_a_login(): void
    {
        foreach (['sana', 'nobody-has-this'] as $username) {
            $this->getJson("/api/candidates/$username")->assertUnauthorized()->assertDontSee('example.test');
        }
    }

    public function test_other_candidates_and_riders_get_no_details_in_the_app(): void
    {
        foreach ([2, 3] as $id) {
            $this->app['auth']->forgetGuards();
            $this->actingAs(User::findOrFail($id), 'sanctum');
            $this->getJson('/api/candidates/sana')->assertForbidden()->assertDontSee('example.test');
        }
    }

    public function test_the_list_in_the_app_gives_a_guest_initials_and_no_email(): void
    {
        $guest = $this->listed();
        $this->assertSame('S. K.', $guest['name']);
        $this->assertSame('', $guest['email']);

        $this->actingAs(User::findOrFail(3), 'sanctum');
        $member = $this->listed();
        $this->assertSame('Sana Khan', $member['name']);
        $this->assertSame('sana@example.test', $member['email']);
    }

    public function test_a_user_record_never_carries_the_cnic_to_others(): void
    {
        $user = User::findOrFail(1);
        $this->assertArrayNotHasKey('nic', $user->toArray());
        $this->assertStringNotContainsString('4210112345671', User::all()->toJson());
        // the admin's pages and the forms read it directly
        $this->assertSame('4210112345671', $user->nic);
    }

    public function test_people_still_get_their_own_cnic_in_the_app(): void
    {
        $this->actingAs(User::findOrFail(1), 'sanctum');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('nic', '4210112345671');
        $this->getJson('/api/profile')->assertOk()->assertSee('4210112345671');
    }

    public function test_initials(): void
    {
        $this->assertSame('A. R. K.', initials_only('  ali Raza  khan '));
        $this->assertSame('ع. ر.', initials_only('علی رضا'));
        $this->assertSame('', initials_only(null));
    }
}
