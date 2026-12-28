{{-- A review of a counseling session: stars and comment. --}}
@props(['review'])

<div class="tw-mt-2">
    <span style="color: #f59e0b; letter-spacing: 1px;" title="{{ $review->rating }}/5" aria-label="{{ $review->rating }}/5">{{ str_repeat('★', (int) $review->rating) }}<span style="color: #d1d5db;">{{ str_repeat('★', 5 - (int) $review->rating) }}</span></span>
    @if (filled($review->comment))
        <small class="tw-text-gray-600 d-block" style="white-space: pre-line; overflow-wrap: anywhere;">{{ $review->comment }}</small>
    @endif
</div>
