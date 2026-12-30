{{--
    "Finish signing up": the first "Continue with Google". The name and email come from
    Google; the person adds the details every account needs. No password and no email code.
--}}
@extends('frontend.layouts.native')

@section('title', __('Finish signing up'))

@section('main')
    <x-iw.auth-page :title="__('Finish signing up')" :image="$cms_setting?->register_page_image">
        <div class="note mt-4 mb-4">
            @if ($social['provider'] === 'google') <x-svg.google-icon /> @else <i class="bi bi-person-check"></i> @endif
            <div>{{ __('Signed in with :provider as', ['provider' => $providerLabel]) }} <strong class="code-email">{{ $social['email'] }}</strong></div>
        </div>
        <p class="auth__sub">{{ __('Add these details to create your account. You will not need a password: sign in with :provider next time.', ['provider' => $providerLabel]) }}</p>

        <form class="form-stack" id="socialSignupForm" action="{{ route('social.register') }}" method="POST">
            @csrf
            @error('email')
                <div class="alert-card alert-card--danger" role="alert"><i class="bi bi-exclamation-circle"></i><div>{{ $message }} <a href="{{ route('login') }}">{{ __('log_in') }}</a></div></div>
            @enderror
            <x-iw.role-picker :roles="['candidate', 'company']" />
            <x-iw.person-fields :name="$social['name']" />
            <x-iw.terms-check id="terms" name="terms" :checked="(bool) old('terms')" />
            <button class="btn btn-primary btn-lg btn-block" id="socialSignupSubmit" type="submit">{{ __('create_account') }} <i class="bi bi-arrow-right"></i></button>
        </form>
        <p class="text-center mt-6"><a href="{{ route('social.register.cancel') }}">{{ __('Use the sign-up form instead') }}</a></p>
    </x-iw.auth-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
