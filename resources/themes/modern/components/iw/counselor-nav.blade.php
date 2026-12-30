@php $on = fn (...$names) => request()->routeIs(...$names); @endphp
<x-iw.dash-nav :role="__('Counselor')" :photo="auth('user')->user()->counselor?->image_url" :items="[
    [route('counselor.dashboard'), 'bi-columns-gap', __('overview'), $on('counselor.dashboard')],
    [route('counselor.counseling.index'), 'bi-camera-video', __('My Sessions'), $on('counselor.counseling.*') && ! $on('counselor.counseling.all-bookings')],
    [route('counselor.counseling.all-bookings'), 'bi-calendar-check', __('All Bookings'), $on('counselor.counseling.all-bookings')],
]" />
