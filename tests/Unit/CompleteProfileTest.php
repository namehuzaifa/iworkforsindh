<?php

namespace Tests\Unit;

use App\Models\Candidate;
use App\Models\User;
use App\Services\Candidate\ProfileCompletionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * "Complete your profile": only the details an account does not have are
 * asked (the CNIC and mobile given at sign-up are not asked again), and an
 * older account that already has every detail goes straight in. Runs on an
 * in-memory SQLite database and never touches the application's real one.
 */
class CompleteProfileTest extends TestCase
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
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('role')->nullable();
            $table->string('nic')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('photo')->nullable();
            $table->string('gender')->nullable();
            $table->timestamp('birth_date')->nullable();
            $table->unsignedBigInteger('education_id')->nullable();
            $table->unsignedBigInteger('experience_id')->nullable();
            $table->unsignedBigInteger('profession_id')->nullable();
            $table->timestamp('profile_completed_at')->nullable();
            $table->integer('profile_complete')->default(100);
            foreach (['country', 'region', 'district', 'place', 'exact_location', 'address'] as $column) {
                $table->string($column)->nullable();
            }
            $table->double('lat')->nullable();
            $table->double('long')->nullable();
            $table->timestamps();
        });
        Schema::create('contact_infos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('phone')->nullable();
            $table->timestamps();
        });
        // the candidate relation counts bookmarked companies
        Schema::create('companies', fn (Blueprint $table) => $table->id());
        Schema::create('bookmark_company', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('candidate_id');
        });
        // id 1 is the placeholder a new account gets; 2 is a real choice
        foreach (['education', 'experiences', 'professions'] as $name) {
            Schema::create($name, fn (Blueprint $table) => $table->id());
            DB::table($name)->insert([['id' => 1], ['id' => 2]]);
        }

        // someone else already has this CNIC and number
        DB::table('users')->insert(['id' => 9, 'role' => 'candidate', 'nic' => '4210199999993', 'phone' => '03009999999']);
    }

    private function account(?string $nic, ?string $phone, array $candidate = []): User
    {
        DB::table('users')->insert(['id' => 1, 'name' => 'Sana', 'role' => 'candidate', 'nic' => $nic, 'phone' => $phone]);
        DB::table('candidates')->insert($candidate + [
            'id' => 1, 'user_id' => 1, 'photo' => 'uploads/images/candidates/sana.jpg',
            'education_id' => 1, 'experience_id' => 1, 'profession_id' => 1,
        ]);
        DB::table('contact_infos')->insert(['user_id' => 1, 'phone' => '']);

        return User::findOrFail(1);
    }

    /** An older account that already gave every detail in Settings. */
    private function fullDetails(): array
    {
        return [
            'gender' => 'female', 'birth_date' => '1994-04-12 00:00:00',
            'district' => 'Hyderabad', 'place' => 'Hyderabad',
            'education_id' => 2, 'experience_id' => 2, 'profession_id' => 2,
        ];
    }

    /** Validate and save the form as both controllers do; the errors, or [] when saved. */
    private function submit(User $user, array $fields): array
    {
        $request = Request::create('/candidate/complete-profile', 'POST', $fields + [
            'gender' => 'female', 'birth_date' => '25-12-1995',
            'education' => 1, 'experience' => 1, 'profession' => 1, 'district' => 'karachi',
        ]);
        $candidate = Candidate::findOrFail(1);

        ProfileCompletionService::normalize($request);
        [$rules, $messages] = ProfileCompletionService::rules($user, $candidate);
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return $validator->errors()->toArray();
        }

        ProfileCompletionService::save($request, $user, $candidate);

        return [];
    }

    public function test_cnic_and_mobile_from_sign_up_are_not_asked_again(): void
    {
        $user = $this->account('4210112345673', '03121234567');

        $asks = ProfileCompletionService::asks($user, Candidate::findOrFail(1));
        $this->assertFalse($asks['nic']);
        $this->assertFalse($asks['phone']);
        // a new account: the rest is still asked (the photo is there in this fixture)
        $this->assertSame(['gender', 'birth_date', 'district', 'education', 'experience', 'profession'], array_keys(array_filter($asks)));
        [$rules] = ProfileCompletionService::rules($user, Candidate::findOrFail(1));
        $this->assertArrayNotHasKey('nic', $rules);
        $this->assertArrayNotHasKey('phone', $rules);

        // shown on the form as given at sign-up
        $values = ProfileCompletionService::values($user, Candidate::findOrFail(1));
        $this->assertSame('42101-1234567-3', $values['nic']);
        $this->assertSame('0312-1234567', $values['phone']);

        // the form sends nothing for them
        $this->assertSame([], $this->submit($user, []));
        $user->refresh();
        $this->assertSame('4210112345673', $user->nic);
        $this->assertSame('03121234567', $user->phone);
        $this->assertNotNull(Candidate::findOrFail(1)->profile_completed_at);
        $this->assertSame('03121234567', DB::table('contact_infos')->where('user_id', 1)->value('phone'));
    }

    public function test_an_older_app_that_still_sends_them_gets_no_already_registered_error(): void
    {
        $user = $this->account('4210112345673', '03121234567');

        // the same numbers again, typed differently
        $this->assertSame([], $this->submit($user, ['nic' => '42101-1234567-3', 'phone' => '+92 312 1234567']));

        // even another account's numbers are ignored here and change nothing
        DB::table('candidates')->where('id', 1)->update(['profile_completed_at' => null]);
        $this->assertSame([], $this->submit($user, ['nic' => '42101-9999999-3', 'phone' => '0300-9999999']));
        $user->refresh();
        $this->assertSame('4210112345673', $user->nic);
        $this->assertSame('03121234567', $user->phone);
    }

    public function test_an_older_account_without_them_is_still_asked(): void
    {
        $user = $this->account(null, '12345');

        $asks = ProfileCompletionService::asks($user, Candidate::findOrFail(1));
        $this->assertTrue($asks['nic']);
        $this->assertTrue($asks['phone']);
        $this->assertSame('', ProfileCompletionService::values($user, Candidate::findOrFail(1))['nic']);

        $errors = $this->submit($user, []);
        $this->assertSame(['Enter your CNIC number.'], $errors['nic']);
        $this->assertSame(['Enter your mobile number.'], $errors['phone']);

        $errors = $this->submit($user, ['nic' => '42101-9999999-3', 'phone' => '0300-9999999']);
        $this->assertSame(['This CNIC is already registered with another account.'], $errors['nic']);
        $this->assertSame(['This mobile number is already registered with another account.'], $errors['phone']);
        $this->assertNull(Candidate::findOrFail(1)->profile_completed_at);

        $this->assertSame([], $this->submit($user, ['nic' => '42101-7654321-5', 'phone' => '0333-7654321']));
        $user->refresh();
        $this->assertSame('4210176543215', $user->nic);
        $this->assertSame('03337654321', $user->phone);
        $this->assertSame('03337654321', DB::table('contact_infos')->where('user_id', 1)->value('phone'));
    }

    public function test_only_the_missing_one_is_asked(): void
    {
        $user = $this->account('4210112345673', null);

        $asks = ProfileCompletionService::asks($user, Candidate::findOrFail(1));
        $this->assertFalse($asks['nic']);
        $this->assertTrue($asks['phone']);
        $this->assertSame(['phone' => ['Enter your mobile number.']], $this->submit($user, []));
        $this->assertSame([], $this->submit($user, ['nic' => '42101-9999999-3', 'phone' => '0333-7654321']));
        $user->refresh();
        $this->assertSame('4210112345673', $user->nic);
        $this->assertSame('03337654321', $user->phone);
    }
    public function test_an_older_account_with_every_detail_goes_straight_in(): void
    {
        $user = $this->account('4210112345673', '0312-1234567', $this->fullDetails());

        $this->assertSame([], array_keys(array_filter(ProfileCompletionService::asks($user, Candidate::findOrFail(1)))));
        $this->assertNull(Candidate::findOrFail(1)->profile_completed_at);

        // the first check (login, or the first page) marks it complete
        $this->assertTrue(ProfileCompletionService::isComplete($user));
        $candidate = Candidate::findOrFail(1);
        $this->assertNotNull($candidate->profile_completed_at);
        $this->assertSame(0, (int) $candidate->profile_complete);
        $this->assertSame('female', $candidate->gender);
        $this->assertSame('0312-1234567', DB::table('contact_infos')->where('user_id', 1)->value('phone'));
        $this->assertTrue(\App\Services\Auth\RegistrationService::profileCompleted($user->fresh()));
    }

    public function test_an_older_account_missing_some_details_is_asked_only_for_those(): void
    {
        // no gender, a date of birth the form would refuse, a 15-digit CNIC, placeholder profession
        $user = $this->account('421011234567312', '03121234567', ['gender' => null, 'birth_date' => '2025-03-06 00:00:00', 'profession_id' => 1] + $this->fullDetails());

        $this->assertFalse(ProfileCompletionService::isComplete($user));
        $this->assertNull(Candidate::findOrFail(1)->profile_completed_at);
        $asks = ProfileCompletionService::asks($user, Candidate::findOrFail(1));
        $this->assertSame(['nic', 'gender', 'birth_date', 'profession'], array_keys(array_filter($asks)));

        [$rules] = ProfileCompletionService::rules($user, Candidate::findOrFail(1));
        $this->assertEqualsCanonicalizing(['nic', 'gender', 'birth_date', 'profession', 'photo'], array_keys($rules));

        // an app that sends every field: only the missing ones are saved
        $request = Request::create('/x', 'POST', [
            'nic' => '42101-7654321-5', 'phone' => '0300-9999999', 'gender' => 'female', 'birth_date' => '01-02-1990',
            'district' => 'karachi', 'education' => 1, 'experience' => 1, 'profession' => 2,
        ]);
        ProfileCompletionService::normalize($request);
        [$rules, $messages] = ProfileCompletionService::rules($user, Candidate::findOrFail(1));
        $this->assertFalse(Validator::make($request->all(), $rules, $messages)->fails());
        ProfileCompletionService::save($request, $user, Candidate::findOrFail(1));

        $candidate = Candidate::findOrFail(1);
        $user->refresh();
        $this->assertSame('4210176543215', $user->nic);
        $this->assertSame('03121234567', $user->phone);          // had one: kept
        $this->assertSame('female', $candidate->gender);
        $this->assertSame('1990-02-01', substr((string) $candidate->birth_date, 0, 10));
        $this->assertSame('Hyderabad', $candidate->district);     // had one: kept
        $this->assertSame(2, (int) $candidate->education_id);     // had one: kept
        $this->assertSame(2, (int) $candidate->profession_id);
        $this->assertNotNull($candidate->profile_completed_at);
    }

    public function test_a_new_sign_up_is_not_let_in_before_the_form(): void
    {
        $user = $this->account('4210112345673', '03121234567', ['photo' => null]);

        $this->assertFalse(ProfileCompletionService::isComplete($user));
        $this->assertFalse(\App\Services\Auth\RegistrationService::profileCompleted($user));
        $this->assertNull(Candidate::findOrFail(1)->profile_completed_at);
    }
}
