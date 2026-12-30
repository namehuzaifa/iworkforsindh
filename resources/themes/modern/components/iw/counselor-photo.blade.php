{{-- Round photo of a counselor, or the initials when there is none. --}}
@props(['counselor'])
@php $photo = $counselor->image_url; @endphp

<span {{ $attributes->class(['initials', 'counselor-photo']) }}>
    @if ($photo && ! Str::endsWith($photo, 'default.png'))
        <img src="{{ $photo }}" alt="{{ $counselor->user?->name }}" loading="lazy">
    @else
        <x-iw.initials :name="$counselor->user?->name" />
    @endif
</span>
