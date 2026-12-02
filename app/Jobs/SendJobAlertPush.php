<?php

namespace App\Jobs;

use App\Models\Job;
use App\Services\Push\JobAlertPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;

/**
 * Sends the job alert push for one job post. Safe to dispatch more than once:
 * the service sends only while jobs.push_sent_at is empty.
 */
class SendJobAlertPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 3;

    public $backoff = [60, 300];

    public function __construct(public int $jobPostId)
    {
    }

    public function handle(JobAlertPushService $service): void
    {
        $post = Job::find($this->jobPostId);

        if (! $post) {
            return;
        }

        try {
            $service->send($post);
        } catch (\Throwable $e) {
            // A real queue retries the job. The sync path has no retry (and runs
            // after the response, where an exception has nowhere useful to go);
            // the scheduled jobs:push-alerts sweep picks the job up again.
            if ($this->job && ! $this->job instanceof SyncJob) {
                throw $e;
            }
        }
    }
}
