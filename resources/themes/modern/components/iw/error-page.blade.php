{{-- "Page not found" and the like: what happened, and where to go from here --}}
@props(['code', 'title', 'image' => null, 'icon' => 'bi-exclamation-circle'])

<section class="section">
    <div class="container error-page">
        @if (session()->has('error'))
            <div class="alert-card alert-card--danger" role="alert"><i class="bi bi-exclamation-circle"></i><div>{{ session()->get('error') }}</div></div>
        @endif
        <div class="split">
            <div class="error-page__text">
                <div class="eyebrow">{{ __('Error') }} {{ $code }}</div>
                <h1>{{ $title }}</h1>
                <p class="lead">{{ $slot }}</p>
                <div class="row">
                    <a class="btn btn-primary" href="{{ route('website.home') }}">{{ __('home') }} <i class="bi bi-arrow-right"></i></a>
                    <a class="btn btn-outline" href="{{ url()->previous() }}">{{ __('go_back') }}</a>
                </div>
            </div>
            <div class="error-page__image">
                @if ($image)
                    <img src="{{ asset($image) }}" alt="">
                @else
                    <span class="icon-box"><i class="bi {{ $icon }}"></i></span>
                @endif
            </div>
        </div>
    </div>
</section>
