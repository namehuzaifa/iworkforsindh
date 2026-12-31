@php
    $user = auth()->user();
    $languages = loadLanguage();
    $current_language = currentLanguage() ?: loadDefaultLanguage();
    $quickAdd = \App\Support\AdminMenu::quickAdd();
    $notes = adminNotifications();
    $unread = adminUnNotifications();
@endphp

<ul class="navbar-nav ui-bar-start">
    <li class="nav-item">
        <a id="nav_collapse" class="nav-link ui-icon" data-widget="pushmenu" href="#" role="button" aria-label="{{ __('Open or close the menu') }}" title="{{ __('Open or close the menu') }}">
            <i class="bi bi-layout-sidebar"></i>
        </a>
    </li>
    <li class="nav-item">
        <button type="button" class="ui-search-open" data-search-open>
            <i class="bi bi-search"></i>
            <span>{{ __('Search pages, people and jobs') }}</span>
            <kbd>Ctrl K</kbd>
        </button>
    </li>
</ul>

<ul class="navbar-nav ml-auto ui-bar-end">
    @if ($quickAdd)
        <li class="nav-item dropdown">
            <a class="ui-new" data-toggle="dropdown" href="#" role="button" aria-expanded="false">
                <i class="bi bi-plus-lg"></i> <span>{{ __('New') }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach ($quickAdd as [$label, $icon, $route])
                    <a class="dropdown-item" href="{{ route($route) }}"><i class="bi bi-{{ $icon }}"></i> {{ $label }}</a>
                @endforeach
            </div>
        </li>
    @endif
    <li class="nav-item d-none d-sm-block">
        <a class="nav-link ui-icon" target="_blank" rel="noopener" href="{{ url('/') }}" title="{{ __('browse_website') }}" aria-label="{{ __('browse_website') }}">
            <i class="bi bi-globe2"></i>
        </a>
    </li>
    <li class="nav-item d-none d-md-block">
        <a class="nav-link ui-icon" href="{{ route('app.optimize-clear') }}" title="{{ __('clear_cache') }}" aria-label="{{ __('clear_cache') }}">
            <i class="bi bi-stars"></i>
        </a>
    </li>
    <li class="nav-item d-none d-lg-block">
        <a class="nav-link ui-icon" data-widget="fullscreen" href="#" role="button" title="{{ __('Full screen') }}" aria-label="{{ __('Full screen') }}">
            <i class="bi bi-arrows-fullscreen"></i>
        </a>
    </li>
    @if (count($languages) > 1)
        <li class="nav-item dropdown d-none d-sm-block">
            <a class="nav-link ui-icon ui-lang" data-toggle="dropdown" href="#" role="button" aria-expanded="false" title="{{ __('language') }}">
                <span>{{ $current_language?->code }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach ($languages as $lang)
                    <a class="dropdown-item {{ $current_language?->code === $lang->code ? 'active' : '' }}" href="{{ route('changeLanguage', $lang->code) }}">
                        <i class="flag-icon {{ $lang->icon }}"></i> {{ $lang->name }}
                    </a>
                @endforeach
            </div>
        </li>
    @endif
    <li class="nav-item">
        <form action="{{ route('settings.mode.update') }}" method="post" id="mode_form">
            @csrf
            @method('PUT')
            <input type="hidden" name="dark_mode" value="{{ $setting->dark_mode ? 0 : 1 }}">
            <button type="submit" class="nav-link ui-icon" title="{{ $setting->dark_mode ? __('Light colours') : __('Dark colours') }}" aria-label="{{ $setting->dark_mode ? __('Light colours') : __('Dark colours') }}">
                <i class="bi bi-{{ $setting->dark_mode ? 'sun' : 'moon' }}"></i>
            </button>
        </form>
    </li>
    <li class="nav-item dropdown" onclick="ReadNotification()">
        <a class="nav-link ui-icon" data-toggle="dropdown" href="#" role="button" aria-expanded="false" title="{{ __('notifications') }}" aria-label="{{ __('notifications') }}">
            <i class="bi bi-bell"></i>
            @if ($unread)
                <span class="ui-dot" id="unNotifications">{{ $unread > 99 ? '99+' : $unread }}</span>
            @endif
        </a>
        <div class="dropdown-menu dropdown-menu-right ui-notes" id="notification-panel">
            <div class="ui-notes__head">{{ __('notifications') }}</div>
            <div class="ui-notes__list">
                @forelse ($notes as $note)
                    <a href="{{ adminNotificationUrl($note) }}" class="ui-note {{ $note->read_at ? '' : 'is-new' }}">
                        <i class="bi bi-{{ adminNotificationIcon($note->type) }}"></i>
                        <span>
                            {{ $note->data['title'] ?? '-' }}
                            <small>{{ $note->created_at->diffForHumans() }}</small>
                        </span>
                    </a>
                @empty
                    <p class="ui-notes__none">{{ __('no_notification') }}</p>
                @endforelse
            </div>
            <a href="{{ route('admin.all.notification') }}" class="ui-notes__all">{{ __('see_all_notifications') }}</a>
        </div>
    </li>
    <li class="nav-item dropdown">
        <a href="#" class="ui-me" data-toggle="dropdown" role="button" aria-expanded="false">
            <img src="{{ asset($user->image_url) }}" alt="">
            <span class="d-none d-lg-inline">{{ $user->name }}</span>
            <i class="bi bi-chevron-down d-none d-lg-inline"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
            <div class="ui-me__card">
                <strong>{{ $user->name }}</strong>
                <span>{{ $user->email }}</span>
                <span>{{ $user->getRoleNames()->map(fn ($role) => ucwords($role))->implode(', ') }}. {{ __('member_since') }} {{ $user->created_at->format('M d, Y') }}</span>
            </div>
            <a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person"></i> {{ __('profile') }}</a>
            <a class="dropdown-item" href="{{ route('profile.setting') }}"><i class="bi bi-key"></i> {{ __('Name, photo and password') }}</a>
            <a class="dropdown-item" href="{{ route('app.optimize-clear') }}"><i class="bi bi-stars"></i> {{ __('clear_cache') }}</a>
            <a class="dropdown-item" target="_blank" rel="noopener" href="{{ url('/') }}"><i class="bi bi-globe2"></i> {{ __('visit_website') }}</a>
            <div class="dropdown-divider"></div>
            <button class="dropdown-item" type="submit" form="logout-form"><i class="bi bi-box-arrow-left"></i> {{ __('log_out') }}</button>
        </div>
    </li>
</ul>
