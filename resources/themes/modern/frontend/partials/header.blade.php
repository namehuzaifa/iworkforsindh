{{-- $public_menu_lists, $company_menu_lists and $candidate_menu_lists: the menus from Admin > Menu settings (AppServiceProvider) --}}
@php
    $user = auth('user')->user();
    $role = $user?->role;
    $links = config('themes.links');

    $menu = match (true) {
        $role === 'company' => $company_menu_lists ?? [],
        (bool) $user => $candidate_menu_lists ?? [],
        default => $public_menu_lists ?? [],
    };
    $icons = [
        '/' => 'bi-house', '/jobs' => 'bi-search', '/candidates' => 'bi-people', '/employers' => 'bi-buildings',
        '/skilled-helper' => 'bi-tools', '/resume-maker' => 'bi-file-earmark-person', '/all-courses' => 'bi-mortarboard',
        '/counseling-sessions' => 'bi-chat-square-heart', '/posts' => 'bi-newspaper', '/plans' => 'bi-tags',
        '/company/dashboard' => 'bi-columns-gap', '/candidate/dashboard' => 'bi-columns-gap',
        '/company/my-jobs' => 'bi-briefcase', '/candidate/job/alerts' => 'bi-bell',
    ];
    $menu = collect($menu)->map(function ($item) use ($icons) {
        $url = $item['url'];

        $label = $item['title'] ?: ($item['en_title'] ?? '');

        return [
            // the long name pushed the other links out of the line
            'label' => Str::lower($label) === 'ai resume maker' ? 'AI Resume' : $label,
            'url' => $url,
            'icon' => $icons[$url] ?? 'bi-chevron-right',
            'external' => Str::startsWith($url, ['http://', 'https://']),
            'active' => (bool) urlMatch(url()->current(), url($url)),
        ];
    });
    $extraPages = $custom_pages->where('show_header', 1);

    // what the account menu offers, per role
    $account = match ($role) {
        'candidate' => [
            ['candidate.dashboard', 'bi-columns-gap', __('dashboard')],
            ['candidate.appliedjob', 'bi-briefcase', __('applied_jobs')],
            ['candidate.messages', 'bi-chat-dots', __('Message')],
            ['candidate.setting', 'bi-gear', __('settings')],
        ],
        'company' => [
            ['company.dashboard', 'bi-columns-gap', __('dashboard')],
            ['company.myjob', 'bi-briefcase', __('my_jobs')],
            ['company.plan', 'bi-receipt', __('plans_billing')],
            ['company.messages', 'bi-chat-dots', __('Message')],
            ['company.setting', 'bi-gear', __('settings')],
        ],
        'counselor' => [
            ['counselor.dashboard', 'bi-columns-gap', __('dashboard')],
            ['counselor.counseling.index', 'bi-camera-video', __('My Sessions')],
            ['counselor.counseling.all-bookings', 'bi-calendar-check', __('All Bookings')],
        ],
        'rider' => [
            ['skilled-labour.index', 'bi-people', __('My Labours')],
            ['skilled-labour.create', 'bi-person-plus', __('Add New Labours')],
        ],
        'course_manager' => [
            ['courses.index', 'bi-mortarboard', __('Courses')],
            ['courses.create', 'bi-plus-circle', __('Add New Course')],
        ],
        default => [],
    };
    $photo = match ($role) {
        'company' => $user->company?->logo_url,
        'counselor' => $user->counselor?->image_url,
        'candidate' => $user->candidate?->photo,
        default => null,
    } ?: asset('backend/image/default.png');

    $verifying = request()->is('email/verify');
    $action = match (true) {
        $verifying => null,
        ! $user || $role === 'company' => ['company.job.create', __('post_job')],
        $role === 'rider' => ['skilled-labour.create', __('Add New')],
        default => null,
    };
    $searchIn = session('header_search_role', 'job');
    $languageNow = $setting->language_changing ? (currentLanguage() ?: loadDefaultLanguage()) : null;
    $currencyNow = count($headerCurrencies) > 1 && $setting->currency_switcher ? currentCurrencyCode() : null;
@endphp

<div class="ajrak-ribbon" aria-hidden="true"></div>

@if ($user && ! $user->status)
    <div class="site-alert" role="alert">
        <div class="container"><i class="bi bi-exclamation-triangle"></i>{{ __('your_account_is_not_active_please_wait_until_the_account_is_activated_by_admin') }}</div>
    </div>
@endif

<div class="topbar">
    <div class="container">
        <div class="topbar__left">
            <div class="topbar__gov">
                <i class="bi bi-bank2"></i>
                {{ __('Powered by') }} <strong>{{ __('Information Department, Government of Sindh') }}</strong>
            </div>
            <div class="topbar__programs">
                <a class="prog-btn prog-btn--pink" href="{{ $links['pink_scooty'] }}" target="_blank" rel="noopener"><i class="bi bi-scooter"></i>{{ __('Apply For Pink Scooty') }}</a>
            </div>
        </div>
        <div class="topbar__links">
            @if ($cms_setting?->footer_phone_no)
                <a href="tel:{{ $cms_setting->footer_phone_no }}"><i class="bi bi-telephone"></i>{{ $cms_setting->footer_phone_no }}</a>
            @endif
            @if ($setting->app_country_type === 'multiple_base')
                <x-iw.menu :label="session('selected_country') && selected_country() ? selected_country()->name : __('all_country')" icon="bi-globe2">
                    <a href="{{ route('website.set.country') }}">{{ __('all_country') }}</a>
                    @foreach ($headerCountries as $country)
                        <a href="{{ route('website.set.country', ['country' => $country->id]) }}">{{ $country->name }}</a>
                    @endforeach
                </x-iw.menu>
            @endif
            @if ($currencyNow)
                <x-iw.menu :label="$currencyNow" icon="bi-cash-coin">
                    @foreach ($headerCurrencies->where('code', '!=', $currencyNow) as $currency)
                        <a href="{{ route('changeCurrency', $currency->code) }}">{{ $currency->code }}</a>
                    @endforeach
                </x-iw.menu>
            @endif
            @if ($languageNow && count($languages) > 1)
                <x-iw.menu :label="$languageNow->name" icon="bi-translate">
                    @foreach ($languages->where('code', '!=', $languageNow->code) as $lang)
                        <a href="{{ route('changeLanguage', $lang->code) }}">{{ $lang->name }}</a>
                    @endforeach
                </x-iw.menu>
            @endif
            <div class="lang-switch notranslate skiptranslate" role="group" aria-label="{{ __('language') }}">
                <button type="button" data-translate="en">EN</button>
                <button type="button" data-translate="sd" lang="sd">سنڌي</button>
                <button type="button" data-translate="ur" lang="ur">اردو</button>
            </div>
        </div>
    </div>
</div>

<header class="site-header" id="siteHeader">
    <div class="container">
        <a href="{{ route('website.home') }}" class="brand" aria-label="{{ config('app.name') }}">
            <img src="{{ iw_asset('images/logo-wordmark.png') }}" alt="{{ config('app.name') }}" width="234" height="26">
        </a>

        <nav class="nav" aria-label="Main">
            @foreach ($menu->where('url', '!=', '/') as $item)
                <a href="{{ $item['url'] }}" @if ($item['external']) target="_blank" rel="noopener" @endif
                    @if ($item['active']) class="is-active" aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="header-actions">
            <button type="button" class="btn btn-ghost btn-sm btn-icon header-icon" data-toggle-panel="siteSearch" aria-label="{{ __('search') }}" aria-expanded="false"><i class="bi bi-search"></i></button>

            @if ($user)
                @if (in_array($role, ['candidate', 'company']))
                    <x-iw.notifications :role="$role" />
                @endif
                <x-iw.menu class="account" :photo="$photo" :label="$user->name" :online="$role === 'candidate' && $user->candidate?->status === 'available'">
                    <span class="menu__title"><strong>{{ $user->name }}</strong>{{ $user->email }}</span>
                    @foreach ($account as [$route, $icon, $label])
                        <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'is-active' : '' }}"><i class="bi {{ $icon }}"></i>{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('logout') }}" data-logout><i class="bi bi-box-arrow-right"></i>{{ __('log_out') }}</a>
                </x-iw.menu>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" hidden>@csrf</form>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm signin-btn" aria-label="{{ __('sign_in') }}"><i class="bi bi-person-circle"></i><span>{{ __('sign_in') }}</span></a>
            @endif

            @if ($verifying && $user)
                <a href="{{ route('logout') }}" data-logout class="btn btn-primary btn-sm">{{ __('log_out') }}</a>
            @elseif ($action)
                <a href="{{ route($action[0]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i>{{ $action[1] }}</a>
            @endif

            <button class="btn btn-sm menu-toggle" id="menuToggle" type="button" aria-expanded="false" aria-controls="drawer">
                <i class="bi bi-list"></i>{{ __('Menu') }}
            </button>
        </div>
    </div>

    <div class="site-search" id="siteSearch" hidden>
        <div class="container">
            <form action="{{ route('website.job') }}" method="GET" role="search" class="search-bar" data-search-form>
                <select name="" class="select" aria-label="{{ __('search') }}" data-search-in>
                    <option value="{{ route('website.job') }}" @selected($searchIn === 'job')>{{ __('jobs') }}</option>
                    <option value="{{ route('website.candidate') }}" @selected($searchIn === 'candidate')>{{ __('candidate') }}</option>
                    <option value="{{ route('website.company') }}" @selected($searchIn === 'company')>{{ __('company') }}</option>
                </select>
                <label class="search-bar__field">
                    <span class="sr-only">{{ __('job_title_keyword') }}</span>
                    <i class="bi bi-search"></i>
                    <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="{{ __('job_title_keyword') }}" autocomplete="off">
                </label>
                <button class="btn btn-primary" type="submit">{{ __('search') }}</button>
            </form>
        </div>
    </div>
</header>

<div class="drawer" id="drawer" aria-hidden="true">
    <div class="drawer__scrim" data-close></div>
    <aside class="drawer__panel" role="dialog" aria-label="{{ __('Menu') }}">
        <div class="drawer__head">
            <img class="drawer__logo" src="{{ iw_asset('images/logo-wordmark.png') }}" alt="{{ config('app.name') }}">
            <button class="btn btn-ghost btn-sm btn-icon" type="button" data-close aria-label="{{ __('Close menu') }}"><i class="bi bi-x-lg"></i></button>
        </div>
        <nav class="drawer__nav" aria-label="Mobile">
            @foreach ($menu as $item)
                <a href="{{ $item['url'] }}" @if ($item['external']) target="_blank" rel="noopener" @endif
                    @if ($item['active']) class="is-active" aria-current="page" @endif><i class="bi {{ $item['icon'] }}"></i>{{ $item['label'] }}</a>
            @endforeach
            @foreach ($extraPages as $page)
                <a href="{{ route('showCustomPage', $page->slug) }}"><i class="bi bi-file-earmark-text"></i>{{ $page->title }}</a>
            @endforeach
            @if ($account)
                <hr>
                @foreach ($account as [$route, $icon, $label])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'is-active' : '' }}"><i class="bi {{ $icon }}"></i>{{ $label }}</a>
                @endforeach
            @endif
        </nav>
        <div class="drawer__foot">
            @if ($cms_setting?->footer_phone_no)
                <a href="tel:{{ $cms_setting->footer_phone_no }}" class="btn btn-ghost btn-block"><i class="bi bi-telephone"></i>{{ $cms_setting->footer_phone_no }}</a>
            @endif
            @if ($action)
                <a href="{{ route($action[0]) }}" class="btn btn-primary btn-block"><i class="bi bi-plus-lg"></i>{{ $action[1] }}</a>
            @endif
            @if ($user)
                <a href="{{ route('logout') }}" data-logout class="btn btn-outline btn-block">{{ __('log_out') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline btn-block">{{ __('sign_in') }}</a>
            @endif
        </div>
    </aside>
</div>
