@extends('frontend.layouts.native')

@php $isCandidate = auth('user')->user()?->role === 'candidate'; @endphp

@section('title', __('Counseling Sessions'))
@section('description', __('Get personalized career guidance, explore the right career path and book a Zoom counseling session with our partner counselors.'))
@section('og:image', iw_asset('images/banners/counseling-banner.webp'))

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="__('Counseling')" />
            <x-iw.banner icon="bi-chat-square-heart" :tag="__('Expert Connect')" new :title="__('Career Counseling with <span>Industry Experts</span>')"
                :sub="__('Get personalized career guidance, explore the right career path and discover in-demand skills.')"
                :stats="[['30 min', __('One-on-one')], ['Zoom', __('From anywhere')]]" photo="counseling-banner.webp" />
        </div>
    </section>

    <section class="section--sm">
        <div class="container {{ $isCandidate ? 'dash' : '' }}">
            @if ($isCandidate)<x-iw.candidate-nav />@endif
            <div>
                <div class="section-head">
                    <div>
                        <div class="eyebrow">{{ __('Book a session') }}</div>
                        <h2>{{ __('Available Counseling Sessions') }}</h2>
                        <p>{{ __('Browse and book Zoom counseling sessions with our partner counselors') }}</p>
                    </div>
                    @guest('user')
                        <a class="btn btn-outline btn-sm" href="{{ route('register', ['role' => 'counselor']) }}"><i class="bi bi-person-plus"></i>{{ __('Become a counselor') }}</a>
                    @endguest
                </div>

                <form class="card filter-bar" action="{{ route('counseling.sessions') }}" method="GET" role="search">
                    <div class="input-icon">
                        <i class="bi bi-search"></i>
                        <input class="input" type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search by title or counselor...') }}" aria-label="{{ __('Search by title or counselor...') }}">
                    </div>
                    <select class="select" name="category_id" aria-label="{{ __('category') }}" onchange="this.form.submit()">
                        <option value="">{{ __('All Categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <div class="filter-bar__buttons">
                        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
                        @if (request('search') || request('category_id'))<a class="btn btn-outline" href="{{ route('counseling.sessions') }}">{{ __('Clear') }}</a>@endif
                    </div>
                </form>

                @if ($sessions->count())
                    <div class="toolbar"><p class="toolbar__count"><strong>{{ $sessions->total() }}</strong> {{ trans_choice('session found|sessions found', $sessions->total()) }}</p></div>
                    <div class="grid {{ $isCandidate ? 'grid-2' : 'grid-3' }}">
                        @foreach ($sessions as $session)<x-iw.session-card :session="$session" />@endforeach
                    </div>
                    {{ $sessions->links('vendor.pagination.frontend') }}
                @else
                    <x-iw.empty class="card" icon="bi-calendar-x" :title="__('No counseling sessions available at the moment')" />
                @endif
            </div>
        </div>
    </section>

    <section class="section section--muted">
        <div class="container">
            <div class="section-head section-head--center"><div class="eyebrow">{{ __('How it works') }}</div><h2>{{ __('Get guided in 4 simple steps') }}</h2></div>
            <div class="grid grid-4">
                @foreach ([
                    ['bi-person-plus', __('Register'), __('Create your iWork4Sindh candidate account.')],
                    ['bi-box-arrow-in-right', __('Login'), __('Simply log in to continue.')],
                    ['bi-people', __('Browse & Select'), __('Access your dashboard and explore experts.')],
                    ['bi-calendar-check', __('Book & Confirm'), __('Confirm your booking instantly.')],
                ] as $i => [$icon, $title, $about])
                    <div class="card step reveal"><span class="step__num">0{{ $i + 1 }}</span><span class="icon-box {{ $loop->last ? 'icon-box--green' : '' }}"><i class="bi {{ $icon }}"></i></span><h3>{{ $title }}</h3><p>{{ $about }}</p></div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
