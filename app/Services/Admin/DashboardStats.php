<?php

namespace App\Services\Admin;

use App\Models\AppliedJob;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\CounselingBooking;
use App\Models\Courses;
use App\Models\Job;
use App\Models\SkilledLabour;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The live numbers of the admin dashboard. The database counts them (no
 * records are loaded), and they are kept for five minutes, because the tables
 * are large and every admin opens this page first.
 */
class DashboardStats
{
    private const CACHE = 'admin_dashboard_stats';

    private const SECONDS = 300;

    private const MONTHS = 12;

    private const DISTRICTS = 8;

    public static function all(): array
    {
        return Cache::remember(self::CACHE, self::SECONDS, fn () => self::count());
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE);
        AdminCounts::forget();
    }

    private static function count(): array
    {
        $jobs = Job::withoutEdited()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $week = now()->subDays(7);

        return [
            'at' => now(),
            'candidates' => Candidate::count(),
            'companies' => Company::count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'workers' => SkilledLabour::count(),
            'courses' => Courses::where('is_active', 1)->count(),
            'applications' => AppliedJob::count(),
            'bookings' => CounselingBooking::count(),
            'jobs' => [
                'active' => (int) ($jobs['active'] ?? 0),
                'pending' => (int) ($jobs['pending'] ?? 0),
                'expired' => (int) ($jobs['expired'] ?? 0),
                'all' => (int) $jobs->sum(),
            ],
            'week' => [
                'candidates' => User::where('role', 'candidate')->where('created_at', '>=', $week)->count(),
                'companies' => User::where('role', 'company')->where('created_at', '>=', $week)->count(),
                'jobs' => Job::withoutEdited()->where('created_at', '>=', $week)->count(),
                'applications' => AppliedJob::where('created_at', '>=', $week)->count(),
            ],
            'months' => self::months(),
            'candidate_districts' => self::districts(Candidate::query()),
            'job_districts' => self::districts(Job::withoutEdited()->openPosition()),
        ];
    }

    /** New candidates, companies, jobs and applications in each of the last twelve months. */
    private static function months(): array
    {
        $from = now()->startOfMonth()->subMonths(self::MONTHS - 1);
        $keys = collect(range(0, self::MONTHS - 1))->map(fn ($i) => $from->copy()->addMonths($i));
        $perMonth = function ($query) use ($from, $keys) {
            $found = $query->where('created_at', '>=', $from)
                ->selectRaw('substr(created_at, 1, 7) as month, count(*) as total')
                ->groupByRaw('substr(created_at, 1, 7)')
                ->pluck('total', 'month');

            return $keys->map(fn ($month) => (int) ($found[$month->format('Y-m')] ?? 0))->all();
        };

        return [
            'labels' => $keys->map(fn ($month) => $month->format('M Y'))->all(),
            'candidates' => $perMonth(User::where('role', 'candidate')->toBase()),
            'companies' => $perMonth(User::where('role', 'company')->toBase()),
            'jobs' => $perMonth(Job::withoutEdited()->toBase()),
            'applications' => $perMonth(AppliedJob::query()->toBase()),
        ];
    }

    /** The districts with the most records, and how many records name none. */
    private static function districts($query): array
    {
        $found = $query->toBase()->selectRaw("coalesce(district, '') as district, count(*) as total")
            ->groupByRaw("coalesce(district, '')")
            ->orderByDesc('total')
            ->get();
        [$named, $none] = $found->partition(fn ($row) => trim($row->district) !== '');

        return [
            'top' => $named->take(self::DISTRICTS)->map(fn ($row) => ['name' => $row->district, 'total' => (int) $row->total])->values()->all(),
            'more' => max(0, $named->count() - self::DISTRICTS),
            'none' => (int) $none->sum('total'),
        ];
    }
}
