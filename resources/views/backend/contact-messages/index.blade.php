@extends('backend.layouts.app')

@section('title')
    {{ __('Contact messages') }}
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ __('Contact messages') }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ __('Contact messages') }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header ui-tools">
            <div class="ui-switch">
                @foreach (['' => __('All'), 'unread' => __('Not read').($unread ? ' ('.number_format($unread).')' : ''), 'read' => __('Read')] as $status => $label)
                    <a href="{{ route('admin.contact-messages.index', array_filter(['status' => $status, 'keyword' => request('keyword')])) }}"
                        @if ((string) request('status') === $status) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
            <form action="{{ route('admin.contact-messages.index') }}" method="GET" class="input-group">
                @if (request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <input type="search" name="keyword" value="{{ request('keyword') }}" class="form-control" placeholder="{{ __('Name, email or words of the message') }}" aria-label="{{ __('search') }}">
                <div class="input-group-append">
                    <button class="btn btn-default" type="submit" aria-label="{{ __('search') }}"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>{{ __('From') }}</th>
                        <th>{{ __('message') }}</th>
                        <th>{{ __('Sent') }}</th>
                        <th class="text-right">{{ __('action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr class="{{ $message->read_at ? '' : 'is-unread' }}">
                            <td>
                                {{ $message->name }}
                                <small class="d-block text-muted">{{ $message->email }}</small>
                            </td>
                            <td class="ui-wide">
                                <a class="dash-strong" href="{{ route('admin.contact-messages.show', $message->id) }}">{{ $message->subject }}</a>
                                <small class="d-block text-muted">{{ Str::limit($message->message, 110) }}</small>
                            </td>
                            <td class="text-nowrap text-muted">
                                {{ \Carbon\Carbon::parse($message->getRawOriginal('created_at'))->diffForHumans() }}
                                @if ($message->source)
                                    <small class="d-block">{{ $message->source === \App\Services\Contact\ContactInbox::APP ? __('Mobile app') : __('Website') }}</small>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.contact-messages.show', $message->id) }}" class="btn btn-default" aria-label="{{ __('Open') }}"><i class="bi bi-eye"></i></a>
                                @if (userCan('contact.delete'))
                                    <form action="{{ route('admin.contact-messages.destroy', $message->id) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm(@js(__('Delete this message for good?')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger" aria-label="{{ __('delete') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <p class="mb-1 font-weight-bold">{{ request()->anyFilled(['keyword', 'status']) ? __('No message matches.') : __('No messages yet.') }}</p>
                                <span class="text-muted">{{ __('What people send with the contact form of the website or the app is kept here.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($messages->hasPages())
            <div class="card-footer">{{ $messages->links() }}</div>
        @endif
    </div>
@endsection
