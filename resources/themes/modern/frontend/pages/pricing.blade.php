@extends('frontend.layouts.native')

@php
    $meta = metaData('pricing');
    $logos = collect(range(1, 6))->map(fn ($i) => $cms_setting->{'payment_logo'.$i})->filter();
@endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="__('pricing')" />
            <h1>{{ __('pricing') }}</h1>
        </div>
    </section>

    <section class="section--sm">
        <div class="container">
            <div class="grid cta-pair">
                <div class="card cta-card cta-card--dark">
                    <span class="icon-box"><i class="bi bi-rocket-takeoff"></i></span>
                    <h3>{{ __('buy_premium_subscription_to_post_job') }}</h3>
                    <p>{{ __('elevate_your_job_postings_with_a_premium_subscription_get_expanded_reach_targeted_promotion_and_advanced_applicant_filtering') }}</p>
                    <a class="btn btn-light" href="#premium_pricing_package"><i class="bi bi-arrow-down"></i>{{ __('choose_a_pricing_plan_from_below') }}</a>
                </div>
                @if ($setting->per_job_active)
                    <div class="card cta-card">
                        <span class="icon-box icon-box--green"><i class="bi bi-briefcase"></i></span>
                        <h3>{{ __('Or_pay_per_job_post') }}</h3>
                        <p class="text-muted">{{ __('pay_only_for_a_single_job_creation_and_you_can_also_highlight_or_featured_them') }}</p>
                        <a class="btn btn-primary @guest('user') login_required @endguest" href="{{ route('company.job.payPerJobCreate') }}">{{ __('pay_per_job') }}</a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="section--sm" id="premium_pricing_package">
        <div class="container">
            @if ($plans->count())
                <div class="section-head section-head--center"><div><h2>{{ __('choose_plan') }}</h2><p>{{ __('choose_plan_description') }}</p></div></div>
                <div class="grid plan-grid">
                    @foreach ($plans->where('frontend_show', true) as $plan)
                        @php $about = $plan->descriptions[0]->description ?? $plan_descriptions->where('plan_id', $plan->id)->first()?->description; @endphp
                        <article class="card plan {{ $plan->recommended ? 'plan--best' : '' }}">
                            <div>
                                <h3>{{ $plan->label }}</h3>
                                @if ($plan->recommended)<span class="badge plan__best">{{ __('recommanded') }}</span>@endif
                            </div>
                            <div class="plan__about">
                                @if ($about){!! $about !!}@else<span class="text-danger">{!! __('no_description_has_been_added_to_this_language', ['current' => $current_language_code]) !!}</span>@endif
                            </div>
                            <div class="plan__price">{{ currencyPosition($plan->price, true, $current_currency) }}</div>
                            <ul class="plan__list">
                                <li><i class="bi bi-check-circle-fill"></i><span>{{ __('post') }} <b>{{ $plan->job_limit }}</b> {{ __('jobs') }}</span></li>
                                <li><i class="bi bi-check-circle-fill"></i><span><b>{{ $plan->featured_job_limit }}</b> {{ __('featured_job') }}</span></li>
                                <li><i class="bi bi-check-circle-fill"></i><span><b>{{ $plan->highlight_job_limit }}</b> {{ __('highlights_job') }}</span></li>
                                <li><i class="bi bi-check-circle-fill"></i><span><b>{{ $plan->candidate_cv_view_limitation == 'limited' ? $plan->candidate_cv_view_limit : __('unlimited') }}</b> {{ __('candidate_profile_view') }}</span></li>
                                <li @class(['is-off' => ! $plan->profile_verify])><i class="bi {{ $plan->profile_verify ? 'bi-check-circle-fill' : 'bi-x-circle' }}"></i><span>{{ __('ability_to_profile_verify') }}</span></li>
                            </ul>
                            <div class="plan__foot">
                                @guest('user')
                                    <button class="btn btn-primary btn-block login_required" type="button">{{ __('get_started') }} <i class="bi bi-arrow-right"></i></button>
                                @elseif ($plan->price == 0)
                                    <form action="{{ route('purchase.free.plan') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="plan" value="{{ $plan->id }}">
                                        <button class="btn btn-primary btn-block" type="submit">{{ __('get_started') }} <i class="bi bi-arrow-right"></i></button>
                                    </form>
                                @else
                                    <a class="btn btn-primary btn-block" href="{{ route('website.plan.details', $plan->label) }}">{{ __('get_started') }} <i class="bi bi-arrow-right"></i></a>
                                @endguest
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-iw.empty class="card" icon="bi-tags" :title="__('no_price_plan_found_contact_website_owner')" />
            @endif
        </div>
    </section>

    @if ($logos->count())
        <section class="section--sm">
            <div class="container">
                <div class="card pay-logos">
                    @foreach ($logos as $logo)<img src="{{ asset($logo) }}" alt="{{ __('Payment method') }}" loading="lazy">@endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($faqs->count())
        <section class="section--sm">
            <div class="container narrow">
                <div class="section-head section-head--center"><h2>{{ __('faq') }}</h2></div>
                <div class="accordion">
                    @foreach ($faqs as $faq)
                        <details class="acc" @if ($loop->first) open @endif>
                            <summary>{{ $faq->question ?? '' }}</summary>
                            <div class="acc__body">{!! $faq->answer !!}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section--sm">
        <div class="container">
            <div class="grid cta-pair">
                <div class="card cta-card">
                    <h3>{{ trim(__('connect_with_us')) }}</h3>
                    <div class="contact-line">
                        @if ($cms_setting?->footer_phone_no)<a href="tel:{{ $cms_setting->footer_phone_no }}"><i class="bi bi-telephone"></i>{{ $cms_setting->footer_phone_no }}</a>@endif
                        @if ($setting->email)<a href="mailto:{{ $setting->email }}"><i class="bi bi-envelope"></i>{{ $setting->email }}</a>@endif
                    </div>
                </div>
                <div class="card cta-card">
                    <h3>{{ __('are_you_interested_with_us') }}</h3>
                    <a class="btn btn-primary" href="{{ route('register') }}">{{ __('register_now') }}</a>
                </div>
            </div>
        </div>
    </section>

    @include('frontend.partials.newsletter')
@endsection
