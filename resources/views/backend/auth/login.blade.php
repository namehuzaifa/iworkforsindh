@extends('backend.layouts.auth')
@section('content')
    <h1>{{ __('Admin panel') }}</h1>
    <p>{{ __('sign_in_to_start_your_session') }}</p>

    <form method="POST" action="{{ route('admin.login') }}">
        @csrf
        <div class="form-group">
            <label for="email">{{ __('email') }}</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
        <div class="form-group">
            <label for="password">{{ __('password') }}</label>
            <div class="sign__password">
                <input type="password" id="password" name="password" autocomplete="current-password" required
                    class="form-control @error('password') is-invalid @enderror">
                <button type="button" data-show-password aria-pressed="false" aria-label="{{ __('Show the password') }}"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')
                <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
        <div class="sign__row">
            <span>
                <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                <x-forms.label name="remember_me" :required="false" for="remember" />
            </span>
            <a href="{{ route('admin.password.request') }}">{{ __('i_forgot_my_password') }}</a>
        </div>
        @if (config('captcha.active'))
            <div class="mt-3">
                {!! NoCaptcha::display() !!}
                @if ($errors->has('g-recaptcha-response'))
                    <span class="text-danger text-sm"><strong>{{ $errors->first('g-recaptcha-response') }}</strong></span>
                @endif
            </div>
        @endif
        <button type="submit" class="btn btn-primary btn-block">{{ __('sign_in') }}</button>
    </form>
@endsection

@section('backend_auth_script')
    @if (config('captcha.active'))
        <script src='https://www.google.com/recaptcha/api.js'></script>
    @endif
@endsection
