@props(['icon', 'value', 'label', 'href' => null, 'green' => false])
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif class="card kpi {{ $href ? 'card-hover' : '' }}"><span class="icon-box {{ $green ? 'icon-box--green' : '' }}"><i class="bi {{ $icon }}"></i></span><span><strong>{{ $value }}</strong><span>{{ $label }}</span></span></{{ $href ? 'a' : 'div' }}>
