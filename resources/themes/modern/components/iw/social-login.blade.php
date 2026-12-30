{{-- "Continue with …" buttons of the providers that are switched on and have their keys --}}
@props(['providers' => ['google', 'facebook', 'twitter', 'linkedin-openid', 'github']])

@php
    $ready = array_filter($providers, fn ($p) => config("services.$p.active") && config("services.$p.client_id") && config("services.$p.client_secret"));
    $labels = [
        'google' => __('Continue with Google'),
        'facebook' => __('facebook'),
        'twitter' => __('twitter'),
        'linkedin-openid' => __('linkedin'),
        'github' => __('github'),
    ];
@endphp

@if ($ready)
    <div class="divider">{{ __('or') }}</div>
    <div class="social-login">
        @foreach ($ready as $provider)
            <a class="btn btn-outline social-login__{{ $provider }}" href="{{ route('social.login', $provider) }}">
                @switch($provider)
                    @case('google') <x-svg.google-icon /> @break
                    @case('facebook') <x-svg.facebook-icon fill="#1877F2" /> @break
                    @case('twitter') <x-svg.twitter-icon height="18" width="18" fill="#18191C" /> @break
                    @case('linkedin-openid') <x-svg.linkedin-icon height="24" width="24" /> @break
                    @case('github') <x-svg.github-icon /> @break
                @endswitch
                {{ $labels[$provider] }}
            </a>
        @endforeach
    </div>
@endif
