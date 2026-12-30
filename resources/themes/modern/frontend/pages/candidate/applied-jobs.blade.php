@extends('frontend.layouts.native')
@section('title', __('applied_jobs'))

@section('main')
    <x-iw.dash role="candidate" :title="__('applied_jobs').' ('.$appliedJobs->total().')'">
        <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('website.job') }}"><i class="bi bi-search"></i>{{ __('browse_jobs') }}</a></x-slot>

        @if ($appliedJobs->count())
            <div class="accordion">
                @foreach ($appliedJobs as $job)
                    <details class="acc acc--job" name="applied">
                        <summary>
                            <span class="t-title">
                                <span class="avatar">@if ($job->company)<img src="{{ $job->company->logo_url }}" alt="">@else<i class="bi bi-briefcase"></i>@endif</span>
                                <span>
                                    <strong>{{ $job->title }}</strong>
                                    <small>{{ collect([$job->company?->user?->name, $job->country])->filter()->implode(' · ') }} · <x-iw.salary :job="$job" /></small>
                                    <small>{{ __('date_applied') }}: {{ \Carbon\Carbon::parse($job->pivot->created_at)->format('d M Y') }}</small>
                                </span>
                            </span>
                            <span class="acc__tags">
                                @if ($job->job_type)<span class="badge">{{ $job->job_type->name }}</span>@endif
                                <span class="badge badge-gray">{{ $job->application_status }}</span>
                                @if ($job->deadline_active)<span class="badge badge-green">{{ __('active') }}</span>@else<span class="badge badge-danger">{{ __('expired') }}</span>@endif
                            </span>
                        </summary>
                        <div class="acc__body split split--top">
                            <div>
                                <h3 class="card-title tag-title">{{ __('cover_letter') }}</h3>
                                <div class="prose">{!! $job->cover_letter !!}</div>
                            </div>
                            <div class="stack">
                                <div><h3 class="card-title tag-title">{{ __('candidate_hiring_stage') }}</h3><span class="badge">{{ $job->application_status }}</span></div>
                                @if ($job->cv_file)
                                    <a class="btn btn-outline btn-sm" href="{{ asset($job->cv_file) }}" download="{{ basename($job->cv_file) }}"><i class="bi bi-file-earmark-pdf"></i>{{ $job->cv_name }} <i class="bi bi-download"></i></a>
                                @endif
                                <a class="btn btn-soft btn-sm" href="{{ route('website.job.details', $job->slug) }}" target="_blank" rel="noopener">{{ __('job_details') }} <i class="bi bi-box-arrow-up-right"></i></a>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
            {{ $appliedJobs->links('vendor.pagination.frontend') }}
        @else
            <div class="card"><x-iw.empty icon="bi-briefcase" :title="__('You have not applied to any job yet')"><a class="btn btn-primary btn-sm" href="{{ route('website.job') }}">{{ __('browse_job') }}</a></x-iw.empty></div>
        @endif
    </x-iw.dash>
@endsection
