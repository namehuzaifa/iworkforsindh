{{-- A counseling session in a grid. --}}
@props(['session'])

<article class="card card-hover session-card reveal">
    <div class="person-card__head">
        <x-iw.counselor-photo :counselor="$session->counselor" />
        <div>
            <h3 class="company-name">{{ $session->title }}</h3>
            <div class="person-card__role">{{ $session->counselor->user->name }}</div>
        </div>
        <span class="badge {{ $session->fee > 0 ? '' : 'badge-green' }} session-price">{{ $session->fee > 0 ? 'Rs. '.number_format($session->fee, 0) : __('Free') }}</span>
    </div>
    @if ($session->counselingCategory)<div><span class="badge">{{ $session->counselingCategory->name }}</span></div>@endif
    @if ($session->description)<p>{{ Str::limit($session->description, 120) }}</p>@endif
    <div class="session-card__info">
        <span><i class="bi bi-camera-video"></i>{{ __('Zoom Meeting') }}</span>
        <span><i class="bi bi-clock"></i>30 {{ __('min per session') }}</span>
        @if ($session->schedules->count())
            <span class="session-card__days"><i class="bi bi-calendar-week"></i>{{ $session->schedules->pluck('day_name')->implode(', ') }}</span>
        @endif
    </div>
    <a class="btn btn-primary btn-block" href="{{ route('counseling.session.show', $session) }}">{{ __('View & Book') }} <i class="bi bi-arrow-right"></i></a>
</article>
