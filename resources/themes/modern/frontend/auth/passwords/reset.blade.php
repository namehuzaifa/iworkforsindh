@extends('frontend.layouts.native')

@section('title', __('reset_password'))

@php $address = $email ?? old('email'); @endphp

@section('main')
    <x-iw.auth-page :title="__('reset_password')" :image="$cms_setting?->login_page_image" :candidates="$candidates">
        <p class="auth__sub">{{ __('Choose a new password for your account.') }}</p>

        <form class="form-stack" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            {{-- the address comes with the link in the email --}}
            <x-iw.field name="email" :label="__('email_address')" required>
                <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ $address }}" autocomplete="username" required @readonly($address)>
            </x-iw.field>
            @error('email')
                <p class="help mb-0"><a href="{{ route('password.request') }}">{{ __('Send a new reset link') }}</a></p>
            @enderror
            <x-iw.field name="password" :label="__('password')" required :help="__('Use at least 8 characters.')">
                <x-iw.password minlength="8" />
            </x-iw.field>
            <x-iw.field name="password_confirmation" :label="__('confirm_password')" required>
                <x-iw.password name="password_confirmation" minlength="8" data-same-as="password" />
            </x-iw.field>
            <button class="btn btn-primary btn-lg btn-block" id="submitButton" type="submit">{{ __('reset_password') }}</button>
        </form>
    </x-iw.auth-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection

@section('script')
    @include('frontend.auth.partials.same-password')
@endsection
