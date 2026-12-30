{{-- /jobs and /jobs/category/{slug}: search, filters and the list --}}
@php
    $slug = Route::current()->parameter('category');
    $category = $slug ? $categories->firstWhere('slug', $slug) : null;
    $list = $all_jobs && count($all_jobs) ? collect($all_jobs) : $jobs->getCollection();
    $lastId = $list->pluck('id')->filter()->last() ?? 0;
    $flag = fn ($name) => in_array(request($name), [0, 1, '0', '1'], true) ? (int) request($name) : null;
    $min = is_string(request('price_min')) ? request('price_min') : '';
    $max = is_string(request('price_max')) ? request('price_max') : '';
    $grid = ($_COOKIE['iw_jobs_view'] ?? 'list') === 'grid';
    $without = fn (...$names) => request()->fullUrlWithoutQuery([...$names, 'page']);

    // [text, address without this filter]
    $active = array_filter([
        request('keyword') ? [__('search').': '.request('keyword'), $without('keyword')] : null,
        request('location') ? [__('location').': '.request('location'), $without('location', 'lat', 'long')] : null,
        $slug ? [__('category').': '.($category?->name ?? '-'), route('website.job', request()->except('page'))] : null,
        request('job_type') ? [request('job_type'), $without('job_type')] : null,
        $min !== '' || $max !== '' ? [__('salary').' '.$min.' – '.$max, $without('price_min', 'price_max')] : null,
        $flag('is_internship') !== null ? [$flag('is_internship') ? __('Internships only') : __('Regular jobs only'), $without('is_internship')] : null,
        $flag('is_women_only') !== null ? [$flag('is_women_only') ? __('Women only') : __('Open to everyone'), $without('is_women_only')] : null,
        request('is_remote') ? [__('remote_job'), $without('is_remote')] : null,
        is_string(request('tag')) && request('tag') ? ['#'.request('tag'), $without('tag')] : null,
        request('company') ? [__('company').': '.request('company'), $without('company')] : null,
    ]);
    $salaries = [
        ['', '', __('Any salary')],
        ['', '10000', __('Up to :amount', ['amount' => '10,000'])],
        ['10000', '100000', '10,000 – 100,000'],
        ['100000', '', __(':amount and above', ['amount' => '100,000'])],
    ];
@endphp

<form action="{{ $slug ? route('website.job.category.slug', $slug) : route('website.job') }}" method="GET" id="job_search_form" data-all="{{ route('website.job') }}" data-category="{{ route('website.job.category.slug', ':slug') }}">
    @foreach (['tag', 'company', 'experience', 'education', 'job_role', 'skills'] as $kept)
        @if (is_string(request($kept)) && request($kept) !== '')<input type="hidden" name="{{ $kept }}" value="{{ request($kept) }}">@endif
    @endforeach

    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="$category?->name ?? __('find_job')" :links="$slug ? [[__('find_job'), route('website.job')]] : []" />
            <x-iw.banner icon="bi-search" :tag="__('find_job')" photo="find-job.webp"
                :title="$category ? e($category->name).' <span>'.e(__('jobs')).'</span>' : e(__('Opportunities')).' <span>'.e(__('Across Sindh')).'</span>'"
                :sub="__('From cities to small towns — jobs for everyone. Build your future with the right opportunity.')"
                :stats="[[number_format(livejob()), __('live_job')], [__('Govt & Pvt'), __('Sectors')], [__('Free'), __('To apply')]]">
                @if ($sample = $list->first(fn ($job) => empty($job->job_provider)))
                    <div class="pbc pb-float" style="bottom: 30px; left: -30px; width: 240px">
                        <div class="pbc--row">
                            <div class="avatar">@if ($sample->company)<img src="{{ $sample->company->logo_url }}" alt="">@else<i class="bi bi-briefcase"></i>@endif</div>
                            <div><strong>{{ Str::limit($sample->title, 40) }}</strong><small>{{ Str::limit($sample->company?->user?->name ?: $sample->company_name, 30) }}</small></div>
                        </div>
                    </div>
                @endif
            </x-iw.banner>

            @if ($setting->app_country_type != 'single_base' && session('selected_country') && selected_country()?->name !== currentLocation())
                <div class="alert-card mt-4" id="countryNote">
                    <i class="bi bi-globe2"></i>
                    <div>
                        <strong>{{ __('selected_location') }}: {{ selected_country()?->name ?: 'N/A' }}</strong> · {{ __('current_location') }}: {{ currentLocation() ?: 'N/A' }}<br>
                        {!! __('You_are_searching_for_jobs_from_current_but_your_selected_location_is_selected_and_we_have_found_results_matching_your_criteria', ['current' => e(currentLocation() ?: 'N/A'), 'selected' => e(selected_country()?->name ?: 'N/A'), 'total' => $jobs->total()]) !!}
                        <a href="{{ route('website.set.country') }}">{{ __('view_all') }}</a>
                    </div>
                </div>
            @endif

            <div class="search-bar page-search" role="search">
                <x-iw.keyword-field />
                <span class="search-bar__divider"></span>
                <x-iw.location-field />
                <button class="btn btn-primary" type="submit">{{ __('search_job') }}</button>
            </div>
        </div>
    </section>

    <x-iw.ad page="job_page_ad" code="job_page_fat_ad_after_filter_section" />

    <section class="section--sm">
        <div class="container listing">
            <aside class="card filters" id="filters" aria-label="{{ __('filter') }}">
                <div class="filters__head">
                    <h2>{{ __('filter') }}</h2>
                    <div class="row">
                        <a class="btn btn-ghost btn-sm" href="{{ route('website.job') }}">{{ __('Clear all') }}</a>
                        <button class="btn btn-ghost btn-sm btn-icon filter-close" type="button" aria-label="{{ __('close') }}" data-filters-close><i class="bi bi-x-lg"></i></button>
                    </div>
                </div>

                <div class="filter-group">
                    <h3>{{ __('job_type') }}</h3>
                    <label class="check"><input type="radio" name="job_type" value="" @checked(! request('job_type'))> {{ __('all') }}</label>
                    @foreach ($job_types as $type)
                        <label class="check"><input type="radio" name="job_type" value="{{ $type->name }}" @checked(request('job_type') === $type->name)> {{ $type->name }}</label>
                    @endforeach
                </div>

                <div class="filter-group">
                    <h3>{{ __('Opportunities') }}</h3>
                    <label class="check"><input type="checkbox" name="is_internship" value="1" @checked($flag('is_internship') === 1)> {{ __('Internships only') }}</label>
                    <label class="check"><input type="checkbox" name="is_women_only" value="1" @checked($flag('is_women_only') === 1)> {{ __('Women only') }}</label>
                    <label class="check"><input type="checkbox" name="is_remote" value="1" @checked(request('is_remote'))> {{ __('remote_job') }}</label>
                </div>

                <div class="filter-group">
                    <h3>{{ __('salary') }} ({{ currentCurrencyCode() }})</h3>
                    @foreach ($salaries as [$from, $to, $label])
                        <label class="check"><input type="radio" data-salary="{{ $from }},{{ $to }}" name="salary_range" form="noForm" @checked($min === $from && $max === $to)> {{ $label }}</label>
                    @endforeach
                    <div class="range-inputs">
                        <input class="input" type="number" min="0" name="price_min" id="price_min" value="{{ $min }}" placeholder="{{ __('Min') }}" aria-label="{{ __('min_salary') }}">
                        <input class="input" type="number" min="0" name="price_max" id="price_max" value="{{ $max }}" placeholder="{{ __('Max') }}" aria-label="{{ __('max_salary') }}">
                    </div>
                </div>

                <div class="filter-group">
                    <h3>{{ __('category') }}</h3>
                    <div class="input-icon filter-search"><i class="bi bi-search"></i><input class="input" type="text" placeholder="{{ __('Search category') }}" aria-label="{{ __('Search category') }}" data-list-filter="#categoryList" form="noForm"></div>
                    <div class="filter-group__scroll" id="categoryList">
                        <label class="check"><input type="radio" data-slug="" name="category_choice" form="noForm" @checked(! $slug)> {{ __('all_category') }}</label>
                        @foreach ($categories as $item)
                            <label class="check"><input type="radio" data-slug="{{ $item->slug }}" name="category_choice" form="noForm" @checked($item->slug === $slug)> {{ $item->name }}</label>
                        @endforeach
                    </div>
                </div>

                <div class="filters__foot"><button class="btn btn-primary btn-block" type="submit">{{ __('apply_filter') }}</button></div>
            </aside>
            <div class="filters-scrim" id="filtersScrim" hidden></div>

            <div>
                @if (count($featured_jobs))
                    <div class="section-head mb-4"><h2 class="card-title mb-0">{{ __('featured_jobs') }}</h2></div>
                    <div class="card-scroll mb-6">
                        @foreach ($featured_jobs as $job)<x-iw.job-card :job="$job" />@endforeach
                    </div>
                    <x-iw.ad page="job_page_ad" code="job_page_fat_ad_after_featured_section" />
                @endif

                <div class="toolbar">
                    <p class="toolbar__count"><strong>{{ number_format($jobs->total()) }}</strong> {{ __('jobs') }}</p>
                    <div class="toolbar__right">
                        <button class="btn btn-outline btn-sm filter-open" type="button" data-filters-open><i class="bi bi-sliders"></i>{{ __('filter') }}@if (count($active)) <span class="badge">{{ count($active) }}</span>@endif</button>
                        <div class="view-toggle" role="group" aria-label="{{ __('View') }}">
                            <button type="button" data-jobs-view="list" class="{{ $grid ? '' : 'is-active' }}" aria-label="{{ __('List') }}"><i class="bi bi-list-ul"></i></button>
                            <button type="button" data-jobs-view="grid" class="{{ $grid ? 'is-active' : '' }}" aria-label="{{ __('Grid') }}"><i class="bi bi-grid"></i></button>
                        </div>
                    </div>
                </div>

                @if ($active)
                    <div class="active-filters">
                        @foreach ($active as [$label, $url])
                            <a class="chip" href="{{ $url }}" aria-label="{{ __('Remove filter') }}: {{ $label }}">{{ $label }} <i class="bi bi-x-lg"></i></a>
                        @endforeach
                    </div>
                @endif

                @if ($list->isNotEmpty())
                    <div class="job-list {{ $grid ? 'is-grid' : '' }}" id="jobList">
                        @foreach ($list as $job)
                            @if ($grid)<x-iw.job-card :job="$job" />@else<x-iw.job-row :job="$job" />@endif
                        @endforeach
                    </div>
                    <div class="text-center mt-8">
                        <button type="button" class="btn btn-outline" id="load-more-button" data-page="1" data-id="{{ $lastId }}">{{ __('load_more') }}</button>
                    </div>
                @else
                    <div class="card"><x-iw.empty icon="bi-search" :title="__('no_data_found')" :message="__('Try another word, place or filter.')">
                        <a class="btn btn-soft btn-sm" href="{{ route('website.job') }}">{{ __('View all jobs') }}</a>
                    </x-iw.empty></div>
                @endif
            </div>
        </div>
    </section>
</form>

<x-iw.ad code="home_page_center" />
@include('frontend.partials.newsletter')

@section('script')
    <script>
        (function() {
            var form = document.getElementById('job_search_form');
            var wide = window.matchMedia('(min-width: 1025px)');

            // the category is part of the address: /jobs/category/{slug}
            function setCategory(slug) {
                form.action = slug ? form.dataset.category.replace(':slug', slug) : form.dataset.all;
            }

            form.addEventListener('change', function(e) {
                var input = e.target;
                if (input.dataset.salary !== undefined) {
                    var range = input.dataset.salary.split(',');
                    form.price_min.value = range[0];
                    form.price_max.value = range[1];
                }
                if (input.dataset.slug !== undefined) setCategory(input.dataset.slug);
                // on a phone the filters are a panel with its own button
                if (wide.matches && (input.type === 'radio' || input.type === 'checkbox')) form.requestSubmit();
            });

            // keep the address short: leave empty fields out
            form.addEventListener('submit', function() {
                [].forEach.call(form.elements, function(el) { if (el.name && el.type !== 'radio' && el.type !== 'checkbox' && el.value === '') el.disabled = true; });
                [].forEach.call(form.querySelectorAll('input[name=job_type][value=""]'), function(el) { el.disabled = true; });
            });
            window.addEventListener('pageshow', function() { [].forEach.call(form.elements, function(el) { el.disabled = false; }); });

            document.querySelectorAll('[data-jobs-view]').forEach(function(button) {
                button.addEventListener('click', function() {
                    document.cookie = 'iw_jobs_view=' + button.dataset.jobsView + '; path=/; max-age=31536000; samesite=lax';
                    location.reload();
                });
            });

            var more = document.getElementById('load-more-button');
            if (more) more.addEventListener('click', function() {
                var params = new URLSearchParams(location.search);
                params.set('page', more.dataset.page);
                params.set('id', more.dataset.id);
                @if ($slug) params.set('category', @js($slug)); @endif
                more.disabled = true;
                more.textContent = @js(__('loading').'...');
                fetch(@js(url('/loadmore')) + '?' + params).then(function(r) { if (!r.ok) throw r; return r.text(); }).then(function(html) {
                    var box = document.createElement('div');
                    box.innerHTML = html;
                    var marker = box.querySelector('#get-id-page');
                    var next = marker ? parseInt(marker.dataset.id) || 0 : 0;
                    if (marker) marker.remove();
                    if (!box.children.length) {
                        more.textContent = @js(__('no_more_jobs'));
                        return;
                    }
                    document.getElementById('jobList').append(...box.childNodes);
                    IW.reveal();
                    more.dataset.id = next;
                    if (!next) more.dataset.page = parseInt(more.dataset.page) + 1;
                    more.disabled = false;
                    more.textContent = @js(__('load_more'));
                }).catch(function() {
                    more.disabled = false;
                    more.textContent = @js(__('load_more'));
                });
            });
        })();
    </script>
@endsection
