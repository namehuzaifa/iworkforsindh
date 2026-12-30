@if (config('app.mode') != 'live')
    <div class="site-alert" role="alert">
        <div class="container">
            <i class="bi bi-exclamation-triangle"></i>
            {{ config('app.mode') == 'maintenance' ? __('maintenance_mode_is_on_change_from') : __('coming_soon_mode_is_on_change_from') }}
            <a href="{{ route('settings.system', ['#mode_settings']) }}">{{ __('website_settings') }}</a>
        </div>
    </div>
@endif
