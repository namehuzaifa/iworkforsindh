<form action="{{ route('candidate.counseling.booking.absent', $booking) }}" method="POST" class="d-inline"
    onsubmit="return confirm(@js(__('Mark that the counselor did not come? The counselor will get an email.')))">
    @csrf
    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Counselor did not come') }}</button>
</form>
