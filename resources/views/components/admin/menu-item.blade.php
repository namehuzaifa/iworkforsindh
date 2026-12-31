@props(['item'])

{{-- one line of the side menu, or a line that opens to more lines; see App\Support\AdminMenu --}}
@if ($item['children'])
    <li class="nav-item has-treeview {{ $item['is_active'] ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $item['is_active'] ? 'is-parent' : '' }}">
            <i class="nav-icon bi bi-{{ $item['icon'] }}"></i>
            <p>
                <span class="ui-menu-label">{{ $item['label'] }}</span>
                @if ($item['count'])
                    <span class="ui-count">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</span>
                @endif
                <i class="right bi bi-chevron-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @foreach ($item['children'] as $child)
                <x-admin.menu-item :item="$child" />
            @endforeach
        </ul>
    </li>
@else
    <li class="nav-item {{ $item['add_url'] ? 'ui-has-add' : '' }}">
        <a href="{{ $item['url'] }}" class="nav-link {{ $item['is_active'] ? 'active' : '' }}" @if ($item['is_active']) aria-current="page" @endif>
            <i class="nav-icon bi bi-{{ $item['icon'] }}"></i>
            <p>
                <span class="ui-menu-label">{{ $item['label'] }}</span>
                @if ($item['count'])
                    <span class="ui-count">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</span>
                @endif
            </p>
        </a>
        @if ($item['add_url'])
            <a href="{{ $item['add_url'] }}" class="ui-add" title="{{ $item['label'] }}: {{ __('add new') }}" aria-label="{{ $item['label'] }}: {{ __('add new') }}">
                <i class="bi bi-plus-lg"></i>
            </a>
        @endif
    </li>
@endif
