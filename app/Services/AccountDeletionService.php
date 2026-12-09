<?php

namespace App\Services;

use App\Models\CandidateCvView;
use App\Models\CounselingBooking;
use App\Models\CounselingReview;
use App\Models\CounselingSchedule;
use App\Models\CounselingSession;
use App\Models\CounselorInvitation;
use App\Models\Courses;
use App\Models\SkilledLabour;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes a candidate, employer or counselor account and the data that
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
    public const BLOCKED = 'This account is used to register skilled labour, so it cannot be deleted.';

    /**
     * Skilled labour registered by riders must never be deleted, and the
     * user row's foreign key would cascade to it, so rider accounts are
     * never deleted. A candidate who listed themself as skilled labour can
     * delete their account; their own listing is deleted with it.
     */
    public function canDelete(User $user): bool
    {
        return $user->role !== 'rider';
    }

    public function delete(User $user): void
    {
        if (! $this->canDelete($user)) {
            throw new \RuntimeException(self::BLOCKED);
        }

        $files = [];
        $labourFiles = [];

        DB::transaction(function () use ($user, &$files, &$labourFiles) {
            $files[] = $user->getRawOriginal('image');

            // the candidate's own skilled labour listing (riders never get here)
            foreach (SkilledLabour::where('user_id', $user->id)->get() as $labor) {
                array_push($labourFiles, ...$labor->uploadedFiles());
                $labor->delete();
            }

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

            if ($counselor = $user->counselor()->first()) {
                $files[] = $counselor->getRawOriginal('photo');

                // the counselor's sessions with their time slots, bookings and
                // reviews; deleted here rather than left to the foreign keys,
                // which a database may not have
                $sessionIds = CounselingSession::where('counselor_id', $counselor->id)->pluck('id');
                CounselingReview::whereIn('counseling_session_id', $sessionIds)->delete();
                CounselingBooking::whereIn('counseling_session_id', $sessionIds)->delete();
                CounselingSchedule::whereIn('counseling_session_id', $sessionIds)->delete();
                CounselingSession::whereIn('id', $sessionIds)->delete();
                $counselor->delete();
            }

            // linked without a foreign key
            CounselorInvitation::where('user_id', $user->id)->delete();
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

        foreach (array_unique($labourFiles) as $path) {
            SkilledLabour::deleteUnusedFile($path);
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
