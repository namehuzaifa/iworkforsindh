{{-- Under a booking: what the counselor can do with it now (both booking lists). --}}
@php
    $canComplete = in_array($booking->status, ['pending', 'confirmed']);
    $canReport = $booking->canReportAbsent('candidate');
    $canCancel = $booking->canBeChanged();
    $canAnswer = $booking->canDisputeAbsence('counselor');
@endphp

@if ($canComplete || $canReport || $canCancel || $canAnswer)
    <tr class="cb-actions">
        <td colspan="{{ $columns }}">
            @if ($canAnswer)
                <p class="tw-text-sm tw-text-gray-600 tw-mb-2">{{ __('The candidate says you did not come to this session.') }}</p>
            @endif
            <div class="cb-line">
                @if ($canComplete)
                    <form action="{{ route('counselor.counseling.booking.complete', $booking) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-success">{{ __('Mark Complete') }}</button>
                    </form>
                @endif
                @if ($canReport)
                    <form action="{{ route('counselor.counseling.booking.absent', $booking) }}" method="POST"
                        onsubmit="return confirm(@js(__('Mark that the candidate did not come? The candidate will get an email.')))">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Candidate did not come') }}</button>
                    </form>
                @endif
                @if ($canCancel)
                    <form action="{{ route('counselor.counseling.booking.cancel', $booking) }}" method="POST"
                        onsubmit="return confirm(@js(__('Are you sure you want to cancel this booking?')))">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Cancel Booking') }}</button>
                    </form>
                @endif
                @if ($canAnswer)
                    <form action="{{ route('counselor.counseling.booking.was-there', $booking) }}" method="POST"
                        onsubmit="return confirm(@js(__('Say that you were there? The admin will see your answer.')))">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('I was there') }}</button>
                    </form>
                @endif
            </div>
        </td>
    </tr>
@endif
