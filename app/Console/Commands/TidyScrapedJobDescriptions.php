<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\ScraperJobController;
use App\Services\Admin\Job\DuplicateJobService;
use App\Services\ScrapedJobDescription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Re-formats the descriptions of jobs that came in through the job scraper
 * before ScrapedJobDescription existed (flattened text, inline bullets).
 *
 * Without --apply it only reports what would change. With --apply it first
 * writes every old description to a backup file in storage/app, which
 * --restore=<file> puts back. Only the description (and its duplicate
 * fingerprint) changes; no other column, no updated_at, no model events.
 */
class TidyScrapedJobDescriptions extends Command
{
    protected $signature = 'jobs:tidy-scraped-descriptions
                            {--apply : Save the changes (otherwise only a report)}
                            {--restore= : Put back the descriptions from a backup file made by --apply}';

    protected $description = 'Re-format descriptions of jobs posted by the job scraper';

    public function handle(): int
    {
        if ($file = $this->option('restore')) {
            return $this->restore($file);
        }

        $memberId = DB::table('team_members')->where('name', ScraperJobController::POSTED_BY)->value('id');
        if (! $memberId) {
            $this->info('No scraper jobs yet.');

            return self::SUCCESS;
        }

        $jobIds = DB::table('job_posting_logs')->where('team_member_id', $memberId)->pluck('job_id');
        $hasHash = Schema::hasColumn('jobs', 'duplicate_hash');

        $changed = [];
        foreach ($jobIds->chunk(200) as $chunk) {
            $jobs = DB::table('jobs')->whereIn('id', $chunk)->get(['id', 'company_id', 'title', 'description']);
            foreach ($jobs as $job) {
                // edited by hand in the admin editor (styles, spans, images,
                // tables never come from the scraper): leave it as it is. Only
                // a real tag counts, not page code left in the text as words
                // ("... final-style=&quot;...&quot; ...")
                if (preg_match('/<[a-z][a-z0-9]*\s[^>]*\bstyle\s*=|<(span|img|table|font)\b/i', (string) $job->description)) {
                    continue;
                }

                $new = ScrapedJobDescription::format((string) $job->description);
                if ($new !== '' && $new !== $job->description) {
                    $changed[$job->id] = ['job' => $job, 'new' => $new];
                }
            }
        }

        $this->info(count($jobIds).' scraper job(s), '.count($changed).' would get a tidier description.');

        if (! $changed) {
            return self::SUCCESS;
        }

        if (! $this->option('apply')) {
            $first = reset($changed);
            $this->line('');
            $this->line('Example, job '.$first['job']->id.' "'.$first['job']->title.'":');
            $this->line($first['new']);
            $this->line('');
            $this->comment('Nothing saved. Run again with --apply to save (old descriptions are backed up first).');

            return self::SUCCESS;
        }

        $backup = 'scraped-descriptions-backup-'.now()->format('Ymd-His').'.json';
        $data = [];
        foreach ($changed as $id => $row) {
            $data[$id] = $row['job']->description;
        }
        file_put_contents(storage_path('app/'.$backup), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        DB::transaction(function () use ($changed, $hasHash) {
            foreach ($changed as $id => $row) {
                $update = ['description' => $row['new']];
                if ($hasHash) {
                    $update['duplicate_hash'] = DuplicateJobService::fingerprint($row['job']->company_id, $row['job']->title, $row['new']);
                }
                DB::table('jobs')->where('id', $id)->update($update);
            }
        });

        $this->info(count($changed).' description(s) saved. Old ones are in storage/app/'.$backup);
        $this->line('To undo: php artisan jobs:tidy-scraped-descriptions --restore='.$backup);

        return self::SUCCESS;
    }

    private function restore(string $file): int
    {
        $path = str_contains($file, '/') || str_contains($file, '\\') ? $file : storage_path('app/'.$file);
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($data)) {
            $this->error('Backup file not found or not readable: '.$path);

            return self::FAILURE;
        }

        $hasHash = Schema::hasColumn('jobs', 'duplicate_hash');
        $restored = 0;

        DB::transaction(function () use ($data, $hasHash, &$restored) {
            foreach ($data as $id => $description) {
                $job = DB::table('jobs')->where('id', $id)->first(['id', 'company_id', 'title']);
                if (! $job) {
                    continue;
                }
                $update = ['description' => $description];
                if ($hasHash) {
                    $update['duplicate_hash'] = DuplicateJobService::fingerprint($job->company_id, $job->title, $description);
                }
                DB::table('jobs')->where('id', $id)->update($update);
                $restored++;
            }
        });

        $this->info($restored.' description(s) restored.');

        return self::SUCCESS;
    }
}
