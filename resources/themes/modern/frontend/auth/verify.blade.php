@extends('frontend.layouts.native')

@section('title', __('verify_email_address'))

@section('main')
    <section class="section">
        <div class="container">
            <div class="card notice-card">
                <span class="icon-box"><i class="bi bi-envelope-check"></i></span>
                <h1>{{ __('verify_your_email_before_accessing_dashboard') }}</h1>
                @if (session('resent'))
                    <div class="alert-card alert-card--success" role="alert"><i class="bi bi-check-circle"></i><div>{{ __('a_fresh_verification_link_has_been_sent_to_your_email_address') }}</div></div>
                @endif
                <p>{{ __('we_have_sent_an_verification_to_your_email_address_click_the_to_verify_your_email_address_and_activate_your_account') }}</p>
                <form method="POST" action="{{ route('verification.resend') }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">{{ __('resend_link') }} <i class="bi bi-arrow-right"></i></button>
                </form>
            </div>
        </div>
    </section>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
