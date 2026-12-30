@extends('frontend.layouts.native')

@php
    $meta = metaData('about');
    // the text is one long block: two sentences make a paragraph
    $about = __('praesent_non_sem_facilisis_hendrerit_nisi_vitae_volutpat_quam_Aliquam_metus_mauris_semper');
    $paragraphs = str_contains($about, "\n")
        ? preg_split('/\R+/', trim($about))
        : array_map(fn ($two) => implode(' ', $two), array_chunk(preg_split('/(?<=[.!?])\s+(?=[A-Z])/', $about), 2));
    $photo = fn (?string $path, string $fallback) => $path ? asset($path) : iw_asset('images/banners/'.$fallback);
    $brands = array_filter([
        $cms_setting?->about_brand_logo, $cms_setting?->about_brand_logo1, $cms_setting?->about_brand_logo2,
        $cms_setting?->about_brand_logo3, $cms_setting?->about_brand_logo4, $cms_setting?->about_brand_logo5,
    ]);
@endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="__('about')" />
            <h1>{{ __('About Us') }}</h1>
            <p>{{ __('Where talent meets opportunity, and Sindh becomes a land of possibilities.') }}</p>
        </div>
    </section>

    <section class="section">
        <div class="container split">
            <div>
                <div class="eyebrow">{{ __('who_we_are') }}</div>
                <h2>{{ __('we_are_highly_skilled_and_professionals_team') }}</h2>
                @foreach ($paragraphs as $paragraph)<p>{{ $paragraph }}</p>@endforeach
            </div>
            <div class="mosaic reveal">
                <img src="{{ $photo($cms_setting?->about_banner_img, 'about-1.webp') }}" alt="" loading="lazy">
                <img src="{{ $photo($cms_setting?->about_banner_img1, 'about-2.webp') }}" alt="" loading="lazy">
                <img src="{{ $photo($cms_setting?->about_banner_img2, 'about-3.webp') }}" alt="" loading="lazy">
            </div>
        </div>
    </section>

    <section class="section--sm">
        <div class="container stats">
            @foreach ([['bi-briefcase', livejob(), __('live_job')], ['bi-buildings', $companies, __('companies')], ['bi-people', $candidates, __('candidates')]] as [$icon, $number, $label])
                <div class="card stat reveal"><div class="icon-box"><i class="bi {{ $icon }}"></i></div><div><strong>{{ number_format($number) }}</strong><span>{{ $label }}</span></div></div>
            @endforeach
        </div>
        @if ($brands)
            <div class="container brand-strip">
                @foreach ($brands as $brand)<img src="{{ asset($brand) }}" alt="" loading="lazy">@endforeach
            </div>
        @endif
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head section-head--center"><div class="eyebrow">{{ __('Why us') }}</div><h2>{{ __('why_choose') }} iWork4Sindh</h2></div>
            <div class="grid grid-3">
                @foreach ([
                    ['bi-cash-coin', 'icon-box--green', __('cost_effective'), __('iWork4Sindh is 100% free — no registration, subscription or commission fees for employers or job seekers.')],
                    ['bi-hand-index-thumb', '', __('easy_to_use'), __('we_have_created_a_streamlined_user_interface_so_you_can_easily_manage_your_jobs_and_candidates')],
                    ['bi-people', '', __('Quality Candidates'), __('Irrespective of your organization’s size, we have a large pool of candidates with diverse skill sets and experience levels.')],
                ] as [$icon, $colour, $title, $text])
                    <div class="card feature reveal"><span class="icon-box {{ $colour }}"><i class="bi {{ $icon }}"></i></span><div><h3>{{ $title }}</h3><p>{{ $text }}</p></div></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--muted">
        <div class="container split">
            <img class="rounded-img reveal" src="{{ $photo($cms_setting?->about_banner_img3, 'about-4.webp') }}" alt="" loading="lazy">
            <div>
                <div class="eyebrow">{{ __('our_mission') }}</div>
                <h2>{{ __('We’re a highly professional team') }}</h2>
                <p>{!! nl2br(e(__('our_mission_description'))) !!}</p>
                <a class="btn btn-primary" href="{{ route('website.contact') }}">{{ __('Have a question? Contact us') }} <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </section>

    @if ($testimonials->count())
        <section class="section">
            <div class="container">
                <div class="section-head section-head--center"><h2>{{ __('clients_testimonial') }}</h2></div>
                <div class="grid grid-3">
                    @foreach ($testimonials as $testimonial)
                        <figure class="card quote-card reveal mb-0">
                            <i class="bi bi-quote quote-card__mark"></i>
                            <div class="quote-stars" aria-label="{{ $testimonial->stars }} / 5">@for ($i = 0; $i < $testimonial->stars; $i++)<i class="bi bi-star-fill"></i>@endfor</div>
                            <blockquote>{{ Str::words($testimonial->description, 25, '...') }}</blockquote>
                            <figcaption class="quote-card__person">
                                <img src="{{ asset($testimonial->image) }}" alt="" loading="lazy">
                                <div><strong>{{ $testimonial->name }}</strong><span>{{ $testimonial->position }}</span></div>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @guest('user')
        <section class="section">
            <div class="container grid grid-2">
                <div class="card cta-card reveal">
                    <span class="icon-box"><i class="bi bi-person-badge"></i></span>
                    <h3>{{ __('candidate_title') }}</h3>
                    <p class="text-muted">{{ __('candidate_description') }}</p>
                    <a class="btn btn-primary" href="{{ route('register', ['role' => 'candidate']) }}">{{ __('register_now') }} <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card cta-card cta-card--dark reveal">
                    <span class="icon-box"><i class="bi bi-buildings"></i></span>
                    <h3>{{ __('employers_title') }}</h3>
                    <p>{{ __('employers_description') }}</p>
                    <a class="btn btn-light" href="{{ route('register', ['role' => 'company']) }}">{{ __('register_now') }} <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </section>
    @endguest

    @include('frontend.partials.newsletter')
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
