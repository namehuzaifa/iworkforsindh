<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Privacy policy: explain account deletion and link the public page
 * https://iwork4sindh.com/delete-account (needed for Google Play).
 *
 * Only data changes. In the iWork4Sindh policy (edited in the admin CMS)
 * two lines are replaced:
 *   7. "You may request data deletion ... official support channels."
 *   9. "Request deletion of your account"
 * Rows that still hold the Jobpilot demo policy (the default the API sends
 * as default_content, and languages nobody edited) get the updated
 * iWork4Sindh policy instead.
 *
 * The original texts are saved to storage/app/backups first, and down()
 * puts them back.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/privacy_policy_before_2026_12_04.json';

    private const LINK = '<a href="https://iwork4sindh.com/delete-account">https://iwork4sindh.com/delete-account</a>';

    public function up(): void
    {
        $rows = $this->rows();

        if (! Storage::exists(self::BACKUP)) {
            Storage::put(self::BACKUP, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        // 1. the iWork4Sindh policy: replace the two deletion lines
        $updated = null;
        foreach ($rows as $row) {
            if (! str_contains((string) $row['text'], 'Privacy Policy for iWork4Sindh')) {
                continue;
            }
            [$new, $missing] = $this->rewrite($row['text']);
            foreach ($missing as $section) {
                echo "  privacy policy {$row['table']} #{$row['id']}: section {$section} deletion line not found, not changed\n";
            }
            if ($new !== $row['text']) {
                $this->save($row, $new);
                $updated ??= $new;
            }
        }

        // 2. leftover Jobpilot demo policies: use the updated iWork4Sindh one
        if ($updated !== null) {
            foreach ($rows as $row) {
                if (str_contains((string) $row['text'], 'Welcome to Jobpilot, a product of Templatecookie')) {
                    $this->save($row, $updated);
                }
            }
        }
    }

    public function down(): void
    {
        if (! Storage::exists(self::BACKUP)) {
            return;
        }

        foreach (json_decode(Storage::get(self::BACKUP), true) as $row) {
            $this->save($row, $row['text']);
        }
    }

    /** @return array{0: string, 1: string[]} the new html, and the sections not found */
    private function rewrite(string $html): array
    {
        $space = '(?:\s|&nbsp;|\x{00A0})*';
        $missing = [];

        // section 7
        $html = preg_replace(
            '#<p>'.$space.'-\s*You may request data deletion at any time by contacting us through the official support channels\.'.$space.'</p>#u',
            '<p>- You can delete your account at any time. Sign in on the website, open Settings, then the Account Setting tab, and click Close Account. If you cannot sign in, email us and we will delete it for you. Full steps: '.self::LINK.'</p>'
            .'<p>- Deleting your account permanently removes your profile, CVs and resumes, photos and uploaded documents, job applications, saved jobs, job alerts, messages and notifications. For employers, it also removes the company profile and all its job posts with the applications received.</p>'
            .'<p>- A few records are kept after deletion: course certificates already issued (so they can still be verified; they are no longer linked to an account), messages you sent us through the contact form, our internal log of job posts our team removed as duplicates, and skilled labour registrations (these are never deleted, and accounts used to register skilled labour cannot be deleted). CVs that an employer downloaded before you deleted your account are held by that employer.</p>',
            $html,
            1,
            $count
        );
        if (! $count) {
            $missing[] = 7;
        }

        // section 9
        $html = preg_replace(
            '#<p>'.$space.'-\s*Request deletion of your account'.$space.'</p>#u',
            '<p>- Delete your account and its data, yourself or by asking us (see '.self::LINK.')</p>',
            $html,
            1,
            $count
        );
        if (! $count) {
            $missing[] = 9;
        }

        return [$html, $missing];
    }

    /** Every stored privacy policy: one per language, and the default. */
    private function rows(): array
    {
        $rows = DB::table('cms_contents')->where('page_slug', 'privacy_page')->get(['id', 'text'])
            ->map(fn ($r) => ['table' => 'cms_contents', 'id' => $r->id, 'text' => $r->text])
            ->all();

        foreach (DB::table('cms')->get(['id', 'privary_page']) as $r) {
            $rows[] = ['table' => 'cms', 'id' => $r->id, 'text' => $r->privary_page];
        }

        return $rows;
    }

    private function save(array $row, ?string $text): void
    {
        $column = $row['table'] === 'cms' ? 'privary_page' : 'text';

        DB::table($row['table'])->where('id', $row['id'])->update([$column => $text]);
    }
};
