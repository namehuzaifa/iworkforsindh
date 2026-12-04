<?php

namespace App\Services;

use App\Models\CandidateCvView;
use App\Models\Courses;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes a candidate or employer account and the data that
 * belongs to it. The website settings, the app API and the admin panel all
 * call this, so every route deletes the same things; the public page at
 * /delete-account describes exactly this.
 *
 * Most rows go through the database's cascading foreign keys when the user
 * row is deleted. This class removes the rest first: rows whose foreign key
 * would block the delete, rows linked without a foreign key, and the files
 * the account uploaded.
 */
class AccountDeletionService
{
    public const BLOCKED = 'This account has skilled labour registrations, so it cannot be deleted.';

    /**
     * Skilled labour data must never be deleted. Riders register it, and the
     * user row's foreign key would cascade to it, so their accounts (and any
     * other account that owns skilled labour records) are never deleted.
     */
    public function canDelete(User $user): bool
    {
        return $user->role !== 'rider' && ! $user->skilledLabors()->exists();
    }

    public function delete(User $user): void
    {
        if (! $this->canDelete($user)) {
            throw new \RuntimeException(self::BLOCKED);
        }

        $files = [];

        DB::transaction(function () use ($user, &$files) {
            $files[] = $user->getRawOriginal('image');

            if ($candidate = $user->candidate()->first()) {
                $files[] = $candidate->getRawOriginal('photo');
                $files[] = $candidate->getRawOriginal('cv');
                array_push($files, ...$candidate->resumes()->pluck('file')->all());

                // no cascade on this foreign key
                CandidateCvView::where('candidate_id', $candidate->id)->delete();
            }

            if ($company = $user->company()->first()) {
                $files[] = $company->getRawOriginal('logo');
                $files[] = $company->getRawOriginal('banner');

                // verification documents; deleting a media item removes its file
                $company->media()->get()->each->delete();

                // no cascade on these foreign keys
                CandidateCvView::where('company_id', $company->id)->delete();
                DB::table('company_questions')->where('company_id', $company->id)->delete();

                // as the website always did, not left to the cascade alone:
                // the company's jobs (with their applications) and bookmarks
                DB::table('jobs')->where('company_id', $company->id)->delete();
                DB::table('company_bookmark_categories')->where('company_id', $company->id)->delete();
                DB::table('bookmark_company')->where('company_id', $company->id)->delete();
                DB::table('bookmark_candidate_company')->where('company_id', $company->id)->delete();
            }

            // linked without a foreign key
            Courses::where('user_id', $user->id)->delete();
            $user->notifications()->delete();
            $user->tokens()->delete();

            // the rest (profile, CVs, applications, bookmarks, alerts, jobs,
            // plans, messages, counselling records, ...) is removed by the
            // cascading foreign keys. Issued certificates stay (user_id
            // becomes null) so they can still be verified.
            $user->delete();
        });

        foreach (array_unique(array_filter($files)) as $path) {
            $this->deleteUpload($path);
        }
    }

    /**
     * Delete one uploaded file. Only paths inside public/uploads are touched,
     * so the shared default images (backend/image/default.png) never are.
     */
    private function deleteUpload(string $path): void
    {
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#^https?://[^/]+/#', '', $path);
        $path = ltrim($path, '/');

        if (! str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
            return;
        }

        $full = public_path($path);

        if (is_file($full)) {
            @unlink($full);
        }
    }
}
