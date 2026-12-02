<?php

namespace Tests\Unit;

use App\Models\Candidate;
use App\Models\PushBroadcast;
use App\Models\User;
use App\Services\Push\PushSender;
use App\Services\Push\PushTopics;
use Tests\TestCase;

/**
 * Topic names and message shape for broadcasts and personal alerts. No
 * database and no Firebase calls.
 */
class PushTopicsTest extends TestCase
{
    public function test_guest_gets_only_the_broadcast_topic(): void
    {
        $this->assertSame(['alerts_all'], PushTopics::forUser(null));
    }

    public function test_signed_in_user_gets_gender_and_personal_topic(): void
    {
        $user = new User;
        $user->id = 42;
        $user->setRelation('candidate', new Candidate(['gender' => 'Female']));

        $this->assertSame(['alerts_all', 'alerts_female', PushTopics::personal(42)], PushTopics::forUser($user));

        $user->setRelation('candidate', new Candidate(['gender' => null]));
        $this->assertSame(['alerts_all', PushTopics::personal(42)], PushTopics::forUser($user));

        // Company accounts have no candidate profile.
        $user->setRelation('candidate', null);
        $this->assertSame(['alerts_all', PushTopics::personal(42)], PushTopics::forUser($user));
    }

    public function test_personal_topic_is_stable_valid_and_not_guessable(): void
    {
        $topic = PushTopics::personal(7);

        $this->assertSame($topic, PushTopics::personal(7));
        $this->assertNotSame($topic, PushTopics::personal(8));
        $this->assertMatchesRegularExpression('/^u_7_[a-f0-9]{12}$/', $topic);
        // FCM topic names: [a-zA-Z0-9-_.~%]+
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9\-_.~%]+$/', $topic);
    }

    public function test_every_broadcast_type_targets_a_known_topic(): void
    {
        $this->assertSame(['promotion', 'awareness', 'new_feature', 'female', 'male'], array_keys(PushBroadcast::TYPES));

        foreach (PushBroadcast::TYPES as $type) {
            $this->assertContains($type['topic'], [PushTopics::ALL, PushTopics::FEMALE, PushTopics::MALE]);
        }

        $this->assertSame(PushTopics::FEMALE, PushBroadcast::TYPES['female']['topic']);
        $this->assertSame(PushTopics::MALE, PushBroadcast::TYPES['male']['topic']);
    }

    public function test_message_shape(): void
    {
        $message = PushSender::message(['topic' => 'alerts_all'], 'Title', 'Body', ['type' => 'promotion', 'n' => 5]);

        $this->assertSame('alerts_all', $message['topic']);
        $this->assertSame(['title' => 'Title', 'body' => 'Body'], $message['notification']);
        $this->assertSame(['type' => 'promotion', 'n' => '5'], $message['data']);
        $this->assertSame('job_alerts', $message['android']['notification']['channel_id']);
        $this->assertSame('default', $message['apns']['payload']['aps']['sound']);

        $this->assertArrayNotHasKey('data', PushSender::message(['topic' => 'x'], 'T', 'B'));
    }
}
