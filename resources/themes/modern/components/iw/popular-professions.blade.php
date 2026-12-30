{{--
    The professions with the most people, as buttons that filter the list.
    professions: the list of the page; ids: the most used ones, in order; param: the name of the filter.
--}}
@props(['professions', 'ids', 'param'])
@php
    $chosen = (string) (is_scalar(request($param)) ? request($param) : '');
    $popular = collect($ids)->map(fn ($id) => $professions->firstWhere('id', $id))->filter();
@endphp

@if ($popular->isNotEmpty())
    <div class="people-popular">
        <span>{{ __('Popular') }}:</span>
        <div class="pill-scroll">
            <a class="chip {{ $chosen === '' ? 'is-active' : '' }}" href="{{ request()->fullUrlWithoutQuery([$param, 'page']) }}">{{ __('all') }}</a>
            @foreach ($popular as $profession)
                <a class="chip {{ $chosen === (string) $profession->id ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery([$param => $profession->id, 'page' => null]) }}">{{ $profession->name }}</a>
            @endforeach
        </div>
    </div>
@endif
