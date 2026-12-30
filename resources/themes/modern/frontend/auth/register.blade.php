@extends('frontend.layouts.native')

@php $meta = metaData('register'); @endphp

@section('title', __('register'))
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    <x-iw.auth-page :title="__('create_account')" :image="$cms_setting?->register_page_image" :candidates="$candidates">
        <p class="auth__sub">{{ __('already_have_account') }} <a href="{{ route('login') }}">{{ __('log_in') }}</a></p>

        <form class="form-stack" id="formId" action="{{ route('register') }}" method="POST">
            @csrf
            <x-iw.role-picker />
            <x-iw.person-fields />
            <x-iw.field name="email" :label="__('email_address')" required>
                <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
            </x-iw.field>
            <div class="form-grid">
                <x-iw.field name="password" :label="__('password')" required :help="__('Use at least 8 characters.')">
                    <x-iw.password minlength="8" />
                </x-iw.field>
                <x-iw.field name="password_confirmation" :label="__('confirm_password')" required>
                    <x-iw.password name="password_confirmation" minlength="8" data-same-as="password" />
                </x-iw.field>
            </div>
            <x-iw.captcha />
            <x-iw.terms-check id="term" />
            <button class="btn btn-primary btn-lg btn-block" id="submitButton" type="submit">{{ __('create_account') }} <i class="bi bi-arrow-right"></i></button>
        </form>

        {{-- "Continue with Google" is on the log in page only --}}
        <x-iw.social-login :providers="['facebook', 'twitter', 'linkedin-openid', 'github']" />
    </x-iw.auth-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection

@section('script')
    @include('frontend.auth.partials.same-password')
@endsection
