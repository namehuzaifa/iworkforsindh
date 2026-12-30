@extends('frontend.layouts.native')

@php
    $meta = metaData('candidates');
    $viewer = auth('user')->user();
    $value = fn ($name) => is_string(request($name)) || is_int(request($name)) ? (string) request($name) : '';
    $picked = array_values(array_filter((array) request('skills'), 'is_string'));
    $people = $candidates->getCollection()->filter(fn ($candidate) => $candidate->user);
    if ($viewer?->role === 'company') {
        $people->load('resumes:id,candidate_id');
    }
    $list = ($_COOKIE['iw_people_view'] ?? 'grid') === 'list';
    $without = fn (...$names) => request()->fullUrlWithoutQuery([...$names, 'page', 'status']);
    $more = $value('experience') !== '' || $value('education') !== '' || $picked || request('is_remote');

    // [text, address without this filter]
    $active = array_filter([
        $value('keyword') !== '' ? [__('keyword').': '.$value('keyword'), $without('keyword')] : null,
        $value('profession') !== '' ? [__('profession').': '.($professions->firstWhere('id', $value('profession'))?->name ?? '-'), $without('profession')] : null,
        $value('location') !== '' && $value('lat') !== '' ? [__('location').': '.$value('location'), $without('location', 'lat', 'long')] : null,
        $value('country') !== '' ? [__('country').': '.$value('country'), $without('country')] : null,
        ! in_array($value('experience'), ['', 'all']) ? [__('experience').': '.$value('experience'), $without('experience')] : null,
        ! in_array($value('education'), ['', 'all']) ? [__('education').': '.$value('education'), $without('education')] : null,
        $picked ? [__('skills').': '.implode(', ', $picked), $without('skills')] : null,
        ! in_array($value('gender'), ['', 'all']) ? [__('gender').': '.$value('gender'), $without('gender')] : null,
        ! in_array($value('sortby'), ['', 'latest']) ? [__('sortby').': '.$value('sortby'), $without('sortby')] : null,
    ]);

    $total = Cache::remember('iw_candidates_total', 600, fn () => \App\Models\Candidate::count());
    $popularIds = Cache::remember('iw_candidates_professions', 3600, fn () => \App\Models\Candidate::where('visibility', 1)->where('status', 'available')->whereNotNull('profession_id')
        ->selectRaw('profession_id, count(*) as people')->groupBy('profession_id')->orderByDesc('people')->limit(10)->pluck('profession_id')->all());
    $sample = $people->first(fn ($candidate) => $candidate->profession);
@endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="__('candidates')" />
            <x-iw.banner icon="bi-people" :tag="__('find_candidates')" photo="candidates.webp"
                :title="e(__('Discover Better')).' <span>'.e(__('Career Opportunities')).'</span>'"
                :sub="__('Connect with top employers and take the next step in your professional journey with iWork4Sindh.')"
                :stats="[[number_format($total), __('candidates')], [number_format($professions->count()), __('Professions')], [__('All Sindh'), __('Districts')]]">
                @if ($sample)
                    <div class="pbc pb-float" style="top: 30px; left: 0; width: 210px">
                        <div class="pbc--row">
                            <span class="icon-box"><i class="bi bi-person-vcard"></i></span>
                            <div><strong>{{ Str::limit($sample->profession->name, 34) }}</strong><small>{{ collect([$sample->district, $sample->experience?->name])->filter()->implode(' · ') }}</small></div>
                        </div>
                        <div style="margin-top: 8px"><span class="status-dot">{{ __('i_am_available') }}</span></div>
                    </div>
                @endif
            </x-iw.banner>
        </div>
    </section>

    <section class="section--sm">
        <div class="container">
            <form class="card people-filter" action="{{ route('website.candidate') }}" method="GET" id="peopleFilter" role="search">
                @foreach (['gender', 'country', 'sortby', 'language'] as $kept)
                    @if ($value($kept) !== '')<input type="hidden" name="{{ $kept }}" value="{{ $value($kept) }}">@endif
                @endforeach
                <div class="people-filter__row people-filter__row--4">
                    <div class="input-icon"><i class="bi bi-search"></i><input class="input" type="text" name="keyword" value="{{ $value('keyword') }}" placeholder="{{ __('Search by name') }}" aria-label="{{ __('keyword') }}"></div>
                    <select class="select" name="profession" aria-label="{{ __('profession') }}">
                        <option value="">{{ __('select_profession') }}</option>
                        @foreach ($professions as $profession)<option value="{{ $profession->id }}" @selected($value('profession') === (string) $profession->id)>{{ $profession->name }}</option>@endforeach
                    </select>
                    <x-iw.location-field />
                    <div class="people-filter__buttons">
                        <button class="btn btn-outline people-filter__toggle" type="button" data-toggle-panel="moreFilters" aria-expanded="{{ $more ? 'true' : 'false' }}"><i class="bi bi-sliders"></i>{{ __('filter') }}</button>
                        <button class="btn btn-primary" type="submit">{{ __('search_candidates') }}</button>
                    </div>
                </div>
                <div class="people-filter__more" id="moreFilters" @unless ($more) hidden @endunless>
                    <select class="select" name="experience" aria-label="{{ __('experience') }}">
                        <option value="">{{ __('Any experience') }}</option>
                        @foreach ($experiences as $experience)<option value="{{ $experience->name }}" @selected($value('experience') === $experience->name)>{{ $experience->name }}</option>@endforeach
                    </select>
                    <select class="select" name="education" aria-label="{{ __('education') }}">
                        <option value="">{{ __('Any education') }}</option>
                        @foreach ($educations as $education)<option value="{{ $education->name }}" @selected($value('education') === $education->name)>{{ $education->name }}</option>@endforeach
                    </select>
                    <button class="select" type="button" data-modal-open="skillsPicker" aria-haspopup="dialog">{{ __('skills') }}<span class="badge" id="skillsCount" @unless ($picked) hidden @endunless>{{ count($picked) }}</span></button>
                    <label class="switch"><input type="checkbox" name="is_remote" value="1" @checked(request('is_remote'))><span></span>{{ __('remote_job') }}</label>
                </div>

                <div class="modal" id="skillsPicker" role="dialog" aria-modal="true" aria-labelledby="skillsPickerTitle" hidden>
                    <div class="modal__box">
                        <button type="button" class="btn btn-ghost btn-sm btn-icon modal__close" data-modal-close aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>
                        <h2 id="skillsPickerTitle">{{ __('skills') }}</h2>
                        <div class="input-icon filter-search"><i class="bi bi-search"></i><input class="input" type="text" form="noForm" placeholder="{{ __('Search skill') }}" aria-label="{{ __('Search skill') }}" data-list-filter="#skillsList"></div>
                        <div class="pick-list" id="skillsList">
                            @foreach ($skills->sortByDesc(fn ($skill) => in_array($skill->name, $picked, true)) as $skill)
                                <label class="check"><input type="checkbox" name="skills[]" value="{{ $skill->name }}" @checked(in_array($skill->name, $picked, true))> {{ $skill->name }}</label>
                            @endforeach
                        </div>
                        <div class="form-actions">
                            <button class="btn btn-ghost" type="button" id="skillsClear">{{ __('clear') }}</button>
                            <button class="btn btn-primary" type="submit">{{ __('apply_filter') }}</button>
                        </div>
                    </div>
                </div>
            </form>

            <x-iw.popular-professions :professions="$professions" :ids="$popularIds" param="profession" />

            <div class="toolbar">
                <p class="toolbar__count"><strong>{{ number_format($candidates->total()) }}</strong> {{ __('candidates') }}</p>
                <div class="toolbar__right">
                    @guest('user')<a class="btn btn-outline btn-sm" href="{{ route('register') }}"><i class="bi bi-person-plus"></i>{{ __('Join as Candidate') }}</a>@endguest
                    <div class="view-toggle" role="group" aria-label="{{ __('View') }}">
                        <button type="button" data-people-view="grid" class="{{ $list ? '' : 'is-active' }}" aria-pressed="{{ $list ? 'false' : 'true' }}" aria-label="{{ __('Grid') }}"><i class="bi bi-grid"></i></button>
                        <button type="button" data-people-view="list" class="{{ $list ? 'is-active' : '' }}" aria-pressed="{{ $list ? 'true' : 'false' }}" aria-label="{{ __('List') }}"><i class="bi bi-list-ul"></i></button>
                    </div>
                </div>
            </div>

            @if ($active)
                <div class="active-filters" aria-label="{{ __('active_filter') }}">
                    @foreach ($active as [$label, $url])
                        <a class="chip" href="{{ $url }}" aria-label="{{ __('Remove filter') }}: {{ $label }}">{{ $label }} <i class="bi bi-x-lg"></i></a>
                    @endforeach
                    <a class="chip" href="{{ route('website.candidate') }}">{{ __('Clear all') }}</a>
                </div>
            @endif

            @if ($people->isNotEmpty())
                <div class="grid grid-3 people-grid {{ $list ? 'is-list' : '' }}" id="peopleList">
                    @foreach ($people as $candidate)<x-iw.candidate-card :candidate="$candidate" />@endforeach
                </div>
            @else
                <div class="card"><x-iw.empty icon="bi-search" :title="__('no_data_found')" :message="__('Try another name, profession or filter.')">
                    <a class="btn btn-soft btn-sm" href="{{ route('website.candidate') }}">{{ __('View all candidates') }}</a>
                </x-iw.empty></div>
            @endif

            @if (request('perpage') != 'all' && $candidates->total() > $candidates->count())
                {{ $candidates->links('vendor.pagination.frontend') }}
            @endif
        </div>
    </section>

    @include('frontend.partials.newsletter')
    <x-iw.candidate-profile />
@endsection

@section('script')
    <script>
        (function() {
            var form = document.getElementById('peopleFilter'), list = document.getElementById('peopleList');
            var count = document.getElementById('skillsCount'), skills = form.querySelectorAll('input[name="skills[]"]');

            function countSkills() {
                var n = Array.from(skills).filter(function(box) { return box.checked; }).length;
                count.textContent = n;
                count.hidden = !n;
            }
            document.getElementById('skillsList').addEventListener('change', countSkills);
            document.getElementById('skillsClear').addEventListener('click', function() {
                skills.forEach(function(box) { box.checked = false; });
                countSkills();
            });

            // keep the address short: leave empty fields out
            form.addEventListener('submit', function() {
                Array.from(form.elements).forEach(function(el) { if (el.name && el.type !== 'checkbox' && el.value === '') el.disabled = true; });
            });
            window.addEventListener('pageshow', function() { Array.from(form.elements).forEach(function(el) { el.disabled = false; }); countSkills(); });

            document.querySelectorAll('[data-people-view]').forEach(function(button, i, all) {
                button.addEventListener('click', function() {
                    document.cookie = 'iw_people_view=' + button.dataset.peopleView + '; path=/; max-age=31536000; samesite=lax';
                    all.forEach(function(other) {
                        other.classList.toggle('is-active', other === button);
                        other.setAttribute('aria-pressed', String(other === button));
                    });
                    if (list) list.classList.toggle('is-list', button.dataset.peopleView === 'list');
                });
            });
        })();
    </script>
@endsection
