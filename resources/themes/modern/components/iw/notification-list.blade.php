{{-- A page of notifications (candidate or company) --}}
@props(['notifications', 'role'])

<div class="card card--flush">
    @forelse ($notifications as $noti)
        @php $note = iw_notification($noti, $role); @endphp
        @if ($note)
            <a class="note-row {{ $noti->read_at ? '' : 'is-unread' }}" href="{{ $note['url'] }}">
                <span class="icon-box"><i class="bi {{ $note['icon'] }}"></i></span>
                <span>
                    <strong>{{ $note['title'] }}</strong>
                    @if (isset($noti->data['company_name'], $noti->data['role_name']))<span>{{ __('at') }} {{ $noti->data['company_name'] }} · {{ $noti->data['role_name'] }}</span>@endif
                    <small>{{ $noti->created_at->diffForHumans() }}</small>
                </span>
                <i class="bi bi-chevron-right"></i>
            </a>
        @endif
    @empty
        <x-iw.empty icon="bi-bell" :title="__('no_notification')">{{ $slot }}</x-iw.empty>
    @endforelse
</div>
{{ $notifications->links('vendor.pagination.frontend') }}
