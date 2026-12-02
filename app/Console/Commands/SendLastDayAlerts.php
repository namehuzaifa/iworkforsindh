<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Services\Push\JobAlertPushService;
use App\Services\Push\PushSender;
use App\Services\Push\PushTopics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * "Last day to apply": on a job's deadline day, a personal push to everyone
 * who bookmarked it and has not applied yet. Scheduled once a day in the
 * morning (Pakistan time), before jobs:updatestatus expires the day's jobs.
 */
class SendLastDayAlerts extends Command
{
    protected $signature = 'jobs:last-day-alerts
        {--date= : Deadline date to alert for (Y-m-d), default today in Pakistan}
        {--dry-run : Print the FCM messages without contacting Firebase}
        {--validate-only : Ask FCM to check the messages but deliver nothing}';

    protected $description = 'Push "Last day to apply" to candidates who bookmarked a job ending today';

    public function handle(PushSender $sender): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! PushSender::enabled()) {
            $this->line('Pushes are disabled (JOB_PUSH_ENABLED=false).');

            return self::SUCCESS;
        }

        if (! $dryRun && ! PushSender::credentialsAvailable()) {
            $this->line('Firebase key file not found; nothing sent.');

            return self::SUCCESS;
        }

        if ($this->option('validate-only')) {
            config(['job_push.validate_only' => true]);
        }

        $date = $this->option('date') ?: now('Asia/Karachi')->toDateString();

        $rows = DB::table('bookmark_candidate_job as b')
            ->join('jobs as j', 'j.id', '=', 'b.job_id')
            ->join('candidates as c', 'c.id', '=', 'b.candidate_id')
            ->where('j.status', 'active')
            ->whereDate('j.deadline', $date)
            ->whereNotNull('c.user_id')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('applied_jobs as a')
                ->whereColumn('a.job_id', 'b.job_id')
                ->whereColumn('a.candidate_id', 'b.candidate_id'))
            ->select('b.job_id', 'c.user_id')
            ->distinct()
            ->get();

        if ($rows->isEmpty()) {
            $this->line("No bookmarked jobs end on $date.");

            return self::SUCCESS;
        }

        $jobs = Job::with('company.user')->whereIn('id', $rows->pluck('job_id')->unique())->get()->keyBy('id');
        $messages = [];
        $claimed = [];

        foreach ($rows as $row) {
            $job = $jobs->get($row->job_id);

            if (! $job || blank($job->slug)) {
                continue;
            }

            // Once per person per job, even if the command runs twice.
            $key = "push:last-day:$date:{$row->job_id}:{$row->user_id}";

            if (! $dryRun) {
                if (! Cache::add($key, 1, now()->addDays(3))) {
                    continue;
                }
                $claimed[] = $key;
            }

            $messages[] = PushSender::message(
                ['topic' => PushTopics::personal((int) $row->user_id)],
                'Last day to apply',
                JobAlertPushService::body($job),
                ['slug' => (string) $job->slug, 'type' => 'last_day']
            );
        }

        if ($dryRun) {
            $this->line(json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        if (! $messages) {
            $this->line('Already sent today.');

            return self::SUCCESS;
        }

        try {
            $result = $sender->sendMany($messages);
        } catch (\Throwable $e) {
            // Nothing went out: let a re-run send them.
            foreach ($claimed as $key) {
                Cache::forget($key);
            }

            Log::error('Last-day alerts failed: '.$e->getMessage());
            $this->error('Failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $label = PushSender::validateOnly() ? 'validated (not delivered)' : 'sent';
        Log::info("Last-day alerts for $date: {$result['sent']} $label, {$result['failed']} failed", ['errors' => $result['errors']]);
        $this->line("{$result['sent']} $label, {$result['failed']} failed.");

        return $result['failed'] ? self::FAILURE : self::SUCCESS;
    }
}
