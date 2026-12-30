@extends('frontend.layouts.native')

@php
    $meta = metaData('company');
    $value = fn ($name) => is_string(request($name)) ? trim(request($name)) : '';
    $without = fn (...$names) => request()->fullUrlWithoutQuery([...$names, 'page']);
    $more = $value('organization_type') !== '' || $value('team_size') !== '';
    $companies->withQueryString();

    // [text, address without this filter]
    $active = array_filter([
        $value('keyword') !== '' ? [__('keyword').': '.$value('keyword'), $without('keyword')] : null,
        $value('location') !== '' && $value('lat') !== '' ? [__('location').': '.$value('location'), $without('location', 'lat', 'long')] : null,
        ! in_array($value('industry_type'), ['', 'all']) ? [__('industry_type').': '.$value('industry_type'), $without('industry_type')] : null,
        ! in_array($value('organization_type'), ['', 'all']) ? [__('organization_type').': '.$value('organization_type'), $without('organization_type')] : null,
        ! in_array($value('team_size'), ['', 'all']) ? [__('team_size').': '.$value('team_size'), $without('team_size')] : null,
    ]);
    $total = Cache::remember('iw_companies_total', 600, fn () => \App\Models\Company::active()->count());
    $logos = $companies->getCollection()->filter(fn ($company) => $company->logo)->take(3);
@endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="__('Companies')" />
            <x-iw.banner icon="bi-buildings" :tag="__('Companies')" photo="companies.webp"
                :title="e(__('Empowering Careers')).' <span>'.e(__('Across Sindh')).'</span>'"
                :sub="__('Unlock endless job opportunities with iWork4Sindh — join a growing network of trusted employers.')"
                :stats="[[number_format($total), __('Companies')], [number_format(livejob()), __('live_job')], [number_format($industries->count()), __('Industries')]]">
                @if ($logos->count() > 1)
                    <div class="pb-tiles pb-float" style="position: absolute; top: 30px; left: 0; grid-template-columns: repeat({{ $logos->count() }}, 52px); gap: 8px">
                        @foreach ($logos as $company)<div class="pb-tile pb-tile--sm"><img src="{{ $company->logo_url }}" alt=""></div>@endforeach
                    </div>
                @endif
            </x-iw.banner>
        </div>
    </section>

    <section class="section--sm">
        <div class="container">
            <form class="card people-filter" action="{{ route('website.company') }}" method="GET" id="companyFilter" role="search">
                <div class="people-filter__row people-filter__row--4">
                    <div class="input-icon">
                        <i class="bi bi-search"></i>
                        <input class="input" type="text" name="keyword" value="{{ $value('keyword') }}" placeholder="{{ __('company_title_keyword') }}" aria-label="{{ __('company_title_keyword') }}">
                    </div>
                    <select class="select" name="industry_type" aria-label="{{ __('industry_type') }}">
                        <option value="">{{ __('All industries') }}</option>
                        @foreach ($industries->sortBy('name') as $industry)<option value="{{ $industry->name }}" @selected($value('industry_type') === $industry->name)>{{ $industry->name }}</option>@endforeach
                    </select>
                    <x-iw.location-field />
                    <div class="people-filter__buttons">
                        <button class="btn btn-outline people-filter__toggle" type="button" data-toggle-panel="moreFilters" aria-expanded="{{ $more ? 'true' : 'false' }}"><i class="bi bi-sliders"></i>{{ __('filter') }}</button>
                        <button class="btn btn-primary" type="submit">{{ __('search_employers') }}</button>
                    </div>
                </div>
                <div class="people-filter__more people-filter__more--2" id="moreFilters" @unless ($more) hidden @endunless>
                    <select class="select" name="organization_type" aria-label="{{ __('organization_type') }}">
                        <option value="">{{ __('All organization types') }}</option>
                        @foreach ($organization_types as $type)<option value="{{ $type->name }}" @selected($value('organization_type') === $type->name)>{{ $type->name }}</option>@endforeach
                    </select>
                    <select class="select" name="team_size" aria-label="{{ __('team_size') }}">
                        <option value="">{{ __('All team sizes') }}</option>
                        @foreach ($teamsizes as $size)<option value="{{ $size->name }}" @selected($value('team_size') === $size->name)>{{ $size->name }}</option>@endforeach
                    </select>
                    <button class="btn btn-soft" type="submit">{{ __('apply_filter') }}</button>
                </div>
            </form>

            <div class="toolbar">
                <p class="toolbar__count"><strong>{{ number_format($companies->total()) }}</strong> {{ __('Companies') }}</p>
                @guest('user')<a class="btn btn-outline btn-sm" href="{{ route('register') }}"><i class="bi bi-building-add"></i>{{ __('Register your company') }}</a>@endguest
            </div>

            @if ($active)
                <div class="active-filters" aria-label="{{ __('active_filter') }}">
                    @foreach ($active as [$label, $url])
                        <a class="chip" href="{{ $url }}" aria-label="{{ __('Remove filter') }}: {{ $label }}">{{ $label }} <i class="bi bi-x-lg"></i></a>
                    @endforeach
                    <a class="chip" href="{{ route('website.company') }}">{{ __('Clear all') }}</a>
                </div>
            @endif

            @if ($companies->isNotEmpty())
                <div class="grid grid-3 company-grid">
                    @foreach ($companies as $company)
                        @php $company->jobs_count = $company->activejobs; @endphp
                        <x-iw.company-card :company="$company" />
                    @endforeach
                </div>
            @else
                <div class="card"><x-iw.empty icon="bi-search" :title="__('no_data_found')" :message="__('Try another word, place or filter.')">
                    <a class="btn btn-soft btn-sm" href="{{ route('website.company') }}">{{ __('View all companies') }}</a>
                </x-iw.empty></div>
            @endif

            {{ $companies->links('vendor.pagination.frontend') }}
        </div>
    </section>

    @include('frontend.partials.newsletter')
@endsection

@section('script')
    <script>
        (function() {
            // keep the address short: leave empty fields out
            var form = document.getElementById('companyFilter');
            form.addEventListener('submit', function() {
                Array.from(form.elements).forEach(function(el) { if (el.name && el.value === '') el.disabled = true; });
            });
            window.addEventListener('pageshow', function() { Array.from(form.elements).forEach(function(el) { el.disabled = false; }); });
        })();
    </script>
@endsection
