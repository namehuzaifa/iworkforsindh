@php
    $on = fn (...$names) => request()->routeIs(...$names);
    $me = auth('user')->user()->candidate;
@endphp
<x-iw.dash-nav :role="__('candidate')" :photo="$me?->getRawOriginal('photo') ? $me->photo : null" :items="[
    [route('candidate.dashboard'), 'bi-columns-gap', __('overview'), $on('candidate.dashboard')],
    [route('candidate.appliedjob'), 'bi-briefcase', __('applied_jobs'), $on('candidate.appliedjob')],
    [route('candidate.bookmark'), 'bi-bookmark', __('favorite_jobs'), $on('candidate.bookmark')],
    [route('candidate.job.alerts'), 'bi-bell', __('job_alert'), $on('candidate.job.alerts')],
    [route('candidate.skilled-labour.show'), 'bi-tools', __('List as Skilled Labour'), $on('candidate.skilled-labour.*'), __('NEW')],
    null,
    [route('counseling.sessions'), 'bi-search-heart', __('Browse Counseling'), false],
    [route('candidate.counseling.bookings'), 'bi-camera-video', __('Counseling Bookings'), $on('candidate.counseling.*')],
    [route('candidate.messages'), 'bi-chat-dots', __('Message'), $on('candidate.messages')],
    [route('candidate.setting'), 'bi-gear', __('settings'), $on('candidate.setting')],
]" />
