@extends('frontend.layouts.native')
@section('title', __('dashboard'))

@php
    $saved = $candidate->bookmarkJobs()->with('company.user', 'job_type')->withCount(['bookmarkJobs as bookmarked' => fn ($q) => $q->where('candidate_id', $candidate->id)])->latest('bookmark_candidate_job.created_at')->take(3)->get();
@endphp

@section('main')
    <x-iw.dash role="candidate" :title="__('hello').', '.auth()->user()->name" :sub="__('here_is_your_daily_activities_career_opportunities')">
        <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('website.job') }}"><i class="bi bi-search"></i>{{ __('browse_jobs') }}</a></x-slot>

        <div class="kpis kpis--3">
            <x-iw.kpi icon="bi-briefcase" :value="$appliedJobs" :label="__('job_applied')" :href="route('candidate.appliedjob')" />
            <x-iw.kpi icon="bi-bookmark" :value="$favoriteJobs" :label="__('favorite_jobs')" :href="route('candidate.bookmark')" />
            <x-iw.kpi icon="bi-bell" :value="$notifications" :label="__('job_alert')" :href="route('candidate.job.alerts')" green />
        </div>

        @if ($candidate->profile_complete != 0)
            <div class="card mb-6">
                <div class="row-between">
                    <div><h2 class="card-title mb-0">{{ __('profile_in_title') }}</h2><p class="text-muted mb-0">{{ __('profile_in_description') }}</p></div>
                    <a class="btn btn-soft btn-sm" href="{{ route('candidate.setting') }}">{{ __('edit_profile') }} <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        @endif

        <div class="card card--flush mb-6">
            <div class="card__head"><h2>{{ __('recently_applied') }}</h2><a class="link-arrow" href="{{ route('candidate.appliedjob') }}">{{ __('view_all') }} <i class="bi bi-arrow-right"></i></a></div>
            @if ($jobs->count())
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>{{ __('job') }}</th><th>{{ __('job_type') }}</th><th>{{ __('date_applied') }}</th><th>{{ __('status') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($jobs as $job)
                            <tr>
                                <td><div class="t-title">
                                    <span class="avatar">@if ($job->company)<img src="{{ $job->company->logo_url }}" alt="">@else<i class="bi bi-briefcase"></i>@endif</span>
                                    <div><a href="{{ route('website.job.details', $job->slug) }}"><strong>{{ $job->title }}</strong></a><span>{{ $job->company?->user?->name }} · {{ $job->country }} · <x-iw.salary :job="$job" /></span></div>
                                </div></td>
                                <td>@if ($job->job_type)<span class="badge">{{ $job->job_type->name }}</span>@endif</td>
                                <td class="nowrap">{{ \Carbon\Carbon::parse($job->pivot->created_at)->format('d M Y') }}</td>
                                <td>@if ($job->deadline_active)<span class="badge badge-green">{{ __('active') }}</span>@else<span class="badge badge-danger">{{ __('expired') }}</span>@endif</td>
                                <td><a class="btn btn-soft btn-sm" href="{{ route('website.job.details', $job->slug) }}">{{ __('view_details') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @else
                <x-iw.empty icon="bi-briefcase" :title="__('You have not applied to any job yet')"><a class="btn btn-primary btn-sm" href="{{ route('website.job') }}">{{ __('browse_job') }}</a></x-iw.empty>
            @endif
        </div>

        @if ($saved->isNotEmpty())
            <div class="card card--flush">
                <div class="card__head"><h2>{{ __('favorite_jobs') }}</h2><a class="link-arrow" href="{{ route('candidate.bookmark') }}">{{ __('view_all') }} <i class="bi bi-arrow-right"></i></a></div>
                <div class="stack dash-saved">@foreach ($saved as $job)<x-iw.job-row :job="$job" />@endforeach</div>
            </div>
        @endif
    </x-iw.dash>
@endsection
