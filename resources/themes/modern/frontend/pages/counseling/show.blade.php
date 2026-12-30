@extends('frontend.layouts.native')

@php $isCandidate = auth('user')->user()?->role === 'candidate'; @endphp

@section('title', $session->title.' - '.__('Counseling'))
@section('description', Str::limit($session->description ?: $session->title, 160))
@section('og:image', $session->counselor->image_url)

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="$session->title" :links="[[__('Counseling'), route('counseling.sessions')]]" />
            <div class="profile-head">
                <x-iw.counselor-photo class="initials--lg" :counselor="$session->counselor" />
                <div class="profile-head__info">
                    <h1>{{ $session->title }}</h1>
                    <div class="job-hero__meta">
                        <span><i class="bi bi-person"></i>{{ $session->counselor->user->name }} ({{ __('Counselor') }})</span>
                        <span><i class="bi bi-camera-video"></i>{{ __('Zoom Meeting') }} (30 {{ __('min') }})</span>
                        <span><i class="bi bi-cash-stack"></i>{{ $session->fee > 0 ? 'Rs. '.number_format($session->fee, 0) : __('Free') }}</span>
                    </div>
                </div>
                @if ($session->counselingCategory)<span class="badge">{{ $session->counselingCategory->name }}</span>@endif
            </div>
        </div>
    </section>

    <section class="section--sm">
        <div class="container {{ $isCandidate ? 'dash' : '' }}">
            @if ($isCandidate)<x-iw.candidate-nav />@endif
            <div class="booking">
                <div class="card">
                    @if ($session->description)
                        <h2 class="card-title">{{ __('About this session') }}</h2>
                        <p class="booking__about">{{ $session->description }}</p>
                    @endif
                    <h2 class="card-title">{{ __('Available Days') }}</h2>
                    <x-iw.session-days :schedules="$session->schedules" />
                </div>
                <div class="card">
                    <h2 class="card-title"><i class="bi bi-calendar-plus"></i> {{ __('Book a Slot') }}</h2>
                    <x-iw.slot-picker :session="$session" :days="$availableDays" :action="route('counseling.book')" :submit="__('Confirm Booking')" />
                </div>
            </div>
        </div>
    </section>
@endsection
