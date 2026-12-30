{{--
    Banner of a section page. $title may hold <span> for the light blue part.
    stats: [['976', 'Live jobs'], …]; photo: a file in images/banners; $slot: floating cards on the picture.
--}}
@props(['icon', 'tag', 'title', 'sub' => null, 'stats' => [], 'photo' => null, 'position' => '100%', 'new' => false])

<div class="pb">
    <div class="pb__text">
        <span class="pb__tag"><i class="bi {{ $icon }}"></i>{{ $tag }}@if ($new)<em>{{ __('new') }}</em>@endif</span>
        <h1>{!! $title !!}</h1>
        @if ($sub)<p class="pb__sub">{{ $sub }}</p>@endif
        @if ($stats)
            <div class="pb__stats">
                @foreach ($stats as [$number, $label])<div><strong>{{ $number }}</strong><span>{{ $label }}</span></div>@endforeach
            </div>
        @endif
    </div>
    @if ($photo)
        <div class="pb__photo" aria-hidden="true"><img src="{{ iw_asset('images/banners/'.$photo) }}" alt="" style="object-position: {{ $position }} 50%"></div>
    @endif
    <div class="pb__visual" aria-hidden="true">{{ $slot }}</div>
</div>
