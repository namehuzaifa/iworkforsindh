@extends('backend.layouts.app')
@section('title')
    {{ __('Push Notifications') }}
@endsection
@section('content')
    @if (! $enabled)
        <div class="alert alert-warning">
            {{ __('Push notifications are switched off on this server (JOB_PUSH_ENABLED=false).') }}
        </div>
    @elseif (! $credentialsOk)
        <div class="alert alert-danger">
            {{ __('The Firebase key file is missing on this server, so nothing can be sent. Upload it to storage/app/firebase/service-account.json.') }}
        </div>
    @elseif ($validateOnly)
        <div class="alert alert-info">
            {{ __('Test mode: Firebase checks each notification but delivers nothing to phones (JOB_PUSH_VALIDATE_ONLY=true).') }}
        </div>
    @endif

    <div class="row">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title line-height-36">{{ __('Send Notification') }}</h3>
                </div>
                <form action="{{ route('push-notification.store') }}" method="POST" id="push-form">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label for="type">{{ __('Type') }} <span class="text-danger">*</span></label>
                            <select name="type" id="type" class="form-control @error('type') is-invalid @enderror" required>
                                @foreach ($types as $key => $type)
                                    <option value="{{ $key }}" data-audience="{{ $type['audience'] }}"
                                        {{ old('type') === $key ? 'selected' : '' }}>
                                        {{ $type['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                {{ __('Goes to') }}: <strong id="audience"></strong>
                            </small>
                            @error('type')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="title">{{ __('Title') }} <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="title" maxlength="65"
                                class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}"
                                placeholder="{{ __('e.g. New: apply with one tap') }}" required>
                            <small class="form-text text-muted"><span data-count-for="title">0</span>/65</small>
                            @error('title')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="body">{{ __('Message') }} <span class="text-danger">*</span></label>
                            <textarea name="body" id="body" rows="4" maxlength="240"
                                class="form-control @error('body') is-invalid @enderror" required>{{ old('body') }}</textarea>
                            <small class="form-text text-muted"><span data-count-for="body">0</span>/240</small>
                            @error('body')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        <p class="text-muted mb-0">
                            {{ __('Only people who turned on Job alerts in the mobile app receive it. Tapping the notification opens the app. Text is sent as typed; the app does not translate it.') }}
                        </p>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary" id="push-send"
                            {{ $enabled && $credentialsOk ? '' : 'disabled' }}>
                            <i class="fas fa-paper-plane mr-1"></i> {{ __('Send') }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title line-height-36">{{ __('Automatic alerts') }}</h3>
                </div>
                <div class="card-body">
                    <ul class="mb-0 pl-3">
                        <li class="mb-2"><strong>{{ __('New job') }}</strong> &mdash;
                            {{ __('when a job goes live, to people following its district / field.') }}</li>
                        <li class="mb-2"><strong>{{ __('Followed company') }}</strong> &mdash;
                            {{ __('when a company someone follows posts a job.') }}</li>
                        <li><strong>{{ __('Last day to apply') }}</strong> &mdash;
                            {{ __('9:00 am on a bookmarked job\'s deadline day, if they have not applied.') }}</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title line-height-36">{{ __('Sent Notifications') }}</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th width="18%">{{ __('Type') }}</th>
                                <th>{{ __('Notification') }}</th>
                                <th width="12%" class="text-center">{{ __('status') }}</th>
                                <th width="20%">{{ __('Sent') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($broadcasts as $broadcast)
                                <tr>
                                    <td>{{ $broadcast->type_label }}</td>
                                    <td>
                                        <strong>{{ $broadcast->title }}</strong>
                                        <div class="text-muted small">{{ $broadcast->body }}</div>
                                        @if ($broadcast->error)
                                            <div class="text-danger small">{{ \Illuminate\Support\Str::limit($broadcast->error, 160) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @switch($broadcast->status)
                                            @case('sent')
                                                <span class="badge badge-success">{{ __('Sent') }}</span>
                                            @break
                                            @case('validated')
                                                <span class="badge badge-info" title="{{ __('Test mode: not delivered') }}">{{ __('Test') }}</span>
                                            @break
                                            @case('failed')
                                                <span class="badge badge-danger">{{ __('Failed') }}</span>
                                            @break
                                            @default
                                                <span class="badge badge-secondary">{{ ucfirst($broadcast->status) }}</span>
                                        @endswitch
                                    </td>
                                    <td class="small">
                                        {{ $broadcast->created_at->format('d M Y, h:i a') }}
                                        <div class="text-muted">{{ $broadcast->admin?->name }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center p-4">{{ __('no_data_found') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    {{ $broadcasts->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        (function () {
            var type = document.getElementById('type');
            var audience = document.getElementById('audience');
            var form = document.getElementById('push-form');

            function showAudience() {
                audience.textContent = type.options[type.selectedIndex].dataset.audience;
            }
            type.addEventListener('change', showAudience);
            showAudience();

            document.querySelectorAll('[data-count-for]').forEach(function (counter) {
                var field = document.getElementById(counter.dataset.countFor);
                var update = function () { counter.textContent = field.value.length; };
                field.addEventListener('input', update);
                update();
            });

            form.addEventListener('submit', function (e) {
                var message = @json(__('Send this notification to')) + ' ' + audience.textContent.toLowerCase() + '?';
                if (!confirm(message)) {
                    e.preventDefault();
                    return;
                }
                document.getElementById('push-send').disabled = true;
            });
        })();
    </script>
@endsection
