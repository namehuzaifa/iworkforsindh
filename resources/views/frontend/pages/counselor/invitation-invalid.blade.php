@extends('frontend.layouts.app')

{{-- An invitation link that cannot be used (CounselorInvitationController::problem). --}}

@php
    $messages = [
        'invalid' => [
            'This link does not work',
            'The link may be incomplete, or the admin has cancelled this invitation or sent you a newer one. Use the link in the newest invitation email, or ask the admin to invite you again.',
        ],
        'expired' => [
            'This link has expired',
            'Invitation links work for ' . \App\Models\CounselorInvitation::DAYS_VALID . ' days. Ask the admin to send you a new invitation.',
        ],
        'used' => [
            'This invitation has already been used',
            'Your counselor account is already set up. Log in with your email and password.',
        ],
        'account_exists' => [
            'You already have an account',
            'An account with this email already exists on the website. Log in with it, or ask the admin to invite a different email.',
        ],
    ];
    [$heading, $text] = $messages[$problem] ?? $messages['invalid'];
    $showLogin = in_array($problem, ['used', 'account_exists']);
@endphp

@section('title', $heading)

@section('main')
    <div class="container tw-py-16">
        <div class="row justify-content-center">
            <div class="col-xl-6 col-lg-7">
                <div class="tw-bg-white tw-rounded-lg tw-border tw-p-8 text-center">
                    <h4 class="tw-mb-3">{{ $heading }}</h4>
                    <p class="text-gray-600 tw-mb-6">{{ $text }}</p>
                    @if ($showLogin)
                        <a href="{{ route('login') }}" class="btn btn-primary">{{ __('log_in') }}</a>
                    @else
                        <a href="{{ route('website.home') }}" class="btn btn-primary">{{ __('home') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
