{{-- The weekdays of a counseling session with their hours. --}}
@props(['schedules'])

<ul class="day-list">
    @foreach ($schedules as $schedule)
        <li><strong>{{ $schedule->day_name }}</strong><span>{{ \Carbon\Carbon::parse($schedule->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('h:i A') }}</span></li>
    @endforeach
</ul>
