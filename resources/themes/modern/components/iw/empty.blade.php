{{-- Nothing to show: icon, sentence and, in the slot, what to do next. --}}
@props(['icon' => 'bi-inbox', 'title' => null, 'message' => null])

<div {{ $attributes->class(['empty-state']) }}>
    <span class="icon-box"><i class="bi {{ $icon }}"></i></span>
    <h3>{{ $title ?? __('no_data_found') }}</h3>
    @if ($message)<p class="text-muted">{{ $message }}</p>@endif
    {{ $slot }}
</div>
