@extends('frontend.layouts.native')

@php
    $employer = $job->company?->user;
    $company = $employer?->name ?: $job->company_name;
    $candidate = auth('user')->user()?->role === 'candidate';
    $deadline = \Carbon\Carbon::parse($job->deadline);
    $byForm = $job->can_apply || $job->apply_email; // apply here; otherwise on the employer's own page
    $open = $job->status != 'expired' && (! $byForm || $job->deadline_active);
    $canSend = $open && $byForm && $candidate && ! $job->applied;
    $place = $job->is_remote ? __('worldwide') : ($job->exact_location ?: $job->full_address);
    $overview = array_filter([
        ['bi-calendar-check', __('job_posted'), $job->created_at?->diffForHumans()],
        $job->deadline_active ? ['bi-hourglass-split', __('job_expire'), $deadline->diffForHumans()] : null,
        ['bi-briefcase', __('job_type'), $job->job_type?->name],
        ['bi-person-workspace', __('job_role'), $job->role?->name],
        $job->education ? ['bi-mortarboard', __('education'), $job->education->name] : null,
        $job->experience ? ['bi-bar-chart', __('experience'), $job->experience->name] : null,
        $job->vacancies ? ['bi-people', __('vacancies'), $job->vacancies] : null,
        $job->min_age ? ['bi-person-check', __('Age requirement'), $job->max_age ? $job->min_age.' – '.$job->max_age.' '.__('Years') : $job->min_age.'+ '.__('Years')] : null,
    ], fn ($item) => $item && filled($item[2]));
    $adsRight = advertisement_status('job_detailpage_right_ad') ? 'job_detailpage_ad' : null;
    $shareUrl = url()->current();
@endphp

@section('title', $job->title)
@section('description', strip_tags($job->description))
@section('og:image', $job->company?->logo_url)
@section('ld-data') @include('frontend.pages.partials.job-ld-data') @endsection
@section('body-class', 'has-mobile-apply')

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="__('job_details')" :links="[[__('find_job'), route('website.job')]]" />

            @if ($job->status == 'pending')
                <div class="alert-card alert-card--warning mb-6" role="alert"><i class="bi bi-hourglass-split"></i>
                    {{ $job->waiting_for_edit_approval ? __('your_corrections_are_pending_please_wait_for_admin_approved_to_modify_your_changes') : __('this_job_is_now_pending_please_wait_for_admin_approval') }}
                </div>
            @endif

            <div class="job-hero">
                @if ($employer)
                    <a class="avatar avatar-lg" href="{{ route('website.employe.details', $employer->username) }}"><img src="{{ $job->company->logo_url }}" alt="{{ $company }}"></a>
                @else
                    <span class="avatar avatar-lg"><i class="bi bi-briefcase"></i></span>
                @endif
                <div class="job-hero__info">
                    <h1>{{ $job->title }}</h1>
                    <div class="job-hero__meta">
                        @if ($company)<span><i class="bi bi-building"></i>@if ($employer)<a href="{{ route('website.employe.details', $employer->username) }}">{{ $company }}</a>@else{{ $company }}@endif</span>@endif
                        @if ($place)<span><i class="bi bi-geo-alt"></i>{{ $place }}</span>@endif
                        <span><i class="bi bi-clock"></i>{{ $job->created_at?->diffForHumans() }}</span>
                        <span class="job-card__tags"><x-iw.job-badges :job="$job" /></span>
                    </div>
                </div>
                <div>
                    <div class="job-hero__actions">
                        <x-iw.save-job :job="$job" class="btn btn-outline btn-icon btn-lg" />
                        @include('frontend.pages.partials.job-apply-button', ['size' => 'btn-lg'])
                    </div>
                    @if ($open)
                        <div class="job-hero__expire"><i class="bi bi-hourglass-split"></i> {{ __('job_expire') }} {{ $deadline->diffForHumans() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <x-iw.ad page="job_detailpage_ad" code="job_detailpage_fat_ad_header_section" />

    <section class="section--sm">
        <div class="container detail">
            <div class="stack">
                <div class="highlights">
                    <div>
                        <span class="icon-box icon-box--green"><i class="bi bi-cash-stack"></i></span>
                        <div><small>{{ __('salary') }}</small>
                            <strong>@if ($job->salary_mode == 'range'){{ getFormattedNumber($job->min_salary) }} – {{ getFormattedNumber($job->max_salary) }} {{ currentCurrencyCode() }}@else{{ $job->custom_salary }}@endif</strong>
                            <span class="sub">{{ $job->salary_type?->name }} {{ __('based') }}</span></div>
                    </div>
                    <div>
                        <span class="icon-box"><i class="bi {{ $job->is_remote ? 'bi-house-door' : 'bi-geo-alt' }}"></i></span>
                        <div><small>{{ $job->is_remote ? __('remote_job') : __('location') }}</small><strong>{{ $place }}</strong></div>
                    </div>
                </div>

                <article class="card prose">{!! $job->description !!}</article>

                @if (count($job->benefits))
                    <div class="card">
                        <h2 class="card-title tag-title">{{ __('job_benefits') }}</h2>
                        <div class="skill-tags">@foreach ($job->benefits as $benefit)<span class="badge badge-green">{{ Str::ucfirst($benefit->name) }}</span>@endforeach</div>
                    </div>
                @endif

                <div class="card">
                    @if (count($job->tags))
                        <h2 class="card-title tag-title">{{ __('job_tags') }}</h2>
                        <div class="skill-tags mb-6">@foreach ($job->tags as $tag)<a class="chip" href="{{ route('website.job', ['tag' => $tag->name]) }}">{{ Str::ucfirst($tag->name) }}</a>@endforeach</div>
                    @endif
                    <h2 class="card-title tag-title">{{ __('share_this_job') }}</h2>
                    <div class="share">
                        @foreach (['facebook' => 'facebook', 'whatsapp' => 'whatsapp', 'linkedin' => 'linkedin', 'twitter' => 'twitter-x', 'telegram' => 'telegram', 'pinterest' => 'pinterest', 'skype' => 'skype', 'mail' => 'envelope'] as $network => $icon)
                            <a href="{{ socialMediaShareLinks($shareUrl, $network) }}" target="_blank" rel="noopener" data-share aria-label="{{ __('Share on') }} {{ ucfirst($network) }}"><i class="bi bi-{{ $icon }}"></i></a>
                        @endforeach
                        <button type="button" data-copy="{{ $shareUrl }}" aria-label="{{ __('Copy link') }}"><i class="bi bi-link-45deg"></i></button>
                    </div>
                </div>
            </div>

            <aside class="detail__aside">
                @if ($adsRight)<x-iw.ad :page="$adsRight" code="job_detailpage_fat_ad_before_salary_section" />@endif
                <div class="card">
                    <h2 class="card-title">{{ __('job_overview') }}</h2>
                    <div class="overview">
                        @foreach ($overview as [$icon, $label, $value])
                            <div class="overview__item"><i class="bi {{ $icon }}"></i><div><small>{{ $label }}</small><strong>{{ $value }}</strong></div></div>
                        @endforeach
                    </div>
                </div>
                @if ($adsRight)<x-iw.ad :page="$adsRight" code="job_detailpage_fat_ad_after_jobbenefits_section" />@endif
                @if ($employer)
                    <div class="card">
                        <div class="company-card__head">
                            <div class="avatar"><img src="{{ $job->company->logo_url }}" alt=""></div>
                            <div><h3 class="company-name">{{ $company }}</h3>@if ($job->company->industry?->name)<span class="company-card__loc"><i class="bi bi-briefcase"></i>{{ $job->company->industry->name }}</span>@endif</div>
                        </div>
                        <a class="btn btn-soft btn-block btn-sm company-link" href="{{ route('website.employe.details', $employer->username) }}">{{ __('View company profile') }} <i class="bi bi-arrow-right"></i></a>
                    </div>
                @endif
                @if ($adsRight)<x-iw.ad :page="$adsRight" code="job_detailpage_fat_ad_after_share_section" />@endif
            </aside>
        </div>
    </section>

    @if (count($related_jobs))
        <section class="section section--muted">
            <div class="container">
                <div class="section-head">
                    <div><div class="eyebrow">{{ __('You may also like') }}</div><h2>{{ __('related_jobs') }}</h2></div>
                    <a class="btn btn-outline btn-sm" href="{{ route('website.job') }}">{{ __('View all jobs') }} <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="grid grid-3">@foreach ($related_jobs as $related)<x-iw.job-card :job="$related" />@endforeach</div>
            </div>
        </section>
    @endif

    <div class="mobile-apply">
        <x-iw.save-job :job="$job" class="btn btn-outline btn-icon" />
        @include('frontend.pages.partials.job-apply-button', ['size' => ''])
    </div>

    @if ($canSend) @include('frontend.pages.partials.job-apply-modal') @endif
@endsection

@section('script')
    <script>
        document.addEventListener('click', function(e) {
            var share = e.target.closest('[data-share]');
            if (share && !share.href.startsWith('mailto')) {
                e.preventDefault();
                var w = 600, h = 400;
                window.open(share.href, 'popup', 'width=' + w + ',height=' + h + ',left=' + ((innerWidth - w) / 2 + screenX) + ',top=' + ((innerHeight - h) / 2 + screenY));
            }
            var copy = e.target.closest('[data-copy]');
            if (copy) {
                var done = function() { toastr.success(@js(__('Link copied'))); };
                if (navigator.clipboard) return navigator.clipboard.writeText(copy.dataset.copy).then(done);
                var area = document.createElement('textarea');
                area.value = copy.dataset.copy;
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
                done();
            }
        });
    </script>
@endsection
