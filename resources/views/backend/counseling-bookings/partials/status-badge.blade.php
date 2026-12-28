@php
    $badgeClass = [
        'upcoming' => 'badge-info',
        'expired' => 'badge-warning',
        'completed' => 'badge-success',
        'counselor_absent' => 'badge-danger',
        'candidate_absent' => 'badge-danger',
        'disputed' => 'badge-dark',
        'cancelled' => 'badge-secondary',
    ][$status] ?? 'badge-light';
    $badgeText = [
        'upcoming' => 'Upcoming',
        'expired' => 'Expired',
        'completed' => 'Completed',
        'counselor_absent' => 'Counselor absent',
        'candidate_absent' => 'Candidate absent',
        'disputed' => 'Disputed',
        'cancelled' => 'Cancelled',
    ][$status] ?? ucfirst($status);
@endphp
<span class="badge {{ $badgeClass }}">{{ $badgeText }}</span>
