@extends('frontend.layouts.native')
@section('title', __('dashboard'))

@section('main')
    <x-iw.dash role="company" :title="__('hello').', '.ucfirst(auth()->user()->name)" :sub="__('here_is_your_daily_activities_career_opportunities')">
        <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('company.job.create') }}"><i class="bi bi-plus-lg"></i>{{ __('post_a_job') }}</a></x-slot>

        <div class="kpis kpis--3">
            <x-iw.kpi icon="bi-briefcase" :value="$openJobCount" :label="__('open_job')" :href="route('company.myjob', ['status' => 'active'])" />
            <x-iw.kpi icon="bi-person-check" :value="$savedCandidates" :label="__('saved_candidate')" :href="route('company.bookmark')" green />
            <x-iw.kpi icon="bi-hourglass-split" :value="$pendingJobCount" :label="__('pending_jobs')" :href="route('company.myjob', ['status' => 'pending'])" />
        </div>

        <div class="card mb-6">
            <div class="row-between mb-4"><h2 class="card-title mb-0">{{ __('Pricing Plan - Feature Remaining') }}</h2><a class="btn btn-soft btn-sm" href="{{ route('website.plan') }}">{{ __('Upgrade Plan') }} <i class="bi bi-arrow-right"></i></a></div>
            <div class="overview overview--4">
                @foreach ([
                    ['bi-check2-all', __('active_jobs'), $userplan->job_limit],
                    ['bi-lightning-charge', __('highlight_jobs'), $userplan->highlight_job_limit],
                    ['bi-star', __('featured_jobs'), $userplan->featured_job_limit],
                    ['bi-people', __('profile_view'), $userplan->candidate_cv_view_limitation == 'limited' ? $userplan->candidate_cv_view_limit : __('unlimited')],
                ] as [$icon, $label, $value])
                    <div class="overview__item"><i class="bi {{ $icon }}"></i><div><small>{{ $label }}</small><strong>{{ $value }}</strong></div></div>
                @endforeach
            </div>
        </div>

        <div class="card card--flush card--menus">
            <div class="card__head"><h2>{{ __('recent_jobs') }}</h2><a class="link-arrow" href="{{ route('company.myjob') }}">{{ __('view_all') }} <i class="bi bi-arrow-right"></i></a></div>
            @if ($recentJobs->count())
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>{{ __('job') }}</th><th>{{ __('status') }}</th><th>{{ __('applications') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($recentJobs as $job)
                            <tr>
                                <td><div class="t-title"><div><a href="{{ route('website.job.details', $job->slug) }}"><strong>{{ $job->title }}</strong></a><span>{{ $job->job_type?->name }} · {{ $job->days_remaining }} {{ __('remaining') }}</span></div></div></td>
                                <td>
                                    @if ($job->status == 'active')<span class="badge badge-green">{{ __('active') }}</span>
                                    @elseif ($job->status == 'pending')<span class="badge badge-warning">{{ __('pending') }}</span>
                                    @else<span class="badge badge-danger">{{ __('job_expire') }}</span>@endif
                                </td>
                                <td class="nowrap"><strong>{{ $job->applied_jobs_count }}</strong> {{ __('applications') }}</td>
                                <td><div class="row">
                                    <a class="btn btn-soft btn-sm" href="{{ route('company.job.application', ['job' => $job->id]) }}">{{ __('view_applications') }}</a>
                                    <details class="more">
                                        <summary class="btn btn-outline btn-sm btn-icon" aria-label="{{ __('action') }}"><i class="bi bi-three-dots-vertical"></i></summary>
                                        <div class="more__list">
                                            <a href="{{ route('company.promote', $job->slug) }}"><i class="bi bi-megaphone"></i>{{ __('Promote Job') }}</a>
                                            <a href="{{ route('website.job.details', $job->slug) }}"><i class="bi bi-eye"></i>{{ __('view_details') }}</a>
                                            <form method="POST" action="{{ route('company.job.make.expire', $job->id) }}">@csrf<button type="submit"><i class="bi bi-x-circle"></i>{{ __('make_it_expire') }}</button></form>
                                        </div>
                                    </details>
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @else
                <x-iw.empty icon="bi-briefcase"><a class="btn btn-primary btn-sm" href="{{ route('company.job.create') }}">{{ __('post_a_job') }}</a></x-iw.empty>
            @endif
        </div>
    </x-iw.dash>
@endsection
