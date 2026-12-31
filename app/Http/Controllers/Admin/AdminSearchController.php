<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\SkilledLabour;
use App\Models\User;
use App\Support\AdminMenu;
use App\Support\PakistanId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The search in the top bar: pages of the panel, and candidates, companies,
 * jobs and skilled workers by name, email, CNIC or mobile number. Each admin
 * finds only what their permissions let them open.
 */
class AdminSearchController extends Controller
{
    private const LIMIT = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $text = Str::limit(trim((string) $request->query('q')), 80, '');
        if (mb_strlen($text) < 2) {
            return response()->json(['groups' => []]);
        }

        $groups = [
            ['title' => __('Pages'), 'items' => $this->pages($text)],
            ['title' => __('Candidates'), 'items' => userCan('candidate.view') ? $this->people($text, 'candidate') : []],
            ['title' => __('Companies'), 'items' => userCan('company.view') ? $this->people($text, 'company') : []],
            ['title' => __('jobs'), 'items' => userCan('job.view') ? $this->jobs($text) : []],
            ['title' => __('Skilled labour'), 'items' => userCan('candidate.view') ? $this->workers($text) : []],
        ];

        return response()->json(['groups' => array_values(array_filter($groups, fn ($group) => $group['items']))]);
    }

    private function pages(string $text): array
    {
        $words = preg_split('/\s+/', mb_strtolower($text));

        return collect(AdminMenu::pages())
            ->filter(function ($page) use ($words) {
                $in = mb_strtolower($page['title'].' '.$page['section'].' '.$page['words']);

                return collect($words)->every(fn ($word) => str_contains($in, $word));
            })
            // pages whose own name has the word come before those found by another word
            ->sortByDesc(fn ($page) => str_contains(mb_strtolower($page['title']), $words[0]) ? 1 : 0)
            ->take(6)
            ->map(fn ($page) => $this->row($page['title'], $page['section'], $page['url'], $page['icon']))
            ->values()->all();
    }

    private function people(string $text, string $role): array
    {
        $digits = PakistanId::digits($text);

        return User::query()
            ->where('role', $role)
            ->whereHas($role)
            ->with($role.':id,user_id')
            ->where(function ($query) use ($text, $digits) {
                $query->where('name', 'like', "%$text%")->orWhere('email', 'like', "%$text%");
                if (strlen($digits) >= 4) {
                    $query->orWhereRaw("REPLACE(REPLACE(nic, '-', ''), ' ', '') LIKE ?", ["%$digits%"])
                        ->orWhereRaw("REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', '') LIKE ?", ['%'.preg_replace('/^(0092|92|0)/', '', $digits).'%']);
                }
            })
            ->latest('id')->take(self::LIMIT)->get(['id', 'name', 'email', 'role'])
            ->map(fn ($user) => $this->row($user->name, $user->email, route($role.'.show', $user->$role->id), $role === 'company' ? 'building' : 'person'))
            ->all();
    }

    private function jobs(string $text): array
    {
        return Job::withoutEdited()
            ->with('company.user:id,name')
            ->where('title', 'like', "%$text%")
            ->latest('id')->take(self::LIMIT)->get(['id', 'title', 'company_id', 'company_name', 'status'])
            ->map(fn ($job) => $this->row($job->title, implode(', ', array_filter([$job->company?->user?->name ?? $job->company_name, __($job->status)])), route('job.show', $job->id), 'briefcase'))
            ->all();
    }

    private function workers(string $text): array
    {
        $digits = PakistanId::digits($text);

        return SkilledLabour::query()
            ->where(function ($query) use ($text, $digits) {
                $query->where('name', 'like', "%$text%");
                if (strlen($digits) >= 4) {
                    $query->orWhereRaw("REPLACE(cnic, '-', '') LIKE ?", ["%$digits%"])
                        ->orWhereRaw("REPLACE(REPLACE(phone, '-', ''), ' ', '') LIKE ?", ['%'.preg_replace('/^(0092|92|0)/', '', $digits).'%']);
                }
            })
            ->latest('id')->take(self::LIMIT)->get(['id', 'name', 'work_location'])
            ->map(fn ($worker) => $this->row($worker->name, (string) $worker->work_location, route('skilled-labour.details', $worker->id), 'tools'))
            ->all();
    }

    private function row(?string $title, ?string $note, string $url, string $icon): array
    {
        return ['title' => (string) $title, 'note' => (string) $note, 'url' => $url, 'icon' => $icon];
    }
}
