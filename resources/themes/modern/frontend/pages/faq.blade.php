@extends('frontend.layouts.native')

@php
    $meta = metaData('faq');
    $groups = $faq_categories->filter(fn ($category) => $category->faqs->isNotEmpty());
    $phone = $cms_setting?->footer_phone_no;
@endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="__('faq')" />
            <h1>{{ __('Frequently Asked Questions') }}</h1>
            <p>{{ __('Everything you need to know about using iWork4Sindh.') }}</p>
        </div>
    </section>

    <section class="section">
        <div class="container split split--aside">
            <aside class="card toc faq-help">
                <span class="icon-box"><i class="bi bi-question-circle"></i></span>
                <h3>{{ __('Still have questions?') }}</h3>
                <p class="text-muted">{{ __('Can’t find the answer you’re looking for? Our team is happy to help.') }}</p>
                <a class="btn btn-primary btn-block" href="{{ route('website.contact') }}">{{ __('contact_us') }}</a>
                @if ($phone)<a class="btn btn-outline btn-block mt-4" href="tel:{{ $phone }}"><i class="bi bi-telephone"></i>{{ $phone }}</a>@endif
            </aside>
            <div class="faq-groups">
                @forelse ($groups as $category)
                    <div>
                        <h2>{{ $category->name }}</h2>
                        <div class="accordion">
                            @foreach ($category->faqs as $faq)
                                <details class="acc reveal" @if ($loop->first && $loop->parent->first) open @endif>
                                    <summary>{{ $faq->question }}</summary>
                                    <div class="acc__body">{!! $faq->answer !!}</div>
                                </details>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <x-iw.empty icon="bi-question-circle" />
                @endforelse
            </div>
        </div>
    </section>

    @include('frontend.partials.newsletter')
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
