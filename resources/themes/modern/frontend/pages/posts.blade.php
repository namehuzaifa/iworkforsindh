@extends('frontend.layouts.native')

@php
    $meta = metaData('blog');
    $picked = (array) request('category', []);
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
            <x-iw.breadcrumb :current="__('blog')" />
            <h1>{{ __('blog') }}</h1>
        </div>
    </section>

    <section class="section--sm">
        <div class="container blog">
            <div>
                @if ($posts->count())
                    <div class="grid grid-2">
                        @foreach ($posts as $post)
                            <article class="card card-hover post-card reveal">
                                <div class="post-card__img"><img src="{{ $post->image_url }}" alt="" loading="lazy"></div>
                                <div class="post-card__body">
                                    <div class="post-meta">
                                        <span><i class="bi bi-calendar-event"></i>{{ date('M d, Y', strtotime($post->created_at)) }}</span>
                                        @if ($post->comments_count != 0)
                                            <a href="{{ route('website.post', $post->slug) }}#comments"><i class="bi bi-chat-dots"></i>{{ $post->comments_count }} {{ $post->comments_count == 1 ? __('comment') : __('comments') }}</a>
                                        @endif
                                    </div>
                                    <h2><a href="{{ route('website.post', $post->slug) }}">{{ $post->title }}</a></h2>
                                    <p>{{ Str::limit($post->short_description, 150) }}</p>
                                    <span class="link-arrow">{{ __('read_more') }} <i class="bi bi-arrow-right"></i></span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <x-iw.empty class="card" icon="bi-newspaper">
                        @if (request('search') || $picked)<a class="btn btn-soft btn-sm" href="{{ route('website.posts') }}">{{ __('clear') }}</a>@endif
                    </x-iw.empty>
                @endif
                {{ $posts->links('vendor.pagination.frontend') }}
            </div>

            <aside class="blog__side">
                <form class="card form-stack" action="{{ route('website.posts') }}" method="GET" id="searchForm" role="search">
                    <x-iw.field :label="__('search')" for="blogSearch">
                        <div class="input-icon"><i class="bi bi-search"></i><input class="input" type="text" id="blogSearch" name="search" value="{{ request('search') }}" placeholder="{{ __('search') }}"></div>
                    </x-iw.field>
                    @if ($categories && count($categories))
                        <div role="group" aria-label="{{ __('category') }}">
                            <span class="label">{{ __('category') }}</span>
                            @foreach ($categories as $category)
                                <label class="check"><input type="checkbox" name="category[]" value="{{ $category->slug }}" @checked(in_array($category->slug, $picked))>{{ $category->name }}</label>
                            @endforeach
                        </div>
                    @endif
                    <button class="btn btn-primary btn-sm" type="submit">{{ $categories && count($categories) ? __('filter') : __('search') }}</button>
                </form>

                @if (advertisementCode('bloglist_page_left'))
                    <div class="text-center">{!! advertisementCode('bloglist_page_left') !!}</div>
                @endif

                @if ($recent_posts && count($recent_posts))
                    <div class="card">
                        <h2 class="card-title">{{ __('recent_post') }}</h2>
                        <ul class="recent">
                            @foreach ($recent_posts as $post)
                                <li>
                                    <a href="{{ route('website.post', $post->slug) }}">
                                        <img src="{{ $post->image_url }}" alt="" loading="lazy">
                                        <span>
                                            <span class="post-meta">
                                                <span>{{ date('M d, Y', strtotime($post->created_at)) }}</span>
                                                @if ($post->comments_count != 0)<span>{{ $post->comments_count }} {{ $post->comments_count == 1 ? __('comment') : __('comments') }}</span>@endif
                                            </span>
                                            <strong>{{ Str::limit($post->short_description, 80) }}</strong>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </section>
@endsection
