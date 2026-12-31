@extends('backend.layouts.app')

@section('title')
    {{ $message->subject }}
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ __('Contact messages') }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.contact-messages.index') }}">{{ __('Contact messages') }}</a></li>
                <li class="breadcrumb-item active">{{ $message->name }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    @php $sent = \Carbon\Carbon::parse($message->getRawOriginal('created_at')); @endphp
    <div class="card ui-letter">
        <div class="card-header">
            <h2 class="card-title">{{ $message->subject }}</h2>
        </div>
        <div class="card-body">
            <dl class="ui-facts">
                <dt>{{ __('From') }}</dt>
                <dd>{{ $message->name }}</dd>
                <dt>{{ __('email') }}</dt>
                <dd><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>
                <dt>{{ __('Sent') }}</dt>
                <dd>
                    {{ $sent->format('d M Y, h:i A') }} ({{ $sent->diffForHumans() }})
                    @if ($message->source)
                        {{ $message->source === \App\Services\Contact\ContactInbox::APP ? __('from the mobile app') : __('from the website') }}
                    @endif
                </dd>
            </dl>
            <div class="ui-letter__text">{{ $message->message }}</div>
        </div>
        <div class="card-footer dash-actions">
            <a class="btn btn-primary" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}"><i class="bi bi-reply"></i> {{ __('Reply by email') }}</a>
            <form action="{{ route('admin.contact-messages.unread', $message->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-default"><i class="bi bi-envelope"></i> {{ __('Mark as not read') }}</button>
            </form>
            @if (userCan('contact.delete'))
                <form action="{{ route('admin.contact-messages.destroy', $message->id) }}" method="POST" class="ml-auto" onsubmit="return confirm(@js(__('Delete this message for good?')))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i> {{ __('delete') }}</button>
                </form>
            @endif
        </div>
    </div>
@endsection
