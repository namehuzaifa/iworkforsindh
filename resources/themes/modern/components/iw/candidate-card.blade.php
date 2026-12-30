{{--
    A candidate on /candidates. Guests see only the initials and are asked to log in;
    everyone else opens the pop-up <x-iw.candidate-profile>. $candidate->user must exist.
--}}
@props(['candidate'])
@php
    $viewer = auth('user')->user();
    $name = $viewer
        ? $candidate->user->name
        : collect(preg_split('/\s+/', trim($candidate->user->name)))->filter()->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)).'.')->implode(' ');
    $photo = $candidate->getRawOriginal('photo') ? $candidate->photo : null;
    $seen = (bool) $candidate->already_view;
    $view = $seen ? $candidate->already_views->first() : null;
    $saved = (bool) $candidate->bookmarked;
    $company = $viewer?->role === 'company';
@endphp

<article class="pcard reveal" data-candidate="{{ $viewer ? $candidate->id : '' }}">
    <div class="pcard__cover"></div>
    @if ($company)
        <span class="pcard__seen" data-seen title="{{ $view ? __('you_have_seen_the_cv_on').' '.$view->view_date_time.'. '.__('After').' '.$view->expired_date.' '.__('the_view_count_will_be_reset') : __('You have seen this profile') }}" @unless ($seen) hidden @endunless><i class="bi bi-eye"></i></span>
        <button type="button" class="jcard__save pcard__save {{ $saved ? 'is-saved' : '' }}" data-save-candidate="{{ $candidate->id }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ __('Save candidate') }}"><i class="bi {{ $saved ? 'bi-bookmark-fill' : 'bi-bookmark' }}"></i></button>
    @else
        <button type="button" class="jcard__save pcard__save {{ $viewer ? 'no_permission' : 'login_required' }}" aria-label="{{ __('Save candidate') }}"><i class="bi bi-bookmark"></i></button>
    @endif
    <div class="pcard__avatar">
        @if ($photo)<img src="{{ $photo }}" alt="{{ __('candidate_image') }}" loading="lazy">@else<x-iw.initials :name="$name" />@endif
        @if ($candidate->status == 'available')<span class="pcard__online" title="{{ __('i_am_available') }}"></span>@endif
    </div>
    <h3 class="pcard__name">
        @if ($viewer)
            <a href="#" role="button" aria-haspopup="dialog" data-profile="{{ $candidate->user->username }}" @if ($company) data-resume="{{ $candidate->resumes->max('id') }}" @endif>{{ $name }}</a>
        @else
            <a href="{{ route('login') }}" class="login_required">{{ $name }}</a>
        @endif
    </h3>
    <p class="pcard__role">{{ $candidate->profession?->name }}</p>
    <div class="pcard__state">
        @unless ($viewer)<span class="pcard__private"><i class="bi bi-shield-lock"></i>{{ __('Name hidden for privacy') }}</span>@endunless
        @if ($candidate->status == 'available')<span class="status-dot">{{ __('i_am_available') }}</span>@endif
    </div>
    <dl class="jcard__info pcard__info">
        <div><dt><i class="bi bi-bar-chart"></i>{{ __('experience') }}</dt><dd>{{ $candidate->experience?->name ?: '—' }}</dd></div>
        <div><dt><i class="bi bi-geo-alt"></i>{{ $candidate->district ? __('District') : __('country') }}</dt><dd>{{ $candidate->district ?: ($candidate->country ?: '—') }}</dd></div>
    </dl>
    <div class="pcard__foot">
        <span class="btn btn-outline btn-sm">{{ __('view_resume') }}</span>
        @if ($viewer && ! $viewer->status)
            <button type="button" class="btn btn-soft btn-sm pcard__cta" data-not-active>{{ __('view_profile') }}</button>
        @else
            <span class="btn btn-soft btn-sm pcard__go">{{ __('view_profile') }} <i class="bi bi-arrow-right"></i></span>
        @endif
    </div>
</article>
