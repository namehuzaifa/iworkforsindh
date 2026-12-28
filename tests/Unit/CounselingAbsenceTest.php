<?php

namespace Tests\Unit;

use App\Http\Resources\Counseling\CounselingBookingResource;
use App\Models\CounselingBooking;
use App\Models\CounselingReview;
use App\Models\User;
use App\Notifications\Counseling\BookingNotification;
use App\Services\Counseling\SessionAttendance;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * A counselor or a candidate who did not come to a session: who can say so
 * and when, the emails, "I was there", and the candidate's review. Runs on
 * an in-memory SQLite database, never the application's real one.
 */
class CounselingAbsenceTest extends TestCase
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
            'mobileapp.strict_signup' => false,
            'mail.default' => 'array',
            'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => 'x', 'port' => 1, 'username' => 'x', 'password' => 'x', 'encryption' => 'tls'],
            'mail.from' => ['address' => 'site@example.test', 'name' => 'Site'],
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        Notification::fake();

        foreach (['users' => ['name', 'email', 'role', 'phone', 'image'], 'candidates' => ['user_id'], 'counselors' => ['user_id', 'photo', 'specialization'],
            'counseling_sessions' => ['counselor_id', 'title', 'description', 'zoom_link', 'zoom_meeting_id', 'zoom_passcode', 'fee', 'is_active'],
            'counseling_bookings' => ['counseling_session_id', 'candidate_id', 'booking_date', 'start_time', 'end_time', 'status', 'notes', 'reminder_sent_at'],
            'counseling_reviews' => ['counseling_session_id', 'counseling_booking_id', 'candidate_id', 'rating', 'comment'],
            'bookmark_company' => ['company_id', 'candidate_id'], 'companies' => []] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) {
                    str_ends_with($column, '_id') && $column !== 'zoom_meeting_id' ? $table->unsignedBigInteger($column)->nullable() : $table->string($column)->nullable();
                }
                $table->timestamps();
            });
        }
        (require database_path('migrations/2026_12_28_100000_add_absence_to_counseling_bookings_table.php'))->up();

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Sana', 'email' => 'sana@example.test', 'role' => 'candidate'],
            ['id' => 2, 'name' => 'Dr Ali', 'email' => 'ali@example.test', 'role' => 'counselor'],
        ]);
        DB::table('candidates')->insert(['id' => 1, 'user_id' => 1]);
        DB::table('counselors')->insert(['id' => 1, 'user_id' => 2]);
        DB::table('counseling_sessions')->insert(['id' => 1, 'counselor_id' => 1, 'title' => 'Career advice', 'zoom_link' => 'https://zoom.us/j/1', 'fee' => 0]);

        $this->pakistanTime('16:45');
    }

    private function pakistanTime(string $time): void
    {
        Carbon::setTestNow(Carbon::parse("2026-12-28 $time", 'Asia/Karachi'));
    }

    /** Today, 4:00 to 4:30 PM Pakistan time. */
    private function booking(string $status = 'confirmed'): CounselingBooking
    {
        return CounselingBooking::create([
            'counseling_session_id' => 1, 'candidate_id' => 1, 'booking_date' => '2026-12-28',
            'start_time' => '16:00:00', 'end_time' => '16:30:00', 'status' => $status,
        ])->fresh();
    }

    private function assertEmailed(int $userId, string $kind): void
    {
        Notification::assertSentTo(User::findOrFail($userId), BookingNotification::class, function ($notification) use ($kind, $userId) {
            return $notification->kind === $kind
                && str_contains((string) $notification->toMail(User::find($userId))->render(), 'Career advice');
        });
    }

    public function test_the_counselor_did_not_come_and_both_are_emailed_once(): void
    {
        $booking = $this->booking();

        $this->assertTrue(SessionAttendance::reportAbsent($booking, CounselingBooking::COUNSELOR));
        $this->assertFalse(SessionAttendance::reportAbsent($booking, CounselingBooking::COUNSELOR));

        $this->assertSame('counselor_absent', $booking->fresh()->display_status);
        $this->assertEmailed(2, BookingNotification::ABSENT_COUNSELOR);
        $this->assertEmailed(1, BookingNotification::ABSENT_COUNSELOR_REPORTED);
        Notification::assertCount(2);
    }

    public function test_the_candidate_did_not_come_and_both_are_emailed(): void
    {
        $booking = $this->booking();

        $this->assertTrue(SessionAttendance::reportAbsent($booking, CounselingBooking::CANDIDATE));

        $this->assertSame('candidate_absent', $booking->fresh()->display_status);
        $this->assertEmailed(1, BookingNotification::ABSENT_CANDIDATE);
        $this->assertEmailed(2, BookingNotification::ABSENT_CANDIDATE_REPORTED);
        $this->assertFalse($booking->canBeReviewed());
    }

    public function test_nobody_is_absent_until_ten_minutes_after_the_start(): void
    {
        $booking = $this->booking();

        $this->pakistanTime('16:09');
        $this->assertFalse($booking->canReportAbsent(CounselingBooking::COUNSELOR));
        $this->assertFalse($booking->canReportAbsent(CounselingBooking::CANDIDATE));

        $this->pakistanTime('16:11');
        $this->assertTrue($booking->canReportAbsent(CounselingBooking::COUNSELOR));
        $this->assertTrue($booking->canReportAbsent(CounselingBooking::CANDIDATE));
    }

    public function test_when_both_press_at_once_only_the_first_counts(): void
    {
        $first = $this->booking();
        $second = CounselingBooking::find($first->id);

        $this->assertTrue(SessionAttendance::reportAbsent($first, CounselingBooking::COUNSELOR));
        $this->assertFalse(SessionAttendance::reportAbsent($second, CounselingBooking::CANDIDATE));

        $this->assertSame(CounselingBooking::COUNSELOR, $first->fresh()->absent_party);
        Notification::assertCount(2);
    }

    public function test_only_the_one_called_absent_can_answer_and_the_admin_sees_it_as_disputed(): void
    {
        $booking = $this->booking();
        SessionAttendance::reportAbsent($booking, CounselingBooking::COUNSELOR);

        $this->assertFalse(SessionAttendance::dispute($booking, CounselingBooking::CANDIDATE));
        $this->assertTrue(SessionAttendance::dispute($booking, CounselingBooking::COUNSELOR));
        $this->assertFalse(SessionAttendance::dispute($booking, CounselingBooking::COUNSELOR));

        $this->assertSame('disputed', $booking->fresh()->display_status);
        $this->assertSame(1, CounselingBooking::displayStatus('disputed')->count());
        $this->assertSame(0, CounselingBooking::displayStatus('counselor_absent')->count());
    }

    public function test_marking_it_completed_does_not_hide_an_absent_counselor(): void
    {
        $booking = $this->booking('completed');

        $this->assertFalse($booking->canReportAbsent(CounselingBooking::CANDIDATE));
        $this->assertTrue($booking->canReportAbsent(CounselingBooking::COUNSELOR));

        CounselingReview::create(['counseling_session_id' => 1, 'counseling_booking_id' => $booking->id, 'candidate_id' => 1, 'rating' => 5]);
        $this->assertFalse($booking->fresh()->canReportAbsent(CounselingBooking::COUNSELOR));
    }

    public function test_a_started_session_cannot_be_cancelled_or_moved_away(): void
    {
        $booking = $this->booking();

        $this->pakistanTime('15:59');
        $this->assertTrue($booking->canBeChanged());
        $this->pakistanTime('16:01');
        $this->assertFalse($booking->canBeChanged());
    }

    public function test_the_candidate_reviews_a_completed_session_or_an_absent_counselor(): void
    {
        $this->assertFalse($this->booking()->canBeReviewed());
        $this->assertTrue($this->booking('completed')->canBeReviewed());

        $absent = $this->booking();
        SessionAttendance::reportAbsent($absent, CounselingBooking::COUNSELOR);
        $this->assertTrue($absent->canBeReviewed());
    }

    public function test_the_app_still_gets_a_status_it_knows(): void
    {
        $booking = $this->booking();
        SessionAttendance::reportAbsent($booking, CounselingBooking::COUNSELOR);

        $data = (new CounselingBookingResource($booking))->toArray(request());

        $this->assertSame('cancelled', $data['status']);
        $this->assertSame('counselor', $data['absent_party']);
        $this->assertSame([$booking->id], CounselingBooking::past()->pluck('id')->all());
        $this->assertSame(0, CounselingBooking::upcoming()->count());
    }

    private function asApp(int $userId, string $method, string $path, array $data = [])
    {
        \Laravel\Sanctum\Sanctum::actingAs(User::findOrFail($userId), ['*']);

        return $this->json($method, '/api/candidate/counseling/bookings'.$path, $data);
    }

    public function test_the_app_reports_an_absent_counselor_and_then_reviews(): void
    {
        $id = $this->booking()->id;

        $this->pakistanTime('16:05');
        $this->asApp(1, 'GET', '')->assertOk()
            ->assertJsonPath('data.upcoming.0.can_change', false)
            ->assertJsonPath('data.upcoming.0.can_report_absent', false)
            ->assertJsonPath('data.upcoming.0.report_absent_from', '2026-12-28T16:10:00+05:00');
        $this->asApp(1, 'POST', "/$id/counselor-absent")->assertStatus(422)->assertJsonPath('status', false);
        Notification::assertNothingSent();

        $this->pakistanTime('16:11');
        $this->asApp(1, 'GET', '')->assertJsonPath('data.upcoming.0.can_report_absent', true);
        $this->asApp(1, 'POST', "/$id/counselor-absent")->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.absent_party', 'counselor')
            ->assertJsonPath('data.can_report_absent', false)
            ->assertJsonPath('data.can_say_i_was_there', false)
            ->assertJsonPath('data.can_review', true);
        $this->asApp(1, 'POST', "/$id/counselor-absent")->assertStatus(422);
        Notification::assertCount(2);

        $this->asApp(1, 'POST', "/$id/review", ['rating' => 1])->assertOk();
        $this->asApp(1, 'GET', '')->assertJsonPath('data.past.0.can_review', false);
        $this->assertEquals(1, CounselingReview::where('counseling_booking_id', $id)->value('rating'));
    }

    public function test_the_app_answers_i_was_there(): void
    {
        $booking = $this->booking();
        $this->asApp(1, 'POST', "/{$booking->id}/was-there")->assertStatus(422);
        SessionAttendance::reportAbsent($booking, CounselingBooking::CANDIDATE);

        $this->asApp(1, 'GET', '')->assertJsonPath('data.past.0.can_say_i_was_there', true)->assertJsonPath('data.past.0.can_review', false);
        $this->asApp(1, 'POST', "/{$booking->id}/was-there")->assertOk()
            ->assertJsonPath('data.absent_disputed', true)
            ->assertJsonPath('data.can_say_i_was_there', false);
        $this->assertSame('disputed', $booking->fresh()->display_status);
    }

    public function test_the_app_cannot_touch_someone_elses_booking(): void
    {
        DB::table('users')->insert(['id' => 3, 'name' => 'Other', 'email' => 'other@example.test', 'role' => 'candidate']);
        DB::table('candidates')->insert(['id' => 2, 'user_id' => 3]);
        $booking = $this->booking();

        // another candidate, and the counselor of the session (has no candidate profile)
        foreach ([3, 2] as $userId) {
            $this->asApp($userId, 'POST', "/{$booking->id}/counselor-absent")->assertForbidden();
            $this->asApp($userId, 'POST', "/{$booking->id}/was-there")->assertForbidden();
        }
        $this->assertSame('confirmed', $booking->fresh()->status);
    }
}
