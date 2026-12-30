@extends('frontend.layouts.native')
@section('title', __('favorite_jobs'))

@section('main')
    <x-iw.dash role="candidate" :title="__('favorite_jobs').' ('.$jobs->total().')'">
        <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('website.job') }}"><i class="bi bi-search"></i>{{ __('browse_jobs') }}</a></x-slot>

        @if ($jobs->count())
            <div class="job-list">
                @foreach ($jobs as $job)
                    <x-iw.job-row :job="$job">
                        <a class="btn btn-outline btn-sm btn-icon is-saved" href="{{ route('website.job.bookmark', $job->slug) }}" data-busy-click aria-label="{{ __('Remove from saved jobs') }}"><i class="bi bi-bookmark-fill"></i></a>
                        @if ($job->can_apply)
                            @if (! $job->deadline_active)
                                <button type="button" class="btn btn-outline btn-sm" disabled>{{ __('deadline_expired') }}</button>
                            @elseif ($job->applied)
                                <button type="button" class="btn btn-green btn-sm" disabled>{{ __('already_applied') }}</button>
                            @else
                                {{-- opens the job with its apply form, which also has the employer's questions --}}
                                <a class="btn btn-primary btn-sm" href="{{ route('website.job.details', [$job->slug, 'apply' => 1]) }}">{{ __('apply_now') }} <i class="bi bi-arrow-right"></i></a>
                            @endif
                        @elseif ($job->apply_on == 'custom_url')
                            <a class="btn btn-soft btn-sm" href="{{ $job->apply_url }}" target="_blank" rel="noopener">{{ __('apply_now') }} <i class="bi bi-box-arrow-up-right"></i></a>
                        @else
                            <a class="btn btn-soft btn-sm" href="mailto:{{ $job->apply_email }}">{{ __('apply_now') }} <i class="bi bi-envelope"></i></a>
                        @endif
                    </x-iw.job-row>
                @endforeach
            </div>
            {{ $jobs->links('vendor.pagination.frontend') }}
        @else
            <div class="card"><x-iw.empty icon="bi-bookmark" :title="__('No saved jobs yet')" :message="__('Press the bookmark on a job to keep it here.')"><a class="btn btn-primary btn-sm" href="{{ route('website.job') }}">{{ __('browse_job') }}</a></x-iw.empty></div>
        @endif
    </x-iw.dash>
@endsection
