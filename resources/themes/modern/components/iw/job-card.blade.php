{{-- A job in a grid. Jobs from Careerjet and Indeed have fewer details and open on their own site. --}}
@props(['job'])

@if ($job->job_provider ?? null)
    @php
        $title = $job->title ?? ($job->jobtitle ?? __('No Title'));
        $place = $job->locations ?? ($job->formattedLocationFull ?? '');
    @endphp
    <article class="jcard reveal">
        <div class="jcard__head">
            <div class="jcard__logo"><i class="bi bi-briefcase"></i></div>
            <div class="jcard__co">
                <span class="jcard__coname">{{ $job->company ?? __('No Company') }}</span>
                <span class="jcard__posted">{{ Str::headline($job->job_provider) }}</span>
            </div>
        </div>
        <h3 class="jcard__title"><a href="{{ $job->url ?? '#' }}" target="_blank" rel="noopener">{{ $title }}</a></h3>
        <dl class="jcard__info">
            <div><dt><i class="bi bi-cash-stack"></i>{{ __('salary') }}</dt><dd>{{ ($job->salary ?? null) ?: __('negotiable') }}</dd></div>
            <div><dt><i class="bi bi-geo-alt"></i>{{ __('location') }}</dt><dd>{{ $place ?: '—' }}</dd></div>
        </dl>
        <div class="jcard__foot">
            <span></span>
            <span class="jcard__apply">{{ __('apply_now') }} <i class="bi bi-box-arrow-up-right"></i></span>
        </div>
    </article>
@else
    @php
        $company = $job->company?->user?->name ?: $job->company_name;
        $paid = $job->salary_mode == 'range';
        $deadline = \Carbon\Carbon::parse($job->deadline)->startOfDay();
        $left = (int) now()->startOfDay()->diffInDays($deadline, false);
        $govt = Str::contains(Str::lower((string) $job->job_type?->name), 'gov');
    @endphp
    <article class="jcard {{ $govt ? 'jcard--govt' : '' }} {{ $job->highlight ? 'jcard--highlight' : '' }} reveal">
        <div class="jcard__head">
            <div class="jcard__logo">
                @if ($job->company)
                    <img src="{{ $job->company->logo_url }}" alt="" loading="lazy">
                @else
                    {{ Str::upper(Str::substr($company ?: $job->title, 0, 1)) }}
                @endif
            </div>
            <div class="jcard__co">
                <span class="jcard__coname">{{ $company }}</span>
                <span class="jcard__posted"><i class="bi bi-clock"></i>{{ $job->created_at?->diffForHumans() }}</span>
            </div>
            @if ($job->created_at?->gt(now()->subDay()))<span class="jcard__new">{{ __('new') }}</span>@endif
            <x-iw.save-job :job="$job" class="jcard__save" />
        </div>
        <h3 class="jcard__title"><a href="{{ route('website.job.details', $job->slug) }}">{{ $job->title }}</a></h3>
        <div class="jcard__tags"><x-iw.job-badges :job="$job" category /></div>
        <dl class="jcard__info">
            <div><dt><i class="bi bi-cash-stack"></i>{{ __('salary') }}</dt><dd class="{{ $paid ? 'is-paid' : '' }}"><x-iw.salary :job="$job" /></dd></div>
            <div><dt><i class="bi bi-geo-alt"></i>{{ __('location') }}</dt><dd title="{{ $job->exact_location }}">{{ $job->district ?: Str::before((string) $job->exact_location, ',') ?: '—' }}</dd></div>
        </dl>
        <div class="jcard__foot">
            <span class="jcard__deadline {{ $left <= 7 ? 'is-urgent' : '' }}"><i class="bi bi-hourglass-split"></i>
                @if ($left < 0) {{ __('expired') }} @elseif ($left === 0) {{ __('Closes today') }} @else {{ trans_choice('Closes in :count day|Closes in :count days', $left) }} @endif
            </span>
            <span class="jcard__apply">{{ __('apply_now') }} <i class="bi bi-arrow-right"></i></span>
        </div>
    </article>
@endif
