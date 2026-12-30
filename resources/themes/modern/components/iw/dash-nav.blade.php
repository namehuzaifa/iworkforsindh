{{--
    Side menu of a dashboard. items: [[route, icon, label, active, badge?], …]; null draws a line.
    The col-lg-3 wrapper keeps the grid of the classic pages; native pages use the bare <nav>.
--}}
@props(['items', 'role', 'photo' => null])
@php $user = auth('user')->user(); @endphp

<nav class="card dash__nav" aria-label="{{ $role }}">
    <div class="dash__user">
        @if ($photo)<span class="initials"><img src="{{ $photo }}" alt=""></span>@else<span class="initials"><x-iw.initials :name="$user->name" /></span>@endif
        <div><strong>{{ $user->name }}</strong><span>{{ $role }}</span></div>
    </div>
    @foreach ($items as $item)
        @if ($item === null)
            <hr>
        @else
            <a href="{{ $item[0] }}" @if ($item[3]) class="is-active" aria-current="page" @endif><i class="bi {{ $item[1] }}"></i>{{ $item[2] }}@if ($item[4] ?? null)<span class="count">{{ $item[4] }}</span>@endif</a>
        @endif
    @endforeach
    <hr>
    <a href="{{ route('logout') }}" data-logout><i class="bi bi-box-arrow-right"></i>{{ __('log_out') }}</a>
</nav>
