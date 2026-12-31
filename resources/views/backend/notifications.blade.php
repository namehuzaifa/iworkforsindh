@extends('backend.layouts.app')
@section('title')
    {{ __('notifications') }}
@endsection
@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ __('notifications') }}</h1>
        </div>
    </div>
@endsection
@section('content')
    <div class="card ui-letter">
        @forelse ($notifications as $notification)
            <a href="{{ adminNotificationUrl($notification) }}" class="ui-note {{ $notification->read_at ? '' : 'is-new' }}">
                <i class="bi bi-{{ adminNotificationIcon($notification->type) }}"></i>
                <span>
                    {{ $notification->data['title'] ?? '-' }}
                    <small>{{ $notification->created_at->format('d M Y, h:i A') }} ({{ $notification->created_at->diffForHumans() }})</small>
                </span>
            </a>
        @empty
            <p class="ui-notes__none">{{ __('no_notification') }}</p>
        @endforelse
        @if ($notifications->hasPages())
            <div class="card-footer">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
