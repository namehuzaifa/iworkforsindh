{{-- An invitation link that cannot be used: unknown, expired, already used, or the email has an account. --}}
@extends('frontend.layouts.native')

@php
    [$heading, $text] = match ($problem) {
        'expired' => [__('This link has expired'), __('Invitation links work for :days days. Ask the admin to send you a new invitation.', ['days' => \App\Models\CounselorInvitation::DAYS_VALID])],
        'used' => [__('This invitation has already been used'), __('Your counselor account is already set up. Log in with your email and password.')],
        'account_exists' => [__('You already have an account'), __('An account with this email already exists on the website. Log in with it, or ask the admin to invite a different email.')],
        default => [__('This link does not work'), __('The link may be incomplete, or the admin has cancelled this invitation or sent you a newer one. Use the link in the newest invitation email, or ask the admin to invite you again.')],
    };
    $showLogin = in_array($problem, ['used', 'account_exists']);
@endphp

@section('title', $heading)

@section('main')
    <section class="section">
        <div class="container">
            <div class="card notice-card">
                <span class="icon-box"><i class="bi {{ $showLogin ? 'bi-person-check' : 'bi-link-45deg' }}"></i></span>
                <h1>{{ $heading }}</h1>
                <p>{{ $text }}</p>
                @if ($showLogin)
                    <a class="btn btn-primary" href="{{ route('login') }}">{{ __('log_in') }}</a>
                @else
                    <a class="btn btn-primary" href="{{ route('website.home') }}">{{ __('home') }}</a>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
