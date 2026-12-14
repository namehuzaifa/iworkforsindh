<?php

namespace App\Services\Push;

use App\Jobs\SendJobAlertPush;
use App\Models\Job;
use App\Support\DistrictTopics;
use App\Support\JobLocation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Sends the pushes for a job that has just gone live, once:
 *  - one FCM message to a topic condition built from its district and
 *    category (phones subscribe to jobs_all, district_<id>, category_<id>,
 *    dc_<district>_<category> themselves);
 *  - a personal alert to everyone who follows the job's company.
 */
class JobAlertPushService
{
    public function __construct(private PushSender $sender)
    {
    }

    /**
     * Queue the push for a job that has just gone live.
     *
     * With a real queue it runs on the worker after the transaction commits.
     * With the sync driver (no worker) it runs after the response is sent, so
     * posting a job never waits on Firebase.
     */
    public static function queue(int $jobId): void
    {
        if (! PushSender::enabled() || ! self::columnExists()) {
            return;
        }

        $connection = config('queue.default');

        if (config("queue.connections.$connection.driver") === 'sync') {
            SendJobAlertPush::dispatchAfterResponse($jobId);
        } else {
            SendJobAlertPush::dispatch($jobId)->afterCommit();
        }
    }

    /**
     * Why this job must not be pushed right now, or null when it should be.
     */
    public static function skipReason(Job $job): ?string
    {
        if ($job->status !== 'active') {
            return 'not active';
        }

        if ($job->push_sent_at) {
            return 'already sent';
        }

        if ($job->waiting_for_edit_approval) {
            return 'pending edit copy';
        }

        if ($job->deadline && Carbon::parse($job->deadline)->endOfDay()->isPast()) {
            return 'deadline passed';
        }

        if (blank($job->slug)) {
            return 'no slug';
        }

        return null;
    }

    /**
     * The FCM "message" objects for a job: one per district, and jobs_all /
     * category followers get it exactly once. A job posted for all of Sindh
     * goes to every district.
     *
     * A phone that follows several of the job's districts receives one
     * message per district, so when there is more than one message they all
     * carry the same Android tag and iOS collapse id: the phone then shows
     * the job once instead of once per district.
     *
     * @return array<int, array>
     */
    public static function buildMessages(Job $job): array
    {
        $categoryId = $job->category_id ? (int) $job->category_id : null;
        $districts = DistrictTopics::forJob($job) ?: [null];
        $body = self::body($job);
        $sindhWide = JobLocation::isSindhWide($job);

        $messages = [];

        foreach ($districts as $i => $district) {
            $topics = [];

            if ($i === 0) {
                $topics[] = 'jobs_all';

                if ($categoryId) {
                    $topics[] = "category_$categoryId";
                }
            }

            if ($district) {
                $topics[] = "district_$district";

                if ($categoryId) {
                    $topics[] = "dc_{$district}_$categoryId";
                }
            }

            $title = match (true) {
                $sindhWide => 'New job across Sindh',
                (bool) $district => 'New job in '.DistrictTopics::label($district),
                default => 'New job',
            };

            $messages[] = PushSender::message(
                ['condition' => implode(' || ', array_map(fn ($t) => "'$t' in topics", $topics))],
                $title,
                $body,
                ['slug' => (string) $job->slug, 'type' => 'job']
            );
        }

        if (count($messages) > 1) {
            $tag = 'job_'.$job->id;

            foreach ($messages as &$message) {
                $message['android']['notification']['tag'] = $tag;
                $message['apns']['headers']['apns-collapse-id'] = $tag;
            }
            unset($message);
        }

        return $messages;
    }

    /**
     * Personal alerts for the people who follow the job's company.
     *
     * @return array<int, array>
     */
    public static function buildFollowerMessages(Job $job): array
    {
        if (! $job->company_id) {
            return [];
        }

        $userIds = DB::table('bookmark_candidate_company as f')
            ->join('candidates as c', 'c.id', '=', 'f.candidate_id')
            ->where('f.company_id', $job->company_id)
            ->whereNotNull('c.user_id')
            ->distinct()
            ->pluck('c.user_id');

        $employer = self::employer($job) ?: 'A company you follow';
        $title = Str::limit("$employer posted a new job", 60);
        $body = Str::limit(trim((string) $job->title), 117);

        return $userIds->map(fn ($userId) => PushSender::message(
            ['topic' => PushTopics::personal((int) $userId)],
            $title,
            $body,
            ['slug' => (string) $job->slug, 'type' => 'company_job']
        ))->all();
    }

    /**
     * Send the pushes for a job, at most once.
     *
     * @return string one of: sent, validated, skipped:<reason>
     */
    public function send(Job $job, bool $force = false): string
    {
        if (! $force && $reason = self::skipReason($job)) {
            return "skipped:$reason";
        }

        if (! PushSender::credentialsAvailable()) {
            Log::warning('Job alert push skipped: Firebase key file not found at '.PushSender::credentialsPath());

            return 'skipped:no credentials';
        }

        // Claim the job before sending, in one atomic write, so a retry, the
        // sweep and a second dispatch can never push the same job twice.
        // DB::table keeps updated_at untouched.
        if (! $force) {
            $claimed = DB::table('jobs')
                ->where('id', $job->id)
                ->whereNull('push_sent_at')
                ->where('status', 'active')
                ->update(['push_sent_at' => now()]);

            if (! $claimed) {
                return 'skipped:already sent';
            }
        }

        $messages = self::buildMessages($job);
        $sent = 0;

        try {
            foreach ($messages as $message) {
                $this->sender->send($message);
                $sent++;
            }
        } catch (\Throwable $e) {
            // Nothing went out: release the claim so the job can be retried.
            // If some districts already went out, keep it, since a retry
            // would repeat those.
            if ($sent === 0 && ! $force) {
                DB::table('jobs')->where('id', $job->id)->update(['push_sent_at' => null]);
            }

            Log::error("Job alert push failed for job {$job->id} after $sent of ".count($messages).' message(s): '.$e->getMessage());

            throw $e;
        }

        if ($force) {
            DB::table('jobs')->where('id', $job->id)->whereNull('push_sent_at')->update(['push_sent_at' => now()]);
        }

        $validateOnly = PushSender::validateOnly();

        Log::info(($validateOnly ? 'Job alert push validated (not delivered)' : 'Job alert push sent')." for job {$job->id}", [
            'conditions' => array_column($messages, 'condition'),
        ]);

        $this->sendFollowerAlerts($job);

        return $validateOnly ? 'validated' : 'sent';
    }

    /**
     * Followed-company alerts ride on the job alert's once-only claim. A
     * failure here is logged and never retried, so the topic push above is
     * not repeated.
     */
    protected function sendFollowerAlerts(Job $job): void
    {
        try {
            $messages = self::buildFollowerMessages($job);

            if (! $messages) {
                return;
            }

            $result = $this->sender->sendMany($messages);

            Log::info("Followed-company alerts for job {$job->id}: {$result['sent']} sent, {$result['failed']} failed", [
                'validate_only' => PushSender::validateOnly(),
                'errors' => $result['errors'],
            ]);
        } catch (\Throwable $e) {
            Log::error("Followed-company alerts failed for job {$job->id}: ".$e->getMessage());
        }
    }

    /**
     * Whether the push_sent_at migration has run. Checked once per process so
     * shipping this code ahead of the migration cannot break job posting.
     */
    public static function columnExists(): bool
    {
        static $exists = null;

        return $exists ??= Schema::hasColumn('jobs', 'push_sent_at');
    }

    /** "Job title, Employer", capped at 120 characters. */
    public static function body(Job $job): string
    {
        return Str::limit(implode(', ', array_filter([
            trim((string) $job->title),
            trim((string) self::employer($job)),
        ])), 117);
    }

    public static function employer(Job $job): ?string
    {
        if (filled($job->company_name)) {
            return $job->company_name;
        }

        return $job->company?->user?->name;
    }
}
