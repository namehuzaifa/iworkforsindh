{{-- Career counseling banner of the home page. Only the two people are a picture; every word, card and icon is HTML. --}}
@php
    $points = [
        ['bi-people', __('Industry Experts'), __('Learn from verified professionals.')],
        ['bi-shield-check', __('Verified Professionals'), __('Trusted experts from top companies.')],
        ['bi-calendar3', __('Flexible Sessions'), __('Book at your convenience.')],
        ['bi-person', __('Personalized Guidance'), __('Solutions tailored to your goals.')],
    ];
    $benefits = [
        ['bi-buildings', __('Top Company Professionals'), __('Learn from experts who’ve been there.')],
        ['bi-chat-dots', __('One-on-One Consultations'), __('Personalized sessions that focus on you.')],
        ['bi-graph-up-arrow', __('Career Clarity & Growth'), __('Get clear direction and grow with confidence.')],
        ['bi-bullseye', __('Your Career. Your Future.'), __('Make informed decisions and build your success.')],
    ];
@endphp

<div class="cc reveal">
    <div class="cc__top">
        <div class="cc__text">
            <p class="cc__eyebrow">{{ __('Empowering your career journey') }}</p>
            <h3 class="cc__title">{{ __('Career Counseling') }}<br><em class="notranslate">with</em> {{ __('Industry Experts.') }}</h3>
            <p class="cc__lead">{{ __('We’re building a platform where verified professionals from top companies can offer consultation sessions. Book a slot, get guided —') }} <strong>{{ __('on your terms.') }}</strong></p>
            <a class="cc__book" href="{{ route('counseling.sessions') }}">
                <span class="cc__book-icon"><i class="bi bi-calendar3"></i></span>
                <span>{{ __('Book a slot,') }}<br>{{ __('get guided —') }} <strong>{{ __('on your terms.') }}</strong></span>
            </a>
        </div>

        <div class="cc__photo">
            <img src="{{ iw_asset('images/counseling-people.webp') }}" alt="{{ __('A counselor talking with a young professional in an office') }}" width="1400" height="666" loading="lazy">
            <svg class="cc__line" viewBox="0 0 770 366" preserveAspectRatio="none" aria-hidden="true">
                <path d="M392 57c-34 20-34 62 0 82M392 139c-34 20-34 61 0 81M392 220c-34 20-34 61 0 81" fill="none" stroke="#fff" stroke-width="1.6" stroke-dasharray="4 3" />
                @foreach ([57, 139, 220, 301] as $y)<circle cx="391" cy="{{ $y }}" r="5" fill="#1548d8" stroke="#fff" stroke-width="2" />@endforeach
            </svg>
            <ul class="cc__points">
                @foreach ($points as [$icon, $title, $text])
                    <li><i class="bi {{ $icon }}"></i><span><strong>{{ $title }}</strong>{{ $text }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="cc__band">
        <ul class="cc__benefits">
            @foreach ($benefits as [$icon, $title, $text])
                <li><span class="cc__round"><i class="bi {{ $icon }}"></i></span><span><strong>{{ $title }}</strong>{{ $text }}</span></li>
            @endforeach
        </ul>
        <div class="cc__quote">
            <i class="bi bi-quote" aria-hidden="true"></i>
            <p><strong>{{ __('Expert advice.') }}</strong><strong class="cc__gold">{{ __('Real impact.') }}</strong>{{ __('Take the next step with confidence.') }}</p>
            <span class="cc__goal" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7 41h9v-7h9v-7h9v-7h7" /><path d="M38 20V7m0 0h7l-2 3 2 3h-7" />
                    <circle cx="16" cy="13" r="2.8" fill="currentColor" stroke="none" /><path d="m16 18-1 8 4 3 1 5M15 26l-4 7M16 19l5 3 3-2M16 19l-4 4" />
                </svg>
            </span>
        </div>
    </div>
</div>
