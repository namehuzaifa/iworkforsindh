<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Privacy policy: match the Google Play Data safety form.
 *
 * Only data changes, on every stored copy of the iWork4Sindh policy:
 *  - removes "We do not run ads or engage in third-party data monetization."
 *    (the app shows Google AdMob ads)
 *  - adds sections 7 Advertising, 8 Firebase (Crashlytics, Cloud Messaging),
 *    9 Push Notifications and 10 Location; the old sections 7-11 become 11-15
 *  - drops "accounts used to register skilled labour cannot be deleted",
 *    as on the /delete-account page
 *
 * A copy is changed only when all of its anchors are found, so it is never
 * left half edited. The original texts are saved to storage/app/backups
 * first, and down() puts them back.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/privacy_policy_before_2026_12_07.json';

    private const SPACE = '(?:\s|&nbsp;|\x{00A0})*';

    public function up(): void
    {
        $rows = $this->rows();

        if (! Storage::exists(self::BACKUP)) {
            Storage::put(self::BACKUP, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        foreach ($rows as $row) {
            $text = (string) $row['text'];

            if (! str_contains($text, 'Privacy Policy for iWork4Sindh') || str_contains($text, 'Google AdMob')) {
                continue;
            }

            $new = $this->rewrite($text, $problem);

            if ($new === null) {
                echo "  privacy policy {$row['table']} #{$row['id']}: {$problem}, not changed\n";

                continue;
            }

            $this->save($row, $new);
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

    /** The edited policy, or null (with $problem set) when an anchor is missing. */
    private function rewrite(string $html, ?string &$problem): ?string
    {
        $s = self::SPACE;

        // section 6: the app shows ads now
        $html = preg_replace(
            '#<p>'.$s.'-\s*We do not run ads or engage in third-party data monetization\.'.$s.'</p>#u',
            '',
            $html,
            1,
            $count
        );
        if ($count !== 1) {
            $problem = 'the "We do not run ads" line was not found';

            return null;
        }

        // the old sections 7-11 move down to make room for 7-10
        $html = preg_replace_callback(
            '#(<p><strong>'.$s.')(7|8|9|10|11)\.(?=\s)#u',
            fn ($m) => $m[1].($m[2] + 4).'.',
            $html,
            -1,
            $count
        );
        if ($count !== 5) {
            $problem = "expected the 5 headings 7-11, found {$count}";

            return null;
        }

        // the new sections go before "11. Data Retention & Deletion"
        $html = preg_replace(
            '#(?=<p><strong>'.$s.'11\.\s*Data Retention)#u',
            str_replace(['\\', '$'], ['\\\\', '\\$'], $this->newSections()),
            $html,
            1,
            $count
        );
        if ($count !== 1) {
            $problem = 'the "Data Retention" heading was not found';

            return null;
        }

        // not stated publicly (also removed from /delete-account)
        $html = str_replace(
            ' (these are never deleted, and accounts used to register skilled labour cannot be deleted)',
            ' (these are never deleted)',
            $html
        );

        return $html;
    }

    private function newSections(): string
    {
        return <<<'HTML'
<p><strong>7. Advertising</strong></p><p>The iWork4Sindh app shows ads from Google AdMob. AdMob may collect:</p><p>- your device's advertising ID</p><p>- your IP address, which shows your approximate location</p><p>- how you use the app (app interactions) and diagnostic data</p><p>Google uses this data for advertising, analytics and fraud prevention. To learn more, see Google's policy: <a href="https://policies.google.com/technologies/ads">https://policies.google.com/technologies/ads</a></p><p>You can reset or delete your advertising ID at any time in your phone's Android settings.</p><p><strong>8. Crash Reports and Push Notifications (Firebase)</strong></p><p>The app uses two Google Firebase services:</p><p>- Firebase Crashlytics: if the app crashes, a crash report with diagnostic information about the app and your device is sent to Firebase, so we can find and fix the problem.</p><p>- Firebase Cloud Messaging: to send you push notifications, the app gets a device token from Firebase and sends it to our server. If you are signed in, the token is linked to your account, and it is deleted when you delete your account.</p><p><strong>9. Push Notifications</strong></p><p>We send push notifications for:</p><p>- job alerts</p><p>- reminders before the deadline of jobs you saved</p><p>- announcements</p><p>You can turn notifications off in the app or in your phone's settings.</p><p><strong>10. Location</strong></p><p>You can set your location on a map in your profile. We store this location and use it to show you jobs near you.</p>
HTML;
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
