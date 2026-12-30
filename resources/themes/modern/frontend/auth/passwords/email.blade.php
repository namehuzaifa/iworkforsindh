@extends('frontend.layouts.native')

@section('title', __('reset_password'))

@section('main')
    <x-iw.auth-page :title="__('reset_password')" :image="$cms_setting?->login_page_image" :candidates="$candidates">
        <p class="auth__sub">{{ __('Enter your registered email and we’ll send you a link to reset your password.') }}</p>

        <form class="form-stack" method="POST" action="{{ route('password.email') }}">
            @csrf
            @if (session('status'))
                <div class="alert-card alert-card--success" role="status"><i class="bi bi-envelope-check"></i><div>{{ session('status') }}</div></div>
            @endif
            <x-iw.field name="email" :label="__('email_address')" required>
                <div class="input-icon"><i class="bi bi-envelope"></i><input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
            </x-iw.field>
            <button class="btn btn-primary btn-lg btn-block" id="submitButton" type="submit">{{ __('send_password_reset_link') }}</button>
        </form>

        <p class="text-center mt-6 mb-0"><i class="bi bi-arrow-left"></i> {{ __('go_back_to') }} <a href="{{ route('login') }}">{{ __('log_in') }}</a></p>
        <p class="text-center mt-4">{{ __('dont_have_account') }} <a href="{{ route('register') }}">{{ __('create_account') }}</a></p>
    </x-iw.auth-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
