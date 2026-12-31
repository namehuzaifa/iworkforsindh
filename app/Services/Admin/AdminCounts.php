<?php

namespace App\Services\Admin;

use App\Models\Company;
use App\Models\CounselingBooking;
use App\Models\Earning;
use App\Models\Job;
use App\Models\SkilledLabour;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Modules\Contact\Entities\Contact;

/** What is waiting for an admin: the numbers in the side menu and on the dashboard. */
class AdminCounts
{
    private const CACHE = 'admin_counts';

    private const SECONDS = 20;

    /** @return array<string, int> */
    public static function all(): array
    {
        return Cache::remember(self::CACHE, self::SECONDS, fn () => array_map(
            // one missing table or column never takes the whole panel down
            fn ($count) => (int) rescue($count, 0, false),
            [
                'pending_jobs' => fn () => Job::withoutEdited()->pending()->whereNull('duplicate_of_job_id')->count(),
                'edited_jobs' => fn () => Job::edited()->count(),
                'duplicate_jobs' => fn () => Job::withoutEdited()->pending()->whereNotNull('duplicate_of_job_id')->count(),
                'company_documents' => fn () => Company::whereNull('document_verified_at')->whereHas('media')->count(),
                'workers' => fn () => SkilledLabour::where('status', 0)->where('hidden_by_owner', false)->count(),
                'counselors' => fn () => User::where('role', 'counselor')->where('status', 0)->count(),
                'disputed_bookings' => fn () => CounselingBooking::query()->displayStatus('disputed')->count(),
                'messages' => fn () => Contact::whereNull('read_at')->count(),
                'unpaid_orders' => fn () => Earning::where('payment_status', 'unpaid')->count(),
            ]
        ));
    }

    /** After an admin has dealt with something. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE);
    }
}
