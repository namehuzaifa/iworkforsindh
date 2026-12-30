@extends('frontend.layouts.native')

{{-- /candidates/{username}: for guests and for the candidate; other people who are logged in get a 404 (WebsiteController). --}}
@php
    $meta = metaData('candidate-details');
    $person = $candidate->candidate;
    $contact = $candidate->contactInfo;
    $own = auth('user')->id() === $candidate->id;
    $photo = $person ? ($person->getRawOriginal('photo') ? $person->photo : null) : ($candidate->image ? asset($candidate->image) : null);
    // guests get what the classic page gives them; district, skills and availability are for the candidate
    $place = ! $own ? $person?->country : ($person?->exact_location ?: collect([$person?->district, $person?->region, $person?->country])->filter()->unique()->implode(', '));
    $social = $own ? $candidate->socialInfo->filter(fn ($link) => $link->url) : collect();
@endphp

@section('title', ucfirst($candidate->username).' '.__('details'))
@section('description', $meta->description)
@section('og:image', asset($person ? $person->photo : $candidate->image))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="$candidate->name" :links="$own ? [] : [[__('candidates'), route('website.candidate')]]" />
            <div class="profile-head">
                <span class="initials initials--lg">@if ($photo)<img src="{{ $photo }}" alt="{{ __('candidate_image') }}">@else<x-iw.initials :name="$candidate->name" />@endif</span>
                <div class="profile-head__info">
                    <h1>{{ $candidate->name }}</h1>
                    <div class="job-hero__meta">
                        @if ($person?->profession)<span><i class="bi bi-person-workspace"></i>{{ $person->profession->name }}</span>@endif
                        @if ($own && $person?->district)<span><i class="bi bi-geo-alt"></i>{{ $person->district }}</span>@endif
                        @if ($own && $person?->status == 'available')<span class="status-dot">{{ __('i_am_available') }}</span>@endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section--sm">
        <div class="container detail">
            <div class="stack">
                <article class="card">
                    <h2 class="card-title">{{ Str::ucfirst(__('biography')) }}</h2>
                    @if ($person?->bio)<div class="rich">{!! $person->bio !!}</div>@else<p class="text-muted mb-0">{{ __('Nothing added yet') }}</p>@endif
                </article>
                @if ($own && $person?->skills->isNotEmpty())
                    <article class="card">
                        <h2 class="card-title">{{ __('skills') }}</h2>
                        <div class="skill-tags">@foreach ($person->skills as $skill)<span class="badge">{{ $skill->name }}</span>@endforeach</div>
                    </article>
                @endif
            </div>

            <aside class="detail__aside">
                <div class="card">
                    <h2 class="card-title">{{ __('overview') }}</h2>
                    <div class="overview">
                        @foreach (array_filter([
                            $person?->birth_date ? ['bi-calendar-event', __('date_of_birth'), formatTime($person->birth_date, 'd F, Y')] : null,
                            $person?->country ? ['bi-globe2', __('country'), $person->country] : null,
                            $person?->marital_status ? ['bi-heart', __('marital_status'), ucfirst($person->marital_status)] : null,
                            $person?->gender ? ['bi-person', __('gender'), ucfirst($person->gender)] : null,
                            ['bi-briefcase', __('experience'), $person?->experience?->name ?: '—'],
                        ]) as [$icon, $label, $text])
                            <div class="overview__item"><i class="bi {{ $icon }}"></i><div><small>{{ $label }}</small><strong>{{ $text }}</strong></div></div>
                        @endforeach
                    </div>
                </div>

                <div class="card">
                    <h2 class="card-title">{{ __('contact_information') }}</h2>
                    <div class="info-list">
                        @if ($own && $person?->website)<div><i class="bi bi-globe2"></i><div><small>{{ __('website') }}</small><strong>{{ $person->website }}</strong></div></div>@endif
                        @if ($place)<div><i class="bi bi-geo-alt"></i><div><small>{{ __('location') }}</small><strong>{{ $place }}</strong></div></div>@endif
                        @if ($contact?->phone)<div><i class="bi bi-telephone"></i><div><small>{{ __('phone') }}</small><strong>{{ $contact->phone }}</strong></div></div>@endif
                        @if ($contact?->secondary_phone)<div><i class="bi bi-telephone-plus"></i><div><small>{{ __('secondary_phone') }}</small><strong>{{ $contact->secondary_phone }}</strong></div></div>@endif
                        @if ($contact?->email)<div><i class="bi bi-envelope"></i><div><small>{{ __('email_address') }}</small><strong>{{ $contact->email }}</strong></div></div>@endif
                    </div>
                </div>

                @if ($social->isNotEmpty())
                    <div class="card"><h2 class="card-title tag-title">{{ __('social_profile') }}</h2><x-iw.social-links :links="$social" /></div>
                @endif

                <x-iw.share-links />
            </aside>
        </div>
    </section>
@endsection
