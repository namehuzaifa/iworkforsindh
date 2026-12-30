@props(['job', 'category' => false])
@php $type = $job->job_type?->name; @endphp

@if ($job->featured)<span class="badge badge-warning"><i class="bi bi-star-fill"></i>{{ __('featured') }}</span>@endif
@if ($type)<span class="badge {{ Str::contains(Str::lower($type), 'gov') ? 'badge-green' : '' }}">{{ $type }}</span>@endif
@if ($job->is_internship)<span class="badge badge-warning">{{ __('Internship') }}</span>@endif
@if ($job->is_women_only)<span class="badge badge-pink">{{ __('Women only') }}</span>@endif
@if ($job->is_remote)<span class="badge badge-gray">{{ __('remote') }}</span>@endif
@if ($category && $job->category)<span class="badge badge-gray">{{ $job->category->name }}</span>@endif
