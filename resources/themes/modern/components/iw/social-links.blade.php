{{-- The social accounts of a user: rows of social_links. --}}
@props(['links'])
@php
    $icons = [
        'facebook' => 'bi-facebook', 'twitter' => 'bi-twitter-x', 'instagram' => 'bi-instagram', 'youtube' => 'bi-youtube', 'linkedin' => 'bi-linkedin',
        'pinterest' => 'bi-pinterest', 'reddit' => 'bi-reddit', 'github' => 'bi-github',
    ];
@endphp

<div class="share">
    @foreach ($links as $link)
        <a href="{{ $link->url }}" target="_blank" rel="noopener nofollow" aria-label="{{ Str::ucfirst($link->social_media) }}"><i class="bi {{ $icons[$link->social_media] ?? 'bi-link-45deg' }}"></i></a>
    @endforeach
</div>
