@php
    $badgeClass = [
        'upcoming' => 'badge-info',
        'expired' => 'badge-warning',
        'completed' => 'badge-success',
        'cancelled' => 'badge-secondary',
    ][$status] ?? 'badge-light';
    $badgeText = [
        'upcoming' => 'Upcoming',
        'expired' => 'Expired',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ][$status] ?? ucfirst($status);
@endphp
<span class="badge {{ $badgeClass }}">{{ $badgeText }}</span>
