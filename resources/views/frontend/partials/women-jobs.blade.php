@php
    $womenJobs = $women_jobs ?? collect();
    $womenJobsCount = (int) ($women_jobs_count ?? 0);
    // The card lists remote jobs for women; the button and "View all" open
    // every job posted only for women (the women-only filter alone).
    $womenJobsUrl = route('website.job', ['is_women_only' => 1]);
    // Shown only once the picture is on the server, so a deploy without
    // the file still renders the card on its own.
    $womenJobsPhoto = 'images/women-jobs.jpg';
    $hasWomenJobsPhoto = is_file(public_path($womenJobsPhoto));
@endphp

<section class="home-women-jobs" aria-labelledby="women-jobs-title">
    <div class="container">
        <div class="women-jobs-panel">
            <div class="women-jobs-content">
                <p class="women-jobs-eyebrow">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3.5 10.5 12 3.5l8.5 7V20a1 1 0 0 1-1 1h-5v-6h-5v6h-5a1 1 0 0 1-1-1v-9.5Z" fill="currentColor" />
                    </svg>
                    {{ __('Work from home') }}
                </p>
                <h2 class="women-jobs-title" id="women-jobs-title">
                    {{ __('Remote Jobs') }}
                    <span>{{ __('for Women') }}</span>
                </h2>
                <p class="women-jobs-subtitle">{{ __('Your next workday starts at home.') }}</p>
                <p class="women-jobs-description">
                    {{ __('Find remote jobs that employers across Sindh have opened only for women. Work from home, apply online and keep track of every application from your dashboard.') }}
                </p>

                <ul class="women-jobs-benefits">
                    <li>
                        <span class="women-jobs-benefit-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1v-8.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span>{{ __('Work from home') }}</span>
                    </li>
                    <li>
                        <span class="women-jobs-benefit-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="7.5" r="3.5" stroke="currentColor" stroke-width="1.7" />
                                <path d="M5 20c.6-3.9 3.4-6 7-6s6.4 2.1 7 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </span>
                        <span>{{ __('Posted only for women') }}</span>
                    </li>
                    <li>
                        <span class="women-jobs-benefit-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M20.5 3.5 10 14M20.5 3.5 14 21l-4-7-7-4 17.5-6.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span>{{ __('Apply online') }}</span>
                    </li>
                </ul>

                <div class="women-jobs-actions">
                    <a class="women-jobs-link" href="{{ $womenJobsUrl }}">
                        <span>{{ __('Explore Jobs for Women') }}</span>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                    @if ($womenJobsCount > 0)
                        <span class="women-jobs-count">
                            <strong>{{ number_format($womenJobsCount) }}</strong>
                            {{ $womenJobsCount === 1 ? __('remote job for women') : __('remote jobs for women') }}
                        </span>
                    @endif
                </div>
            </div>

            <div @class(['women-jobs-visual', 'has-photo' => $hasWomenJobsPhoto])>
                @if ($hasWomenJobsPhoto)
                    <div class="women-jobs-photo-frame">
                        <img class="women-jobs-photo" src="{{ asset($womenJobsPhoto) }}"
                            alt="{{ __('A woman working on a laptop at home') }}"
                            width="1200" height="800" loading="lazy" decoding="async">
                    </div>
                @endif
                <div class="women-jobs-card">
                    <div class="women-jobs-card-head">
                        <span class="women-jobs-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="3" y="7" width="18" height="13" rx="2" stroke="currentColor" stroke-width="1.7" />
                                <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12a21 21 0 0 0 18 0m-9-1v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </span>
                        <div>
                            <p>{{ __('Latest remote jobs for women') }}</p>
                            <span class="women-jobs-card-note">{{ __('Work from home, only for women') }}</span>
                        </div>
                    </div>

                    @if ($womenJobs->isNotEmpty())
                        <ul class="women-jobs-list">
                            @foreach ($womenJobs as $job)
                                @php
                                    $company = $job->company?->user?->name ?: $job->company_name;
                                    $where = $job->district ?: $job->place;
                                @endphp
                                <li>
                                    <a href="{{ route('website.job.details', $job->slug) }}">
                                        @if ($job->company)
                                            <img src="{{ $job->company->logo_url }}" alt="" width="44" height="44" loading="lazy">
                                        @else
                                            <span class="women-jobs-logo" aria-hidden="true">{{ mb_strtoupper(mb_substr($company ?: $job->title, 0, 1)) }}</span>
                                        @endif
                                        <span class="women-jobs-job">
                                            <strong>{{ $job->title }}</strong>
                                            <span>{{ collect([$company, $where])->filter()->implode(' · ') }}</span>
                                        </span>
                                        @if ($job->job_type)
                                            <span class="women-jobs-type">{{ $job->job_type->name }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <a class="women-jobs-card-foot" href="{{ $womenJobsUrl }}">
                            <span>{{ __('View all jobs for women') }}</span>
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </a>
                    @else
                        <div class="women-jobs-empty">
                            <span class="women-jobs-empty-icon">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.7" />
                                    <path d="m20 20-4.2-4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                </svg>
                            </span>
                            <div class="women-jobs-empty-text">
                                <p>{{ __('No remote jobs for women right now') }}</p>
                                <span class="women-jobs-empty-note">{{ __('New remote jobs for women will appear here as employers post them.') }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="women-jobs-chip" aria-hidden="true">
                    <span class="women-jobs-chip-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M12 3 5 6v5c0 4.4 3 8.3 7 9.5 4-1.2 7-5.1 7-9.5V6l-7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                            <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <span>{{ __('Only for women') }}</span>
                </div>
            </div>
        </div>
    </div>
</section>
