{{-- Bookmark button of a job: saves for candidates, asks guests to log in. --}}
@props(['job'])
@php $role = auth('user')->user()?->role; @endphp

@if ($role === 'candidate')
    <a href="{{ route('website.job.bookmark', $job->slug) }}" data-busy-click {{ $attributes->class(['is-saved' => $job->bookmarked]) }}
        aria-label="{{ $job->bookmarked ? __('Remove from saved jobs') : __('Save job') }}"><i class="bi {{ $job->bookmarked ? 'bi-bookmark-fill' : 'bi-bookmark' }}"></i></a>
@else
    <button type="button" {{ $attributes->class([$role ? 'no_permission' : 'login_required']) }} aria-label="{{ __('Save job') }}"><i class="bi bi-bookmark"></i></button>
@endif
