@extends('frontend.layouts.native')

@php
    $isManager = auth()->user()?->role === 'course_manager';
    $filtered = request()->filled('search') || ! in_array(request('category_id', 'all'), ['all', null]) || ! in_array(request('platform', 'all'), ['all', null]);
@endphp

@section('title', __('Learn & Earn: Free Online Courses'))
@section('description', __('Explore free courses from around the world and earn certificates that open up new opportunities.'))
@section('og:image', iw_asset('images/banners/courses.webp'))

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="__('Learn & Earn')" />
            {{-- The words and numbers of the banner picture on the classic page --}}
            <x-iw.banner icon="bi-mortarboard" :tag="__('Learn & Earn')" new :title="__('2,000+ Free Online Courses, <span>Available Now</span>')"
                :sub="__('Explore free courses from around the world and earn certificates that open up new opportunities.')"
                :stats="[['2,000+', __('Free courses')], ['30+', __('Categories')], ['100%', __('Free certificates')]]" photo="about-2.webp" position="40%" />
        </div>
    </section>

    <section class="section--sm">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ $isManager ? __('My Courses') : __('Free courses') }}</div>
                    <h2>{{ __('60+ Free Online Courses From Around The World!') }}</h2>
                </div>
                @if ($isManager)
                    <a class="btn btn-primary" href="{{ route('courses.create') }}"><i class="bi bi-plus-lg"></i>{{ __('Add New Course') }}</a>
                @endif
            </div>

            <form class="card filter-bar filter-bar--3" action="{{ route('courses.index') }}" method="GET" role="search">
                <div class="input-icon">
                    <i class="bi bi-search"></i>
                    <input class="input" type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search courses...') }}" aria-label="{{ __('Search courses...') }}">
                </div>
                <select class="select" name="category_id" aria-label="{{ __('category') }}">
                    <option value="all">{{ __('All Categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <select class="select" name="platform" aria-label="{{ __('Platform') }}">
                    <option value="all">{{ __('All Platforms') }}</option>
                    @foreach ($platforms as $platform)
                        <option value="{{ $platform }}" @selected(request('platform') == $platform)>{{ $platform }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">{{ __('search') }}</button>
            </form>

            <div class="toolbar">
                <p class="toolbar__count"><strong>{{ number_format($courses->total()) }}</strong> {{ trans_choice('course found|courses found', $courses->total()) }}</p>
                @if ($filtered)
                    <a class="link-arrow" href="{{ route('courses.index') }}"><i class="bi bi-x-lg"></i>{{ __('Clear filters') }}</a>
                @endif
            </div>

            @if ($courses->count())
                <div class="grid grid-3">
                    @foreach ($courses as $course)
                        <article class="card card-hover course-card course-card--link reveal">
                            <div class="course-card__img">
                                <div class="course-card__ph"><i class="bi bi-mortarboard"></i></div>
                                @if ($course->thumbnail_url)<img src="{{ $course->thumbnail_url }}" alt="" loading="lazy" onload="this.previousElementSibling.remove()" onerror="this.remove()">@endif
                                @if ($isManager)
                                    <div class="course-card__manage">
                                        <a class="btn btn-light btn-sm btn-icon" href="{{ route('courses.edit', $course->id) }}" aria-label="{{ __('edit') }}: {{ $course->title }}"><i class="bi bi-pencil"></i></a>
                                        <form action="{{ route('courses.destroy', $course->id) }}" method="POST" onsubmit="return confirm(@js(__('Are you sure you want to delete this course?')))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-sm btn-icon" type="submit" aria-label="{{ __('delete') }}: {{ $course->title }}"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                            <div class="course-card__body">
                                <div class="course-card__provider">
                                    <span>{{ $course->platform }}</span>
                                    <span class="course-card__price">@if ((float) $course->price > 0)<s>Rs {{ number_format((float) $course->price) }}</s>@endif<span class="text-green">{{ __('Free') }}</span></span>
                                </div>
                                <h3><a href="{{ $course->external_link }}" target="_blank" rel="noopener">{{ $course->title }}</a></h3>
                                <p>{{ Str::limit($course->description, 90) }}</p>
                                <div class="course-card__foot">
                                    @if ($isManager && ! $course->is_active)
                                        <span class="badge badge-warning"><i class="bi bi-hourglass-split"></i>{{ __('Waiting for approval') }}</span>
                                    @else
                                        <span class="badge badge-gray"><span>{{ $course->category?->name ?: __('Free course') }}</span></span>
                                    @endif
                                    <span class="link-arrow">{{ __('Enroll Now') }} <i class="bi bi-arrow-right"></i></span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{ $courses->appends(request()->query())->links('vendor.pagination.frontend') }}
            @else
                <x-iw.empty class="card" icon="bi-mortarboard" :title="__('No courses found')"
                    :message="$filtered ? __('Try a different keyword or clear the filters.') : null">
                    @if ($filtered)<a class="btn btn-soft btn-sm" href="{{ route('courses.index') }}">{{ __('Clear filters') }}</a>@endif
                </x-iw.empty>
            @endif
        </div>
    </section>
@endsection
