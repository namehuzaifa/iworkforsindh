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
            $table->string('marital_status')->nullable();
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
            'gender' => 'female', 'birth_date' => '25-12-1995', 'marital_status' => 'single',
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
        $this->assertSame(['gender', 'birth_date', 'marital_status', 'district', 'education', 'experience', 'profession'], array_keys(array_filter($asks)));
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

        // it has no marital status, which came later: that alone does not hold it back
        $this->assertSame(['marital_status'], array_keys(array_filter(ProfileCompletionService::asks($user, Candidate::findOrFail(1)))));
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
        $this->assertSame(['nic', 'gender', 'birth_date', 'marital_status', 'profession'], array_keys(array_filter($asks)));

        [$rules] = ProfileCompletionService::rules($user, Candidate::findOrFail(1));
        $this->assertEqualsCanonicalizing(['nic', 'gender', 'birth_date', 'marital_status', 'profession', 'photo'], array_keys($rules));

        // an app that sends every field: only the missing ones are saved
        $request = Request::create('/x', 'POST', [
            'nic' => '42101-7654321-5', 'phone' => '0300-9999999', 'gender' => 'female', 'birth_date' => '01-02-1990',
            'district' => 'karachi', 'education' => 1, 'experience' => 1, 'profession' => 2, 'marital_status' => 'widowed',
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
        $this->assertSame('widowed', $candidate->marital_status);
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

    public function test_the_form_requires_the_marital_status(): void
    {
        $user = $this->account('4210112345673', '03121234567');

        $this->assertSame(['marital_status' => ['Choose your marital status.']], $this->submit($user, ['marital_status' => '']));
        $this->assertArrayHasKey('marital_status', $this->submit($user, ['marital_status' => 'Marital Status']));
        $this->assertNull(Candidate::findOrFail(1)->profile_completed_at);

        $this->assertSame([], $this->submit($user, ['marital_status' => 'divorced']));
        $this->assertSame('divorced', Candidate::findOrFail(1)->marital_status);
    }

    public function test_a_candidate_who_finished_the_form_before_is_not_sent_back(): void
    {
        $user = $this->account('4210112345673', '03121234567', ['profile_completed_at' => '2026-12-01 10:00:00', 'gender' => 'male']);

        $this->assertTrue(ProfileCompletionService::isComplete($user));
        $this->assertNull(Candidate::findOrFail(1)->marital_status);
    }

    public function test_a_marital_status_the_account_has_is_kept(): void
    {
        $user = $this->account('4210112345673', '03121234567', ['marital_status' => 'Married']);
        $candidate = Candidate::findOrFail(1);

        $this->assertSame('married', ProfileCompletionService::values($user, $candidate)['marital_status']);
        $this->assertFalse(ProfileCompletionService::asks($user, $candidate)['marital_status']);
        $this->assertSame([], $this->submit($user, ['marital_status' => 'single']));
        $this->assertSame('Married', Candidate::findOrFail(1)->marital_status);

        // the old admin form saved its own label; that is no answer
        DB::table('candidates')->where('id', 1)->update(['marital_status' => 'Marital Status']);
        $this->assertTrue(ProfileCompletionService::asks($user, Candidate::findOrFail(1))['marital_status']);
    }

    /** What the app gets for these fields. */
    private function fromApp(User $user, array $fields): \Illuminate\Http\JsonResponse
    {
        $request = Request::create('/api/candidate/complete-profile', 'POST', $fields + [
            'gender' => 'female', 'birth_date' => '25-12-1995',
            'education' => 2, 'experience' => 2, 'profession' => 2, 'district' => 'karachi',
        ]);
        $request->setUserResolver(fn () => $user);

        return (new \App\Http\Controllers\Api\CandidateProfileCompletionController)->store($request);
    }

    public function test_an_app_that_knows_the_field_must_send_it_and_an_older_one_still_gets_through(): void
    {
        $user = $this->account('4210112345673', '03121234567');

        $refused = $this->fromApp($user, ['marital_status' => '']);
        $this->assertSame(422, $refused->status());
        $this->assertSame(['marital_status'], array_keys((array) $refused->getData(true)['errors']));

        $this->assertNull(Candidate::findOrFail(1)->profile_completed_at);
        try {
            $this->fromApp($user, []);
        } catch (\Illuminate\Database\QueryException $e) {
            // building the answer needs tables this small database does not have
        }
        $this->assertNotNull(Candidate::findOrFail(1)->profile_completed_at);
        $this->assertNull(Candidate::findOrFail(1)->marital_status);
    }

    public function test_nobody_is_preselected_as_married(): void
    {
        foreach ([null, '', 'Marital Status'] as $none) {
            $html = (string) $this->blade('<x-forms.marital-status-options :selected="$value" />', ['value' => $none]);
            $this->assertMatchesRegularExpression('/value=""\s+selected/', $html);
            $this->assertSame(1, substr_count($html, 'selected'));
        }
        $html = (string) $this->blade('<x-forms.marital-status-options selected="single" />');
        $this->assertMatchesRegularExpression('/value="single"\s+selected/', $html);
        $this->assertSame(1, substr_count($html, 'selected'));
    }
}
