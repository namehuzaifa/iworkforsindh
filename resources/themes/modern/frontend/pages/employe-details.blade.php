@extends('frontend.layouts.native')

@php
    $meta = metaData('company-details');
    $company = $user->company;
    $viewer = auth('user')->user();
    $map = $setting->default_map;
    $place = $company->exact_location ?: $company->full_address;
    $social = $user->socialInfo->filter(fn ($link) => $link->url);
    $open = $open_jobs->total();
    $hasMap = (float) $company->lat && (float) $company->long;
    if ($viewer?->role === 'candidate') {
        $open_jobs->getCollection()->loadExists(['bookmarkJobs as bookmarked' => fn ($query) => $query->where('candidates.id', $viewer->candidate?->id)]);
    }
@endphp

@section('title', __('company').' '.$user->name)
@section('description', $meta->description)
@section('og:image', asset($meta->image))
@section('css')
    @if ($hasMap && $map != 'google-map')<link rel="stylesheet" href="{{ asset('backend/css/leaflet.css') }}">@endif
    <link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">
@endsection

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="$user->name" :links="[[__('Companies'), route('website.company')]]" />

            @if ($viewer?->id === $user->id && $user->userPlan && $user->userPlan->plan->profile_verify && ! $company->is_profile_verified)
                <div class="alert-card alert-card--warning mb-6"><i class="bi bi-exclamation-triangle"></i><div>{{ __('Your account is not verified yet.') }} <a href="{{ route('company.verify.documents.index') }}">{{ __('see your documents') }}</a></div></div>
            @endif
            @if ($company->banner)<div class="company-cover"><img src="{{ $company->banner_url }}" alt=""></div>@endif

            <div class="profile-head">
                @if ($company->logo)
                    <div class="avatar avatar-lg"><img src="{{ $company->logo_url }}" alt="{{ $user->name }}"></div>
                @else
                    <span class="initials initials--lg"><x-iw.initials :name="$user->name" /></span>
                @endif
                <div class="profile-head__info">
                    <h1>{{ $user->name }}@if ($companyDetails->is_profile_verified)&nbsp;<i class="bi bi-patch-check-fill" role="img" title="{{ __('verified') }}" aria-label="{{ __('verified') }}"></i>@endif</h1>
                    <div class="job-hero__meta">
                        @if ($companyDetails->industry)<span><i class="bi bi-briefcase"></i>{{ $companyDetails->industry->name }}</span>@endif
                        @if ($place)<span><i class="bi bi-geo-alt"></i>{{ $place }}</span>@endif
                        <span class="badge">{{ $open }} {{ $open === 1 ? __('open_position') : __('open_positions') }}</span>
                    </div>
                </div>
                <div class="job-hero__actions company-actions">
                    <a class="btn btn-outline" href="#open_position">{{ __('open_positions') }}</a>
                    @if ($viewer?->role === 'candidate')
                        <form action="{{ route('candidate.company.follow', $company->id) }}" method="POST" data-busy-submit>
                            @csrf
                            <button class="btn {{ $companyDetails->candidatemarked ? 'btn-soft' : 'btn-primary' }}" type="submit"><i class="bi {{ $companyDetails->candidatemarked ? 'bi-check-lg' : 'bi-plus-lg' }}"></i>{{ $companyDetails->candidatemarked ? __('Following') : __('Follow') }}</button>
                        </form>
                    @elseif ($viewer?->id !== $user->id)
                        <button class="btn btn-primary {{ $viewer ? 'no_permission' : 'login_required' }}" type="button"><i class="bi bi-plus-lg"></i>{{ __('Follow') }}</button>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="section--sm">
        <div class="container detail">
            <div class="stack">
                <article class="card">
                    <h2 class="card-title">{{ __('company_description') }}</h2>
                    @if ($company->bio)<div class="rich">{!! $company->bio !!}</div>@else<p class="text-muted mb-0">{{ __('Nothing added yet') }}</p>@endif
                </article>

                <div class="card" id="open_position" style="scroll-margin-top: 90px">
                    <h2 class="card-title">{{ __('open_positions') }} ({{ $open }})</h2>
                    @if ($open_jobs->isNotEmpty())
                        <div class="job-list">@foreach ($open_jobs as $job)<x-iw.job-row :job="$job" />@endforeach</div>
                        {{ $open_jobs->links('vendor.pagination.frontend') }}
                    @else
                        <x-iw.empty icon="bi-briefcase" :title="__('No open positions right now')">
                            <a class="btn btn-soft btn-sm" href="{{ route('website.job') }}">{{ __('View all jobs') }}</a>
                        </x-iw.empty>
                    @endif
                </div>
            </div>

            <aside class="detail__aside">
                @if ($company->establishment_date || $companyDetails->organization || $companyDetails->team_size)
                    <div class="card">
                        <h2 class="card-title">{{ __('Company Overview') }}</h2>
                        <div class="info-list">
                            @if ($company->establishment_date)<div><i class="bi bi-calendar-event"></i><div><small>{{ __('founded_in') }}</small><strong>{{ $company->establishment_date->format('j F, Y') }}</strong></div></div>@endif
                            @if ($companyDetails->organization)<div><i class="bi bi-building"></i><div><small>{{ __('organization_type') }}</small><strong>{{ ucfirst($companyDetails->organization->name) }}</strong></div></div>@endif
                            @if ($companyDetails->team_size)<div><i class="bi bi-people"></i><div><small>{{ __('company_size') }}</small><strong>{{ $companyDetails->team_size->name }}</strong></div></div>@endif
                        </div>
                    </div>
                @endif

                <div class="card">
                    <h2 class="card-title">{{ __('contact_information') }}</h2>
                    <div class="info-list">
                        @if ($company->website)<div><i class="bi bi-globe2"></i><div><small>{{ __('website') }}</small><strong><a href="{{ $company->website }}" target="_blank" rel="noopener">{{ $company->website }}</a></strong></div></div>@endif
                        <div><i class="bi bi-geo-alt"></i><div><small>{{ __('location') }}</small><strong>{{ $place ?: '—' }}</strong></div></div>
                    </div>
                    @auth('user')
                        <div class="info-list mt-4" id="moreContact" hidden>
                            @if ($user->contactInfo?->phone)<div><i class="bi bi-telephone"></i><div><small>{{ __('phone') }}</small><strong><a href="tel:{{ $user->contactInfo->phone }}">{{ $user->contactInfo->phone }}</a></strong></div></div>@endif
                            @if ($user->contactInfo?->email)<div><i class="bi bi-envelope"></i><div><small>{{ __('email_address') }}</small><strong><a href="mailto:{{ $user->contactInfo->email }}">{{ $user->contactInfo->email }}</a></strong></div></div>@endif
                            @unless ($user->contactInfo?->phone || $user->contactInfo?->email)<p class="text-muted mb-0">{{ __('Nothing added yet') }}</p>@endunless
                        </div>
                        <button type="button" class="btn btn-soft btn-sm btn-block mt-6" id="showContact" data-toggle-panel="moreContact" aria-expanded="false" data-show="{{ __('show_contact_information') }}" data-hide="{{ __('Hide information') }}">{{ __('show_contact_information') }}</button>
                    @else
                        <button type="button" class="btn btn-soft btn-sm btn-block mt-6 login_required">{{ __('show_contact_information') }}</button>
                    @endauth
                </div>

                <div class="card">
                    <h2 class="card-title">{{ __('map') }} {{ __('location') }}</h2>
                    @if ($hasMap)
                        <div class="people-map" id="companyMap" data-lat="{{ $company->lat }}" data-long="{{ $company->long }}"></div>
                    @else
                        {{-- no coordinates: a search on the map instead of a pin on the default place of the settings --}}
                        <p class="text-muted">{{ $place }}</p>
                        <a class="btn btn-soft btn-sm btn-block" target="_blank" rel="noopener" href="https://www.google.com/maps/search/{{ rawurlencode($user->name.' '.$place) }}"><i class="bi bi-map"></i>{{ __('View on map') }}</a>
                    @endif
                </div>

                @if ($social->isNotEmpty())
                    <div class="card"><h2 class="card-title tag-title">{{ __('Follow us on') }}</h2><x-iw.social-links :links="$social" /></div>
                @endif

                <x-iw.share-links />
            </aside>
        </div>
    </section>
@endsection

@section('script')
    <script>
        (function() {
            // the next page of the jobs opens at the jobs
            if (new URLSearchParams(location.search).get('page')) document.getElementById('open_position').scrollIntoView({ behavior: 'smooth' });

            // theme.js opens and closes the panel; here only the words on the button
            var button = document.getElementById('showContact');
            if (button) button.addEventListener('click', function() {
                setTimeout(function() { button.textContent = button.getAttribute('aria-expanded') === 'true' ? button.dataset.hide : button.dataset.show; });
            });
        })();
    </script>
    @if ($hasMap && $map == 'google-map')
        <script>
            function initMap() {
                var box = document.getElementById('companyMap');
                var place = { lat: parseFloat(box.dataset.lat), lng: parseFloat(box.dataset.long) };
                var map = new google.maps.Map(box, { zoom: 7, center: place });
                new google.maps.Marker({ position: place, map: map, draggable: false });
            }
            window.initMap = initMap;
        </script>
        <script src="https://maps.googleapis.com/maps/api/js?key={{ $setting->google_map_key }}&callback=initMap&libraries=places,geometry" async defer></script>
    @elseif ($hasMap)
        <x-map.leaflet.map_scripts />
        <script>
            (function() {
                var box = document.getElementById('companyMap');
                if (typeof L === 'undefined') { box.parentElement.hidden = true; return; } // the map library did not load
                var place = L.latLng(box.dataset.lat, box.dataset.long);
                var map = L.map(box).setView(place, 7);
                L.tileLayer('https://{s}.tile.osm.org/{z}/{x}/{y}.png', { attribution: '&copy; <a href="https://osm.org/copyright">OpenStreetMap</a> contributors' }).addTo(map);
                L.marker(place).addTo(map);
            })();
        </script>
    @endif
@endsection
