<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Services\Push\JobAlertPushService;
use App\Services\Push\PushSender;
use Illuminate\Console\Command;

/**
 * Safety net and test tool for job alert pushes.
 *
 * Without --job it sweeps recent live jobs that never got their push (a
 * failed send, or a status change that skipped model events) and sends them.
 * It is scheduled every five minutes.
 */
class SendJobAlertPushes extends Command
{
    protected $signature = 'jobs:push-alerts
        {--job= : Only this job id (ignores the sweep time window)}
        {--dry-run : Print the FCM messages without contacting Firebase}
        {--validate-only : Ask FCM to check the messages but deliver nothing}
        {--force : With --job, send even if the job was already pushed}';

    protected $description = 'Send pending job alert push notifications (FCM topics)';

    public function handle(JobAlertPushService $service): int
    {
        if (! config('job_push.enabled') && ! $this->option('job')) {
            $this->line('Job alert pushes are disabled (JOB_PUSH_ENABLED=false).');

            return self::SUCCESS;
        }

        if (! JobAlertPushService::columnExists()) {
            $this->line('Run php artisan migrate first (jobs.push_sent_at is missing).');

            return self::SUCCESS;
        }

        if ($this->option('validate-only')) {
            config(['job_push.validate_only' => true]);
        }

        $force = (bool) $this->option('force');

        if ($force && ! $this->option('job')) {
            $this->error('--force needs --job=<id>.');

            return self::FAILURE;
        }

        if ($id = $this->option('job')) {
            $jobs = Job::whereKey($id)->get();

            if ($jobs->isEmpty()) {
                $this->error("Job $id not found.");

                return self::FAILURE;
            }
        } else {
            if (! PushSender::credentialsAvailable() && ! $this->option('dry-run')) {
                // Quiet on purpose: this runs every five minutes.
                return self::SUCCESS;
            }

            $jobs = Job::query()
                ->where('status', 'active')
                ->whereNull('push_sent_at')
                ->where(fn ($q) => $q->whereNull('waiting_for_edit_approval')->orWhere('waiting_for_edit_approval', 0))
                ->where(fn ($q) => $q->whereNull('deadline')->orWhereDate('deadline', '>=', today()))
                ->where('updated_at', '>=', now()->subHours((int) config('job_push.sweep_hours', 48)))
                ->orderBy('id')
                ->limit(100)
                ->get();
        }

        $failed = 0;

        foreach ($jobs as $job) {
            if ($this->option('dry-run')) {
                $reason = JobAlertPushService::skipReason($job);
                $this->line("Job {$job->id}".($reason ? " (would skip: $reason)" : '').':');
                $this->line(json_encode(JobAlertPushService::buildMessages($job), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

                continue;
            }

            try {
                $result = $service->send($job, $force);
                $this->line("Job {$job->id}: $result");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("Job {$job->id}: failed - ".$e->getMessage());
            }
        }

        if ($jobs->isEmpty()) {
            $this->line('Nothing to send.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
