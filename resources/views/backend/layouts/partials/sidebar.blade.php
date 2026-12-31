{{-- $settingsMenu: true on the settings pages, which have their own menu --}}
@php
    $groups = $settingsMenu ? \App\Support\AdminMenu::settings() : \App\Support\AdminMenu::main();
@endphp
<aside id="sidebar" class="main-sidebar sidebar-dark-primary">
    <a href="{{ route('admin.dashboard') }}" class="brand-link">
        <img src="{{ $setting->favicon_image_url }}" alt="">
        <span class="brand-text">
            <strong>{{ config('app.name') }}</strong>
            <small>{{ $settingsMenu ? __('settings') : __('Admin panel') }}</small>
        </span>
    </a>
    <div class="sidebar">
        <nav class="ui-menu" aria-label="{{ $settingsMenu ? __('settings') : __('Main menu') }}">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                @foreach ($groups as $heading => $items)
                    @if ($heading !== '')
                        <li class="nav-header">{{ $heading }}</li>
                    @endif
                    @foreach ($items as $item)
                        <x-admin.menu-item :item="$item" />
                    @endforeach
                @endforeach
            </ul>
        </nav>
        <div class="ui-menu-foot">
            <a target="_blank" rel="noopener" href="{{ url('/') }}" class="nav-link">
                <i class="nav-icon bi bi-box-arrow-up-right"></i>
                <p>{{ __('visit_website') }}</p>
            </a>
            <button type="submit" form="logout-form" class="nav-link">
                <i class="nav-icon bi bi-box-arrow-left"></i>
                <p>{{ __('log_out') }}</p>
            </button>
        </div>
    </div>
</aside>
<form id="logout-form" action="{{ route('admin.logout') }}" method="POST" class="d-none">
    @csrf
</form>
