{{-- The bell of candidates and companies: the last six notifications. --}}
@props(['role'])

@php
    $unread = $role === 'company' ? companyUnreadNotifications() : candidateUnreadNotifications();
    $total = $role === 'company' ? companyNotificationsCount() : candidateNotificationsCount();
@endphp

<div class="menu bell" data-menu>
    <button type="button" class="menu__button btn btn-ghost btn-sm btn-icon header-icon" aria-expanded="false" aria-label="{{ __('notifications') }}">
        <i class="bi bi-bell"></i>
        @if ($unread > 0)<span class="bell__dot" id="unNotifications"></span>@endif
    </button>
    <div class="menu__list bell__list" hidden>
        <div class="bell__head">
            <strong>{{ __('notifications') }}</strong>
            <button type="button" onclick="ReadNotification()">{{ __('mark_all_as_read') }}</button>
        </div>
        @forelse ($role === 'company' ? companyNotifications() : candidateNotifications() as $noti)
            @php $note = iw_notification($noti, $role); @endphp
            @if ($note)
                <a href="javascript:void(0)" onclick="readSingleNotification(@js($note['url']), @js($noti->id))" class="bell__item {{ $noti->read_at ? '' : 'is-unread' }}">
                    <span class="icon-box"><i class="bi {{ $note['icon'] }}"></i></span>
                    <span><strong>{{ $note['title'] }}</strong><small>{{ $noti->created_at->diffForHumans() }}</small></span>
                </a>
            @endif
        @empty
            <p class="bell__empty">{{ __('no_notification') }}</p>
        @endforelse
        @if ($total > 6)
            <a class="bell__all" href="{{ route($role === 'company' ? 'company.allNotification' : 'candidate.allNotification') }}">{{ __('view_all_notifications') }}</a>
        @endif
    </div>
</div>
