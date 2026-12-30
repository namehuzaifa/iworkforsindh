{{-- A button that opens a small list of links. --}}
@props(['label' => '', 'icon' => null, 'photo' => null, 'online' => false])

<div {{ $attributes->class(['menu']) }} data-menu>
    <button type="button" class="menu__button" aria-expanded="false" aria-label="{{ $label }}">
        @if ($photo)
            <span class="menu__photo"><img src="{{ $photo }}" alt="">@if ($online)<span class="menu__online"></span>@endif</span>
        @else
            @if ($icon)<i class="bi {{ $icon }}"></i>@endif
            {{ $label }}
        @endif
        <i class="bi bi-chevron-down menu__caret"></i>
    </button>
    <div class="menu__list" hidden>{{ $slot }}</div>
</div>
