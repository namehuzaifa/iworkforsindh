@extends('frontend.layouts.app')

@section('title')
    {{ __('Verify your email') }}
@endsection

{{-- Second step of signing up: the code emailed to the address. The account
     is created when the right code is typed in. --}}
@section('main')
    <div class="row justify-content-center align-items-center pt-5 mt-5 mb-5">
        <div class="col-xl-4 col-lg-5 col-md-7 col-11">
            <div class="auth-box2 mx-auto reg-verify">
                <h4 class="rt-mb-15 text-center">{{ __('Verify your email') }}</h4>
                <p class="body-font-3 text-center text-gray-600 rt-mb-24">
                    {{ __('We sent a 6-digit code to') }}<br>
                    <strong class="text-gray-900">{{ $email }}</strong><br>
                    {{ __('Enter it below to finish creating your account. The code works for :minutes minutes.', ['minutes' => $minutes]) }}
                </p>

                @if (session('success'))
                    <div class="alert alert-success py-2" role="status">{{ session('success') }}</div>
                @endif

                <form method="POST" action="{{ route('register.verify.submit') }}" class="rt-form" novalidate>
                    @csrf
                    <div class="fromGroup rt-mb-15">
                        <label for="code" class="visually-hidden">{{ __('Verification code') }}</label>
                        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                            maxlength="6" pattern="\d{6}" autofocus placeholder="______"
                            class="form-control text-center reg-code @error('code') is-invalid @enderror"
                            value="{{ old('code') }}" aria-describedby="code-error">
                        @error('code')
                            <span id="code-error" class="invalid-feedback d-block" role="alert">{{ $message }}</span>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary d-block w-100 rt-mb-15">
                        {{ __('Verify and create account') }}
                    </button>
                </form>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 body-font-4">
                    <form method="POST" action="{{ route('register.verify.resend') }}">
                        @csrf
                        <button type="submit" id="resend-btn" class="btn btn-link p-0" @disabled($resendIn > 0)
                            data-wait="{{ $resendIn }}">
                            {{ __('Send a new code') }}<span id="resend-wait">{{ $resendIn > 0 ? ' ('.$resendIn.'s)' : '' }}</span>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('register.verify.cancel') }}">
                        @csrf
                        <button type="submit" class="btn btn-link p-0">{{ __('Change email or details') }}</button>
                    </form>
                </div>
                <p class="body-font-4 text-gray-500 text-center mt-3 mb-0">
                    {{ __('No email? Check your spam folder.') }}
                </p>
            </div>
        </div>
    </div>
@endsection

@section('css')
    <style>
        .reg-verify .reg-code {
            font-size: 26px;
            letter-spacing: 10px;
            font-weight: 600;
            height: 56px;
        }

        .reg-verify #resend-btn:disabled {
            color: #767f8c;
            opacity: 1;
        }
    </style>
@endsection

@section('script')
    <script>
        (function () {
            var code = document.getElementById('code');
            code.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').substring(0, 6);
            });

            // "Send a new code" unlocks after a minute
            var btn = document.getElementById('resend-btn');
            var wait = parseInt(btn.dataset.wait, 10) || 0;
            var label = document.getElementById('resend-wait');
            if (wait > 0) {
                var timer = setInterval(function () {
                    wait--;
                    if (wait <= 0) {
                        clearInterval(timer);
                        btn.disabled = false;
                        label.textContent = '';
                    } else {
                        label.textContent = ' (' + wait + 's)';
                    }
                }, 1000);
            }
        })();
    </script>
@endsection
