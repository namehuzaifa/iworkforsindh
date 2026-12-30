{{-- Home > … > this page. links: [['label', 'url'], …] between the two. --}}
@props(['current', 'links' => []])

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('website.home') }}">{{ __('home') }}</a>
    @foreach ($links as [$label, $url])<i class="bi bi-chevron-right"></i><a href="{{ $url }}">{{ $label }}</a>@endforeach
    <i class="bi bi-chevron-right"></i><span aria-current="page">{{ $current }}</span>
</nav>
