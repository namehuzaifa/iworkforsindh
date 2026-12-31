{{-- The shell of every admin page. The side menu comes from App\Support\AdminMenu,
     the look from public/backend/css/admin-ui.css. "Top menu" in Settings > Design and
     colours keeps the side menu closed and the page in the middle. --}}
@php
    $user = auth()->user();
    $topLayout = ! $setting->default_layout;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title> @yield('title', __('dashboard')) - {{ config('app.name') }} </title>
    @include('backend.layouts.partials.styles')
</head>

<body class="admin-ui hold-transition {{ $topLayout ? 'sidebar-collapse layout-fixed ui-centered' : 'sidebar-mini layout-fixed' }} {{ $setting->dark_mode ? 'ui-dark' : '' }}">
    <div class="ui-progress" aria-hidden="true"></div>
    <input type="hidden" value="{{ current_country_code() }}" id="current_country_code">
    <div class="wrapper">
        <nav id="nav" class="main-header navbar navbar-expand {{ $setting->dark_mode ? 'navbar-dark' : 'navbar-white navbar-light' }}">
            @include('backend.layouts.partials.top-bar')
        </nav>

        @if (! config('app.hide_helper'))
            <x-help-widget></x-help-widget>
        @endif

        @include('backend.layouts.partials.sidebar', ['settingsMenu' => request()->is('admin/settings/*')])

        <div class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <x-admin.app-mode-alert />
                    @yield('breadcrumbs')
                </div>
            </div>
            <div class="content">
                <div class="container-fluid">
                    @yield('content')
                </div>
            </div>
        </div>

        @include('backend.layouts.partials.footer')
    </div>

    @include('backend.layouts.partials.search')

    <button class="pwa-install-btn bg-white position-fixed d-none" id="installApp">
        <img src="{{ asset('pwa-btn.png') }}" alt="Install App">
    </button>

    @include('backend.layouts.partials.scripts')
    @include('backend.layouts.partials.pwa')
</body>

</html>
