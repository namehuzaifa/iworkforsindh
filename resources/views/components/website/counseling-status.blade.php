{{-- A counseling booking's status on the candidate's and the counselor's booking lists. --}}
@props(['booking'])

@php
    [$label, $colors] = match ($booking->status) {
        'confirmed' => [__('Confirmed'), 'tw-bg-green-100 tw-text-green-700'],
        'pending' => [__('Pending'), 'tw-bg-yellow-100 tw-text-yellow-700'],
        'completed' => [__('Completed'), 'tw-bg-blue-100 tw-text-blue-700'],
        'cancelled' => [__('Cancelled'), 'tw-bg-red-100 tw-text-red-700'],
        'absent' => [$booking->absent_party === 'counselor' ? __('Counselor absent') : __('Candidate absent'), 'tw-bg-red-100 tw-text-red-700'],
        default => [ucfirst($booking->status), 'tw-bg-gray-100 tw-text-gray-700'],
    };
@endphp

<span class="tw-px-2 tw-py-1 tw-rounded-full tw-text-xs tw-font-medium {{ $colors }}" style="white-space: nowrap;">{{ $label }}</span>
@if ($booking->absent_disputed_at)
    <small class="tw-text-gray-500 d-block tw-mt-2">
        {{ $booking->absent_party === 'counselor' ? __('The counselor says they were there') : __('The candidate says they were there') }}
    </small>
@endif
