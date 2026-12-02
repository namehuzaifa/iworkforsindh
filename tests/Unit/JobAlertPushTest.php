<?php

namespace Tests\Unit;

use App\Models\Job;
use App\Services\Push\JobAlertPushService;
use App\Support\DistrictTopics;
use Tests\TestCase;

/**
 * Topic conditions and payloads for the mobile job alert push. No database
 * and no Firebase calls: these only check what would be sent.
 */
class JobAlertPushTest extends TestCase
{
    private function job(array $attributes): Job
    {
        $job = new Job;
        $job->setRawAttributes(array_merge([
            'id' => 1,
            'title' => 'Assistant Director (BPS-17)',
            'slug' => 'assistant-director-bps-17',
            'company_name' => 'Sindh Government',
            'category_id' => 12,
            'status' => 'active',
            'deadline' => now()->addDays(10)->toDateString(),
            'district' => null,
            'place' => null,
            'locality' => null,
            'exact_location' => null,
            'push_sent_at' => null,
            'waiting_for_edit_approval' => 0,
        ], $attributes));

        return $job;
    }

    public function test_district_names_and_aliases_map_to_ids(): void
    {
        $this->assertSame(['karachi'], DistrictTopics::forJob($this->job(['district' => 'Karachi Division'])));
        $this->assertSame(['karachi'], DistrictTopics::forJob($this->job(['exact_location' => 'Korangi,Pakistan'])));
        $this->assertSame(['khairpur'], DistrictTopics::forJob($this->job(['place' => "Khairpur Mir's"])));
        $this->assertSame(['shaheed_benazirabad'], DistrictTopics::forJob($this->job(['district' => 'Nawabshah'])));
        $this->assertSame([], DistrictTopics::forJob($this->job(['district' => 'Lahore'])));
        // Whole words only: "Thar" must not match inside another word.
        $this->assertSame([], DistrictTopics::forJob($this->job(['district' => 'Tharwala'])));
    }

    public function test_karachi_job_matches_the_guide_example(): void
    {
        $messages = JobAlertPushService::buildMessages($this->job(['district' => 'Karachi']));

        $this->assertCount(1, $messages);
        $this->assertSame(
            "'jobs_all' in topics || 'category_12' in topics || 'district_karachi' in topics || 'dc_karachi_12' in topics",
            $messages[0]['condition']
        );
        $this->assertSame('New job in Karachi', $messages[0]['notification']['title']);
        $this->assertSame('Assistant Director (BPS-17), Sindh Government', $messages[0]['notification']['body']);
        $this->assertSame(['slug' => 'assistant-director-bps-17', 'type' => 'job'], $messages[0]['data']);
        $this->assertSame('job_alerts', $messages[0]['android']['notification']['channel_id']);
        $this->assertSame('high', $messages[0]['android']['priority']);
        $this->assertSame('default', $messages[0]['apns']['payload']['aps']['sound']);
    }

    public function test_job_without_district_or_category(): void
    {
        $noDistrict = JobAlertPushService::buildMessages($this->job([]));
        $this->assertSame("'jobs_all' in topics || 'category_12' in topics", $noDistrict[0]['condition']);
        $this->assertSame('New job', $noDistrict[0]['notification']['title']);

        $noCategory = JobAlertPushService::buildMessages($this->job(['category_id' => null, 'district' => 'Sukkur']));
        $this->assertSame("'jobs_all' in topics || 'district_sukkur' in topics", $noCategory[0]['condition']);
    }

    public function test_several_districts_send_jobs_all_and_category_only_once(): void
    {
        $messages = JobAlertPushService::buildMessages($this->job(['exact_location' => 'Karachi, Hyderabad']));

        $this->assertCount(2, $messages);
        $this->assertStringContainsString("'jobs_all' in topics", $messages[0]['condition']);
        $this->assertSame("'district_hyderabad' in topics || 'dc_hyderabad_12' in topics", $messages[1]['condition']);
        $this->assertSame('New job in Hyderabad', $messages[1]['notification']['title']);
    }

    public function test_every_condition_stays_within_fcm_limits(): void
    {
        foreach (array_keys(config('job_districts')) as $id) {
            $label = DistrictTopics::label($id);
            $message = JobAlertPushService::buildMessages($this->job(['district' => $label]))[0];

            $this->assertStringContainsString("'district_$id' in topics", $message['condition'], $id);
            $this->assertLessThanOrEqual(5, substr_count($message['condition'], ' in topics'));
            $this->assertLessThan(50, mb_strlen($message['notification']['title']));
        }
    }

    public function test_body_is_capped_at_120_characters(): void
    {
        $body = JobAlertPushService::buildMessages($this->job(['title' => str_repeat('Long title ', 30)]))[0]['notification']['body'];

        $this->assertLessThanOrEqual(120, mb_strlen($body));
    }

    public function test_skip_rules(): void
    {
        $this->assertNull(JobAlertPushService::skipReason($this->job([])));
        $this->assertSame('not active', JobAlertPushService::skipReason($this->job(['status' => 'pending'])));
        $this->assertSame('already sent', JobAlertPushService::skipReason($this->job(['push_sent_at' => now()])));
        $this->assertSame('pending edit copy', JobAlertPushService::skipReason($this->job(['waiting_for_edit_approval' => 1])));
        $this->assertSame('deadline passed', JobAlertPushService::skipReason($this->job(['deadline' => now()->subDay()->toDateString()])));
        $this->assertNull(JobAlertPushService::skipReason($this->job(['deadline' => now()->toDateString()])));
    }
}
