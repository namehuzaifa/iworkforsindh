@extends('frontend.layouts.native')

@php
    $meta = metaData('home');
    $guestOrCandidate = ! auth('user')->check() || authUser()->role == 'candidate';
    $armyCompany = \App\Models\Company::with('user')->find(1423); // Army Selection & Recruitment Centre, as in IndexPageService
@endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    <x-iw.ad page="home_page_ad" code="home_page_thin_ad_after_signin_section" />

    <section class="hero">
        <div class="container">
            <div>
                <div class="hero__pill"><span>#1</span>{{ __('Sindh’s Premiere Public-Private Career Portal') }}</div>
                <h1>{{ __('Find Jobs, Employment &') }} <em>{{ __('Career Opportunities') }}</em></h1>
                <p class="hero__lead">{{ __('Government and private sector jobs, internships and career guidance — all in one trusted portal by the Government of Sindh.') }}</p>

                <form class="search-bar" action="{{ route('website.job') }}" method="GET" role="search">
                    <x-iw.keyword-field />
                    <span class="search-bar__divider"></span>
                    <x-iw.location-field />
                    <button class="btn btn-primary" type="submit">{{ __('find_job_now') }}</button>
                </form>

                @if ($top_categories->count())
                    <div class="hero__suggest">
                        <span>{{ __('suggestion') }}:</span>
                        @foreach ($top_categories->whereNotNull('slug') as $category)
                            <a class="chip" href="{{ route('website.job.category.slug', $category->slug) }}">{{ $category->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="hero__visual">
                <div class="hero__img"><img src="{{ iw_asset('images/internship-programs.webp') }}" alt="{{ __('Three young professionals working together on a laptop') }}" width="1100" height="733"></div>
                <div class="float-card float-card--a">
                    <span class="icon-box icon-box--green"><i class="bi bi-patch-check"></i></span>
                    <div><strong>{{ __('Govt & Private Jobs') }}</strong><small>{{ __('Verified by Govt. of Sindh') }}</small></div>
                </div>
                <div class="float-card float-card--b">
                    <span class="icon-box"><i class="bi bi-lightning-charge"></i></span>
                    <div><strong>{{ __('Apply in Just a Click') }}</strong><small>{{ __('No complicated forms') }}</small></div>
                </div>
            </div>
        </div>
    </section>

    <div class="trust">
        <div class="container">
            <div class="trust__item"><i class="bi bi-bank"></i><div><strong>{{ __('Government of Sindh') }}</strong>{{ __('Information Department') }}</div></div>
            <div class="trust__item"><i class="bi bi-briefcase"></i><div><strong>{{ number_format(livejob()) }} {{ __('live_job') }}</strong>{{ __('Govt & Private') }}</div></div>
            <div class="trust__item"><i class="bi bi-buildings"></i><div><strong>{{ number_format($companies) }} {{ __('Companies') }}</strong>{{ __('Working with iWork4Sindh') }}</div></div>
            <div class="trust__item"><i class="bi bi-people"></i><div><strong>{{ number_format($candidates) }} {{ __('candidates') }}</strong>{{ __('Registered across Sindh') }}</div></div>
        </div>
    </div>

    <x-iw.ad page="home_page_ad" code="home_page_thin_ad_after_counter_section" />

    <section class="section--sm">
        <div class="container">
            <div class="slider reveal" aria-roledescription="carousel" aria-label="{{ __('Government of Sindh initiatives') }}">
                <div class="slider__track">
                    @foreach ([
                        __('Sindh Government People’s Bus Service'),
                        __('Sindh leadership at the iWork4Sindh launch'),
                        __('Pink Scooty programme for women of Sindh'),
                        __('Pink Scooty distribution ceremony'),
                        __('Sindh energy and infrastructure projects'),
                    ] as $caption)
                        <div class="slider__slide"><img src="{{ iw_asset("images/banners/home-{$loop->iteration}.webp") }}" alt="{{ $caption }}" width="1920" height="575" @unless ($loop->first) loading="lazy" @endunless></div>
                    @endforeach
                </div>
                <button class="slider__nav slider__nav--prev" type="button" aria-label="{{ __('Previous slide') }}"><i class="bi bi-chevron-left"></i></button>
                <button class="slider__nav slider__nav--next" type="button" aria-label="{{ __('Next slide') }}"><i class="bi bi-chevron-right"></i></button>
                <div class="slider__dots"></div>
            </div>
            <div class="programs">
                <a class="program-card program-card--pink reveal" href="{{ config('themes.links.pink_scooty') }}" target="_blank" rel="noopener">
                    <span class="program-card__icon"><i class="bi bi-scooter"></i></span>
                    <div><strong>{{ __('Apply For Pink Scooty') }}</strong><small>{{ __('Sindh Government programme for women') }}</small></div>
                    <i class="bi bi-arrow-right"></i>
                </a>
                <a class="program-card program-card--army reveal" href="{{ $armyCompany?->user ? route('website.employe.details', $armyCompany->user->username) : route('website.job', ['keyword' => 'Army']) }}">
                    <span class="program-card__icon"><i class="bi bi-shield-check"></i></span>
                    <div><strong>{{ __('Apply For Pak Army') }}</strong><small>{{ __('Army Selection & Recruitment Centre, Karachi') }}</small></div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    @if ($guestOrCandidate && count($company_jobs))
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <div><div class="eyebrow">{{ __('Serve the country') }}</div><h2>{{ __('Pak Army Jobs') }}</h2></div>
                    <a class="btn btn-outline btn-sm" href="{{ $armyCompany?->user ? route('website.employe.details', $armyCompany->user->username) : route('website.job') }}">{{ __('view_all') }} <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="grid grid-3">
                    @foreach ($company_jobs as $job)<x-iw.job-card :job="$job" />@endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div><div class="eyebrow">{{ __('Browse by field') }}</div><h2>{{ __('top_categories') }}</h2></div>
                <a class="btn btn-outline btn-sm" href="{{ route('website.job') }}">{{ __('View all categories') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="grid grid-4">
                @foreach ($popular_categories->whereNotNull('slug') as $category)
                    <a class="card card-hover cat-card reveal" href="{{ route('website.job.category.slug', $category->slug) }}">
                        <span class="icon-box"><i class="{{ $category->icon ?: 'bi bi-grid' }}"></i></span>
                        <div><h3>{{ $category->name }}</h3><p>{{ $category->jobs_count }} {{ __('open_positions') }}</p></div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section--sm">
        <div class="container">
            <div class="feature-banner reveal">
                <div>
                    <div class="eyebrow">{{ __('Your career starts here') }}</div>
                    <h2>{{ __('Internship') }} {{ __('Programs') }}</h2>
                    <p><strong>{{ __('Small steps today. Big possibilities tomorrow.') }}</strong><br>
                        {{ __('Turn your ambition into real experience. Explore internship opportunities, build practical skills, and take your first step towards the future you want.') }}</p>
                    <ul class="feature-banner__list">
                        @foreach ([__('Practical skills'), __('Workplace exposure'), __('Career growth')] as $benefit)<li><i class="bi bi-check-circle-fill"></i>{{ $benefit }}</li>@endforeach
                    </ul>
                    <a class="btn btn-light btn-lg" href="{{ route('website.job', ['is_internship' => 1]) }}">{{ __('Explore Internships') }} <i class="bi bi-arrow-right"></i></a>
                    <p class="feature-banner__note">{{ __('For students & fresh graduates') }}</p>
                </div>
                <img class="feature-banner__img" src="{{ iw_asset('images/internship-programs.webp') }}" alt="" loading="lazy" width="1100" height="733">
            </div>
        </div>
    </section>

    {{-- Remote jobs posted only for women. The button and the count are every women-only job. --}}
    @php $womenUrl = route('website.job', ['is_women_only' => 1]); @endphp
    <section class="section--sm">
        <div class="container">
            <div class="feature-banner feature-banner--women reveal">
                <div>
                    <div class="eyebrow">{{ __('Work from home') }}</div>
                    <h2>{{ __('Remote Jobs') }} {{ __('for Women') }}</h2>
                    <p><strong>{{ __('Your next workday starts at home.') }}</strong><br>
                        {{ __('Find remote jobs that employers across Sindh have opened only for women. Work from home, apply online and keep track of every application from your dashboard.') }}</p>
                    <ul class="feature-banner__list">
                        @foreach ([__('Work from home'), __('Posted only for women'), __('Apply online')] as $benefit)<li><i class="bi bi-check-circle-fill"></i>{{ $benefit }}</li>@endforeach
                    </ul>
                    <a class="btn btn-light btn-lg" href="{{ $womenUrl }}">{{ __('Explore Jobs for Women') }} <i class="bi bi-arrow-right"></i></a>
                    @if ($women_jobs_count > 0)
                        <p class="feature-banner__note"><strong>{{ number_format($women_jobs_count) }}</strong> {{ $women_jobs_count === 1 ? __('job for women') : __('jobs for women') }}</p>
                    @endif
                </div>
                <div class="women-list">
                    <h3>{{ __('Latest remote jobs for women') }}</h3>
                    <p>{{ __('Work from home, only for women') }}</p>
                    @if ($women_jobs->isNotEmpty())
                        <ul>
                            @foreach ($women_jobs as $job)
                                @php $employer = $job->company?->user?->name ?: $job->company_name; @endphp
                                <li><a href="{{ route('website.job.details', $job->slug) }}">
                                    <span class="avatar">@if ($job->company)<img src="{{ $job->company->logo_url }}" alt="" loading="lazy">@else{{ mb_strtoupper(mb_substr($employer ?: $job->title, 0, 1)) }}@endif</span>
                                    <span><strong>{{ $job->title }}</strong><small>{{ collect([$employer, $job->district ?: $job->place])->filter()->implode(' · ') }}</small></span>
                                    @if ($job->job_type)<span class="badge">{{ $job->job_type->name }}</span>@endif
                                </a></li>
                            @endforeach
                        </ul>
                        <a class="link-arrow" href="{{ $womenUrl }}">{{ __('View all jobs for women') }} <i class="bi bi-arrow-right"></i></a>
                    @else
                        <p><strong>{{ __('No remote jobs for women right now') }}</strong><br>{{ __('New remote jobs for women will appear here as employers post them.') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if ($guestOrCandidate)
        @inject('homeTabs', 'App\Services\Website\HomeJobTabs')
        @php $jobTabs = $homeTabs->get(); @endphp
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <div><div class="eyebrow">{{ __('Fresh opportunities') }}</div><h2>{{ __('latest_jobs') }}</h2></div>
                    <div class="tabs" role="tablist" id="jobTabs" data-tabs aria-label="{{ __('Filter latest jobs') }}">
                        @foreach ($jobTabs as $key => $tab)
                            <button type="button" role="tab" data-tab="{{ $key }}" class="{{ $loop->first ? 'is-active' : '' }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $tab['label'] }}</button>
                        @endforeach
                    </div>
                </div>
                <div data-tab-panels="jobTabs">
                    @foreach ($jobTabs as $key => $tab)
                        <div data-panel="{{ $key }}" @unless ($loop->first) hidden @endunless>
                            @if ($tab['jobs']->isNotEmpty())
                                <div class="grid grid-3">@foreach ($tab['jobs'] as $job)<x-iw.job-card :job="$job" />@endforeach</div>
                            @else
                                <x-iw.empty icon="bi-briefcase" :title="__('No jobs here right now')" />
                            @endif
                            <div class="text-center mt-8"><a class="btn btn-outline" href="{{ $tab['url'] }}">{{ $loop->first ? __('View all jobs') : __('View all').': '.$tab['label'] }} <i class="bi bi-arrow-right"></i></a></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        <x-iw.ad page="home_page_ad" code="home_page_fat_ad_after_featuredjob_section" />
    @endif

    <section class="section section--muted">
        <div class="container">
            <div class="section-head section-head--center">
                <div class="eyebrow">{{ __('working_process') }}</div>
                <h2>{{ __('How iWork4Sindh works') }}</h2>
                <p>{{ __('From discovering opportunities to landing the job — four simple steps.') }}</p>
            </div>
            <div class="grid grid-4 steps">
                @foreach ([
                    ['bi-compass', __('Discover Endless Opportunities'), __('Explore a wide variety of jobs curated just for you — based on your interests, goals, and expertise. Your next big break starts here!')],
                    ['bi-person-vcard', __('Build Your Power Profile'), __('Showcase your talent like a pro! Highlight your skills, experience, and achievements to stand out and get noticed by top employers.')],
                    ['bi-cursor', __('Apply in Just a Click'), __('No more complicated forms! Apply quickly and easily to the jobs that match your dream career — all with a few simple clicks.')],
                    ['bi-graph-up', __('Track. Improve. Succeed.'), __('Stay in control of your job journey! Monitor your applications, get updates, and keep moving forward with confidence.')],
                ] as [$icon, $title, $text])
                    <div class="card step reveal">
                        <span class="step__num">0{{ $loop->iteration }}</span>
                        <span class="icon-box {{ $loop->last ? 'icon-box--green' : '' }}"><i class="bi {{ $icon }}"></i></span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <x-iw.ad page="home_page_ad" code="home_page_fat_ad_after_workingprocess_section" />

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ __('Learn. Connect. Grow.') }}</div>
                    <h2>{{ __('Career Counseling with Industry Experts') }}</h2>
                    <p>{{ __('Big dreams. A bright beginning.') }} {{ __('Your next chapter starts with one opportunity.') }}</p>
                </div>
                <a class="btn btn-primary btn-sm" href="{{ route('counseling.sessions') }}">{{ __('Book a session') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            @include('frontend.pages.partials.counseling-banner')
        </div>
    </section>

    @if ($guestOrCandidate && count($top_companies))
        <section class="section section--muted">
            <div class="container">
                <div class="section-head">
                    <div><div class="eyebrow">{{ __('Trusted employers') }}</div><h2>{{ __('Top Companies working with iWork4Sindh') }}</h2></div>
                    <a class="btn btn-outline btn-sm" href="{{ route('website.company') }}">{{ __('View all companies') }} <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="grid grid-4">
                    @foreach ($top_companies->take(8) as $company)<x-iw.company-card :company="$company" />@endforeach
                </div>
            </div>
        </section>
        <x-iw.ad page="home_page_ad" code="home_page_fat_ad_after_client_section" />
    @endif

    <section class="section">
        <div class="container">
            <div class="section-head section-head--center"><div class="eyebrow">{{ __('Leadership') }}</div><h2>{{ __('What Our Officials Say About iWork4Sindh') }}</h2></div>
            <div class="grid grid-3">
                @foreach ([
                    ['bilawal.jpg', 'Bilawal Bhutto Zardari', 'Chairman PPP', 'iwork4sindh is not just a slogan — it’s a movement that puts the people at the heart of governance. Our mission is to create jobs, empower youth, and deliver results that matter to every citizen. This initiative reflects the Pakistan Peoples Party’s commitment to a people-first development agenda.'],
                    ['syed_murad_ali_shah.jpg', 'Syed Murad Ali Shah', 'Chief Minister Sindh', 'Under the ‘iwork4sindh’ initiative, we are ensuring transparency, merit, and equal opportunity for all. Our administration is focused on inclusive growth, investing in human capital, and uplifting communities across the province. We are building a stronger, progressive Sindh — together.'],
                    ['sharjeel-memon.jpg', 'Sharjeel Inam Memon', 'Information Minister Sindh', 'This project is a step forward in making governance participatory. Through ‘iwork4sindh’, we are inviting the people to be part of the change. Whether it’s through employment, innovation, or infrastructure, this is the time to rise and work for our province with pride.'],
                ] as [$photo, $name, $post, $quote])
                    <figure class="card quote-card reveal mb-0">
                        <i class="bi bi-quote quote-card__mark"></i>
                        <blockquote>{{ $quote }}</blockquote>
                        <figcaption class="quote-card__person">
                            <img src="{{ asset('frontend/assets/images/'.$photo) }}" alt="{{ $name }}" loading="lazy">
                            <div><strong>{{ $name }}</strong><span>{{ $post }}</span></div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    @include('frontend.partials.newsletter')

    <section class="section">
        <div class="container">
            <div class="card app-cta reveal">
                <div class="row">
                    <span class="icon-box"><i class="bi bi-phone"></i></span>
                    <div><h3>{{ __('Download the iWork4Sindh app') }}</h3><p class="text-muted mb-0">{{ __('Search and apply for jobs on the go — available on Android and iOS.') }}</p></div>
                </div>
                <x-iw.store-badges />
            </div>
        </div>
    </section>
@endsection

@section('css')
    {{-- category icons are Font Awesome classes picked in the admin --}}
    <link rel="stylesheet" href="{{ asset('backend/plugins/fontawesome-free/css/all.min.css') }}">
    {{-- letters of the counseling banner --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Allison&text=with&display=swap">
@endsection
