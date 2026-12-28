<?php

namespace Tests\Unit;

use App\Models\SkilledLabour;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * "List as Skilled Labour" in the app: one listing per candidate, back to
 * the admin after a change, and riders' listings are never reachable here.
 * Runs on an in-memory SQLite database and a temporary public folder, never
 * on the application's real database or uploads.
 */
class CandidateSkilledLabourApiTest extends TestCase
{
    private const URL = '/api/candidate/skilled-labour';

    private string $public = '';

    private string $workingDir = '';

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
            'mobileapp.strict_signup' => false,
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        // uploads are saved relative to the working directory (public/ on the server)
        $this->workingDir = getcwd();
        $this->public = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sl-api-test-'.uniqid();
        mkdir($this->public);
        $this->app->usePublicPath($this->public);
        chdir($this->public);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'email', 'role', 'nic', 'phone'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            foreach (['photo', 'gender', 'marital_status', 'birth_date'] as $column) {
                $table->string($column)->nullable();
            }
            $table->unsignedBigInteger('profession_id')->nullable();
            $table->timestamps();
        });
        // the candidate relation counts bookmarked companies
        Schema::create('companies', fn (Blueprint $table) => $table->id());
        Schema::create('bookmark_company', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('candidate_id');
        });
        Schema::create('admins', fn (Blueprint $table) => $table->id());
        Schema::create('professions', fn (Blueprint $table) => $table->id());
        Schema::create('profession_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('profession_id');
            $table->string('locale');
            $table->string('name');
        });
        Schema::create('skilled_labours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            foreach (['name', 'vage_per_day', 'work_location', 'description', 'gender', 'marital_status', 'birth_date', 'phone', 'image', 'cnic_front_image', 'cnic_back_image', 'role'] as $column) {
                $table->string($column)->nullable();
            }
            $table->string('cnic')->unique();
            $table->unsignedBigInteger('profession_id');
            $table->unsignedBigInteger('skill_id')->nullable();
            $table->boolean('status')->default(false);
            $table->boolean('hidden_by_owner')->default(false);
            $table->timestamps();
        });

        foreach ([1 => 'Accountant', 2 => 'Electrician', 3 => 'Tailor'] as $id => $name) {
            DB::table('professions')->insert(['id' => $id]);
            DB::table('profession_translations')->insert(['profession_id' => $id, 'locale' => 'en', 'name' => $name]);
        }

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Sana', 'role' => 'candidate', 'nic' => '4210112345671', 'phone' => '03121234567'],
            ['id' => 2, 'name' => 'Rider', 'role' => 'rider', 'nic' => '4210112345672', 'phone' => '03121234568'],
        ]);
        DB::table('candidates')->insert(['id' => 1, 'user_id' => 1, 'gender' => 'female', 'profession_id' => 3]);

        // someone the rider registered
        File::ensureDirectoryExists($this->public.'/uploads/labour/images');
        file_put_contents($this->public.'/uploads/labour/images/rider.jpg', 'x');
        DB::table('skilled_labours')->insert([
            'id' => 1, 'user_id' => 2, 'name' => 'Ali', 'cnic' => '42101-7654321-1', 'profession_id' => 2,
            'image' => 'uploads/labour/images/rider.jpg', 'status' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        // only the temporary folder this test made
        if ($this->public !== '') {
            chdir($this->workingDir);
            File::deleteDirectory($this->public);
        }

        parent::tearDown();
    }

    private function signIn(int $id): void
    {
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'sanctum');
    }

    private function picture(string $name): UploadedFile
    {
        // a real 1x1 PNG, so the test needs no GD
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function details(array $changes = []): array
    {
        return $changes + [
            'name' => 'Sana', 'cnic' => '4210112345671', 'phone' => '+92 312 1234567', 'gender' => 'female',
            'birth_date' => '25/12/1995', 'profession_id' => 3, 'vage_per_day' => '1500',
            'work_location' => 'Karachi', 'description' => 'Sewing',
        ];
    }

    private function pictures(): array
    {
        return ['image' => $this->picture('me.png'), 'cnic_front_image' => $this->picture('front.png'), 'cnic_back_image' => $this->picture('back.png')];
    }

    private function list(array $changes = [])
    {
        return $this->post(self::URL, $this->details($changes) + $this->pictures(), ['Accept' => 'application/json']);
    }

    public function test_a_rider_cannot_open_change_or_delete_anything_here(): void
    {
        $this->signIn(2);
        $before = DB::table('skilled_labours')->get()->toArray();

        $this->getJson(self::URL)->assertStatus(403)->assertJsonPath('code', 'not_candidate');
        $this->list()->assertStatus(403);
        $this->postJson(self::URL.'/update', $this->details())->assertStatus(403);
        $this->postJson(self::URL.'/visibility', ['hidden' => 1])->assertStatus(403);
        $this->deleteJson(self::URL)->assertStatus(403);

        $this->assertEquals($before, DB::table('skilled_labours')->get()->toArray());
        $this->assertFileExists($this->public.'/uploads/labour/images/rider.jpg');
    }

    public function test_the_form_starts_with_the_profile(): void
    {
        $this->signIn(1);

        $this->getJson(self::URL)->assertOk()
            ->assertJsonPath('data.listing', null)
            ->assertJsonPath('data.values.cnic', '42101-1234567-1')
            ->assertJsonPath('data.values.profession_id', 3)
            ->assertJsonPath('data.required_files.image', true)
            ->assertJsonPath('data.options.professions', [['id' => 2, 'name' => 'Electrician'], ['id' => 3, 'name' => 'Tailor']]);
    }

    public function test_a_candidate_lists_themself_once_and_waits_for_approval(): void
    {
        $this->signIn(1);

        $this->list()->assertStatus(201)
            ->assertJsonPath('data.listing.state', 'pending')
            ->assertJsonPath('data.listing.cnic', '42101-1234567-1')
            ->assertJsonPath('data.listing.phone', '03121234567')
            ->assertJsonPath('data.listing.birth_date', '1995-12-25');

        $this->list()->assertStatus(409)->assertJsonPath('code', 'already_listed');
        $this->assertSame(1, SkilledLabour::where('user_id', 1)->count());
    }

    public function test_a_listed_cnic_is_found_without_its_dashes(): void
    {
        $this->signIn(1);

        $this->list(['cnic' => '4210176543211'])->assertStatus(422)->assertJsonValidationErrors(['cnic']);
    }

    public function test_the_profile_photo_is_used_when_no_photo_is_sent(): void
    {
        File::ensureDirectoryExists($this->public.'/uploads/images/candidates');
        file_put_contents($this->public.'/uploads/images/candidates/sana.jpg', 'my photo');
        DB::table('candidates')->update(['photo' => 'uploads/images/candidates/sana.jpg']);
        $this->signIn(1);

        $this->getJson(self::URL)->assertJsonPath('data.required_files.image', false);
        $this->post(self::URL, $this->details() + array_diff_key($this->pictures(), ['image' => 1]), ['Accept' => 'application/json'])->assertStatus(201);

        $image = SkilledLabour::where('user_id', 1)->value('image');
        $this->assertStringStartsWith('uploads/labour/images/', $image);
        $this->assertSame('my photo', file_get_contents($this->public.'/'.$image));
    }

    public function test_hiding_keeps_the_approval_and_a_change_needs_it_again(): void
    {
        $this->signIn(1);
        $this->list();
        SkilledLabour::where('user_id', 1)->update(['status' => 1]);

        $this->postJson(self::URL.'/visibility', ['hidden' => true])->assertOk()->assertJsonPath('data.listing.state', 'hidden');
        $this->postJson(self::URL.'/visibility', ['hidden' => false])->assertOk()->assertJsonPath('data.listing.state', 'approved');

        $this->postJson(self::URL.'/update', $this->details(['vage_per_day' => 2000]))->assertOk()
            ->assertJsonPath('data.listing.state', 'pending')
            ->assertJsonPath('data.listing.vage_per_day', '2000');
    }

    public function test_the_public_api_never_gives_the_cnic(): void
    {
        Schema::create('skills', fn (Blueprint $table) => $table->id());

        $answer = $this->getJson('/api/skill-labors/1')->assertOk()->assertJsonPath('data.name', 'Ali');
        $this->assertStringNotContainsString('cnic', $answer->getContent());
        $this->assertStringNotContainsString('7654321', $this->getJson('/api/skill-labors')->assertOk()->getContent());
    }

    public function test_deleting_removes_only_the_candidates_own_listing_and_pictures(): void
    {
        $this->signIn(1);
        $this->list();
        $files = SkilledLabour::where('user_id', 1)->first()->uploadedFiles();
        $this->assertCount(3, $files);

        $this->deleteJson(self::URL)->assertOk();
        $this->deleteJson(self::URL)->assertStatus(404)->assertJsonPath('code', 'not_listed');

        foreach ($files as $file) {
            $this->assertFileDoesNotExist($this->public.'/'.$file);
        }
        $this->assertSame([1], SkilledLabour::pluck('id')->all());
        $this->assertFileExists($this->public.'/uploads/labour/images/rider.jpg');
    }
}
