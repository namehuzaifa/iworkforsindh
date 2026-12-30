{{-- A job in a list. $slot replaces the buttons on the right. Jobs from Careerjet and Indeed open on their own site. --}}
@props(['job'])
@php
    $external = $job->job_provider ?? null;
    $company = $external ? ($job->company ?? __('No Company')) : ($job->company?->user?->name ?: $job->company_name);
    $title = $external ? ($job->title ?? ($job->jobtitle ?? __('No Title'))) : $job->title;
    $place = $external ? ($job->locations ?? ($job->formattedLocationFull ?? '')) : ($job->exact_location ?: $job->country);
    $url = $external ? ($job->url ?? '#') : route('website.job.details', $job->slug);
@endphp

<div class="card card-hover job-row">
    <div class="avatar">@if (! $external && $job->company)<img src="{{ $job->company->logo_url }}" alt="" loading="lazy">@else<i class="bi bi-briefcase"></i>@endif</div>
    <a class="job-row__body" href="{{ $url }}" @if ($external) target="_blank" rel="noopener" @endif>
        <div class="job-row__title"><h3 class="job-card__title">{{ $title }}</h3>@if ($external)<span class="badge badge-gray">{{ Str::headline($external) }}</span>@else<x-iw.job-badges :job="$job" />@endif</div>
        <div class="job-card__meta">
            @if ($company)<span><i class="bi bi-building"></i>{{ $company }}</span>@endif
            @if ($place)<span><i class="bi bi-geo-alt"></i>{{ $place }}</span>@endif
            <span><i class="bi bi-cash-stack"></i>@if ($external){{ ($job->salary ?? null) ?: __('negotiable') }}@else<x-iw.salary :job="$job" />@endif</span>
            @unless ($external)<span><i class="bi bi-calendar-event"></i>{{ __('deadline') }} {{ \Carbon\Carbon::parse($job->deadline)->format('d M Y') }}</span>@endunless
        </div>
    </a>
    <div class="job-row__actions">
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @elseif ($external)
            <a class="btn btn-soft btn-sm" href="{{ $url }}" target="_blank" rel="noopener">{{ __('apply_now') }} <i class="bi bi-box-arrow-up-right"></i></a>
        @else
            <x-iw.save-job :job="$job" class="btn btn-outline btn-sm btn-icon" />
            <a class="btn btn-soft btn-sm" href="{{ $url }}">{{ __('apply_now') }} <i class="bi bi-arrow-right"></i></a>
        @endif
    </div>
</div>
