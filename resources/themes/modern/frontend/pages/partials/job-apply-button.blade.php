{{-- "Apply now" in all its states: open, already applied, expired, on the employer's page, or not for this visitor --}}
@if (! $open)
    <button type="button" class="btn btn-danger {{ $size }}" disabled>{{ __('expired') }}</button>
@elseif (! $byForm)
    @if ($job->apply_on == 'custom_url')
        <a href="{{ $job->apply_url }}" target="_blank" rel="noopener" class="btn btn-primary {{ $size }}">{{ __('apply_now') }} <i class="bi bi-box-arrow-up-right"></i></a>
    @endif
@elseif ($candidate && $job->applied)
    <button type="button" class="btn btn-green {{ $size }}" disabled><i class="bi bi-check-lg"></i>{{ __('already_applied') }}</button>
@elseif ($candidate)
    <button type="button" class="btn btn-primary {{ $size }}" data-modal-open="cvModal">{{ __('apply_now') }} <i class="bi bi-arrow-right"></i></button>
@else
    <button type="button" class="btn btn-primary {{ $size }} {{ auth('user')->check() ? 'no_permission' : 'login_required' }}">{{ __('apply_now') }} <i class="bi bi-arrow-right"></i></button>
@endif
