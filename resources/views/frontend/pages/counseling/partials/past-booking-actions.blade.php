{{-- Under a past booking: say the counselor did not come, answer "I was there", review the counselor. --}}
@php
    $canReport = $booking->canReportAbsent('counselor');
    $canAnswer = $booking->canDisputeAbsence('candidate');
    $canReview = $booking->canBeReviewed();
    // the review form that came back with an error stays open, with what was typed
    $failed = $errors->hasAny(['rating', 'comment']) && (string) old('booking') === (string) $booking->id;
@endphp

@if ($canReport || $canAnswer || $canReview || $booking->review)
    <tr class="cb-actions">
        <td colspan="3">
            @if ($canAnswer)
                <p class="tw-text-sm tw-text-gray-600 tw-mb-2">{{ __('The counselor says you did not come to this session.') }}</p>
            @endif

            @if ($canReport || $canAnswer)
                <div class="tw-flex tw-flex-wrap tw-gap-2 tw-mb-2">
                    @if ($canReport)
                        @include('frontend.pages.counseling.partials.counselor-absent-button')
                    @endif
                    @if ($canAnswer)
                        <form action="{{ route('candidate.counseling.booking.was-there', $booking) }}" method="POST" class="d-inline"
                            onsubmit="return confirm(@js(__('Say that you were there? The admin will see your answer.')))">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('I was there') }}</button>
                        </form>
                    @endif
                </div>
            @endif

            @if ($canReview)
                <details class="cb-review" @if ($failed) open @endif>
                    <summary class="btn btn-sm btn-primary">{{ __('Review the counselor') }}</summary>
                    <form action="{{ route('candidate.counseling.booking.review', $booking) }}" method="POST" class="cb-review-form">
                        @csrf
                        <input type="hidden" name="booking" value="{{ $booking->id }}">
                        <div class="tw-text-sm tw-font-medium">{{ __('Your rating') }}</div>
                        <fieldset class="cb-stars" aria-label="{{ __('Your rating') }}">
                            @for ($star = 5; $star >= 1; $star--)
                                <input type="radio" name="rating" value="{{ $star }}" id="rating-{{ $booking->id }}-{{ $star }}" required
                                    @checked($failed && (string) old('rating') === (string) $star)>
                                <label for="rating-{{ $booking->id }}-{{ $star }}" title="{{ $star }}/5" aria-label="{{ $star }}/5">★</label>
                            @endfor
                        </fieldset>
                        <label class="tw-text-sm tw-font-medium d-block tw-mt-2" for="comment-{{ $booking->id }}">{{ __('Comment (optional)') }}</label>
                        <textarea class="form-control" id="comment-{{ $booking->id }}" name="comment" rows="3" maxlength="1000"
                            placeholder="{{ __('How was the session?') }}">{{ $failed ? old('comment') : '' }}</textarea>
                        @if ($failed)
                            <div class="text-danger small tw-mt-2">{{ $errors->first('rating') ?: $errors->first('comment') }}</div>
                        @endif
                        <button type="submit" class="btn btn-sm btn-primary tw-mt-2">{{ __('Submit review') }}</button>
                    </form>
                </details>
            @elseif ($booking->review)
                <small class="tw-text-gray-500">{{ __('Your review') }}</small>
                <x-website.counseling-stars :review="$booking->review" />
            @endif
        </td>
    </tr>
@endif
