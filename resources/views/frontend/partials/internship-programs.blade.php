<section class="home-internships" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="internship-panel">
            <div class="internship-content">
                <p class="internship-eyebrow">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m12 3 2.4 5.6L20 11l-5.6 2.4L12 19l-2.4-5.6L4 11l5.6-2.4L12 3Z" fill="currentColor" />
                        <path d="m20 17 .9 2.1L23 20l-2.1.9L20 23l-.9-2.1L17 20l2.1-.9L20 17Z" fill="currentColor" />
                    </svg>
                    {{ __('Your career starts here') }}
                </p>
                <h2 class="internship-title" id="{{ $headingId }}">
                    {{ __('Internship') }}
                    <span>{{ __('Programs') }}</span>
                </h2>
                <p class="internship-subtitle">{{ __('Small steps today. Big possibilities tomorrow.') }}</p>
                <p class="internship-description">
                    {{ __('Turn your ambition into real experience. Explore internship opportunities, build practical skills, and take your first step towards the future you want.') }}
                </p>

                <ul class="internship-benefits">
                    <li>
                        <span class="internship-benefit-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H12v17H6.5A2.5 2.5 0 0 1 4 17.5v-12ZM20 5.5A2.5 2.5 0 0 0 17.5 3H12v17h5.5a2.5 2.5 0 0 0 2.5-2.5v-12Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M7 7h2m6 0h2M7 11h2m6 0h2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </span>
                        <span>{{ __('Practical skills') }}</span>
                    </li>
                    <li>
                        <span class="internship-benefit-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="3" y="7" width="18" height="13" rx="2" stroke="currentColor" stroke-width="1.7" />
                                <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12a21 21 0 0 0 18 0m-9-1v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </span>
                        <span>{{ __('Workplace exposure') }}</span>
                    </li>
                    <li>
                        <span class="internship-benefit-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M4 19V5m0 14h16M8 14l4-4 3 2 5-6m-5 0h5v5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span>{{ __('Career growth') }}</span>
                    </li>
                </ul>

                <div class="internship-actions">
                    <a class="internship-link" href="{{ route('website.job', ['is_internship' => 1]) }}">
                        <span>{{ __('Explore Internships') }}</span>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                    <span class="internship-audience">{{ __('For students & fresh graduates') }}</span>
                </div>
            </div>

            <div class="internship-visual">
                <svg class="internship-spark" viewBox="0 0 48 48" aria-hidden="true">
                    <path d="m24 0 6.4 17.6L48 24l-17.6 6.4L24 48l-6.4-17.6L0 24l17.6-6.4L24 0Z" fill="currentColor" />
                </svg>
                <div class="internship-image-frame">
                    <img class="internship-photo"
                        src="{{ asset('images/internship-programs.png') }}"
                        alt="{{ __('Three young professionals working together on a laptop') }}"
                        width="1536" height="1024" loading="lazy" decoding="async">
                </div>
                <div class="internship-photo-label">
                    <span class="internship-label-icon">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="m3 9 9-5 9 5-9 5-9-5Zm4 3v5c3 2.5 7 2.5 10 0v-5M21 9v7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <span>{{ __('Learn. Connect. Grow.') }}</span>
                </div>
                <div class="internship-photo-caption">
                    <span class="internship-caption-icon">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 3v4m0 10v4M3 12h4m10 0h4M5.6 5.6l2.8 2.8m7.2 7.2 2.8 2.8m0-12.8-2.8 2.8m-7.2 7.2-2.8 2.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.7" />
                        </svg>
                    </span>
                    <div>
                        <p>{{ __('Big dreams. A bright beginning.') }}</p>
                        <span>{{ __('Your next chapter starts with one opportunity.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
