@extends('frontend.layouts.native')

@section('title', __('Verify your email'))

@section('main')
    <x-iw.auth-page :title="__('Verify your email')" :image="$cms_setting?->register_page_image">
        <p class="auth__sub">
            {{ __('We sent a 6-digit code to') }} <strong class="code-email">{{ $email }}</strong><br>
            {{ __('Enter it below to finish creating your account. The code works for :minutes minutes.', ['minutes' => $minutes]) }}
        </p>

        <div class="form-stack">
            @if (session('success'))
                <div class="alert-card alert-card--success" role="status"><i class="bi bi-envelope-check"></i><div>{{ session('success') }}</div></div>
            @endif

            <form class="form-stack" method="POST" action="{{ route('register.verify.submit') }}" novalidate>
                @csrf
                <x-iw.field name="code" :label="__('Verification code')">
                    <input class="input code-input @error('code') is-invalid @enderror" id="code" name="code" type="text" value="{{ old('code') }}" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" placeholder="______" autofocus>
                </x-iw.field>
                <button class="btn btn-primary btn-lg btn-block" type="submit">{{ __('Verify and create account') }}</button>
            </form>

            <div class="form-row">
                <form method="POST" action="{{ route('register.verify.resend') }}">
                    @csrf
                    <button class="link-button" id="resend-btn" type="submit" data-wait="{{ $resendIn }}" @disabled($resendIn > 0)>{{ __('Send a new code') }}<span id="resend-wait">{{ $resendIn > 0 ? ' ('.$resendIn.'s)' : '' }}</span></button>
                </form>
                <form method="POST" action="{{ route('register.verify.cancel') }}">
                    @csrf
                    <button class="link-button" type="submit">{{ __('Change email or details') }}</button>
                </form>
            </div>
            <p class="help mb-0">{{ __('No email? Check your spam folder.') }}</p>
        </div>
    </x-iw.auth-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection

@section('script')
    <script>
        (function() {
            document.getElementById('code').addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '').substring(0, 6);
            });

            // "Send a new code" unlocks after a minute
            var button = document.getElementById('resend-btn'), label = document.getElementById('resend-wait');
            var wait = parseInt(button.dataset.wait, 10) || 0;
            var timer = wait > 0 && setInterval(function() {
                wait--;
                label.textContent = wait > 0 ? ' (' + wait + 's)' : '';
                if (wait <= 0) {
                    clearInterval(timer);
                    button.disabled = false;
                }
            }, 1000);
        })();
    </script>
@endsection
