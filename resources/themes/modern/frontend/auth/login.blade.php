@extends('frontend.layouts.native')

@php $meta = metaData('login'); @endphp

@section('title', __('login'))
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    <x-iw.auth-page :title="__('log_in')" :image="$cms_setting?->login_page_image" :candidates="$candidates">
        <p class="auth__sub">{{ __('dont_have_account') }} <a href="{{ route('register') }}">{{ __('create_account') }}</a></p>

        <form class="form-stack" id="login_form" action="{{ route('login') }}" method="POST">
            @csrf
            <x-iw.field name="email" :label="__('email_address')" required>
                <div class="input-icon"><i class="bi bi-envelope"></i><input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
            </x-iw.field>
            <x-iw.field name="password" :label="__('password')" required>
                <x-iw.password autocomplete="current-password" />
            </x-iw.field>
            <x-iw.captcha />
            <div class="form-row">
                <label class="check"><input type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))> {{ __('keep_me_logged') }}</label>
                <a href="{{ route('password.request') }}">{{ __('forget_password') }}</a>
            </div>
            <button class="btn btn-primary btn-lg btn-block" id="submitButton" type="submit">{{ __('log_in') }} <i class="bi bi-arrow-right"></i></button>
        </form>

        {{-- Google confirms the email, so no code is emailed --}}
        <x-iw.social-login />

        <div class="divider">{{ __('New to iWork4Sindh?') }}</div>
        <div class="grid grid-2 auth-roles">
            <a class="btn btn-outline" href="{{ route('register', ['role' => 'candidate']) }}"><i class="bi bi-person"></i>{{ __('I’m a Candidate') }}</a>
            <a class="btn btn-outline" href="{{ route('register', ['role' => 'company']) }}"><i class="bi bi-building"></i>{{ __('I’m a Company') }}</a>
        </div>
    </x-iw.auth-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
