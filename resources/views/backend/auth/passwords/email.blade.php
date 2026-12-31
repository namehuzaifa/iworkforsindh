@extends('backend.layouts.auth')
@section('title', __('reset_password'))
@section('content')
    <h1>{{ __('reset_password') }}</h1>
    <p>{{ __('Enter the email of your admin account. We will send you a link to choose a new password.') }}</p>

    @if (session('status'))
        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.password.email') }}">
        @csrf
        <div class="form-group">
            <label for="email">{{ __('email') }}</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary btn-block">{{ __('send_password_reset_link') }}</button>
    </form>
    <p class="sign__more"><a href="{{ route('admin.login') }}">{{ __('Back to sign in') }}</a></p>
@endsection
