@extends('frontend.layouts.native')

@php
    $viewer = auth()->user();
    $rider = $viewer?->role === 'rider';
    $profession = is_scalar(request('profession_id')) ? (string) request('profession_id') : '';
    $city = is_string(request('location')) ? request('location') : '';
    $popularIds = Cache::remember('iw_labour_professions', 3600, fn () => \App\Models\SkilledLabour::onWebsite()->whereNotNull('profession_id')
        ->selectRaw('profession_id, count(*) as people')->groupBy('profession_id')->orderByDesc('people')->limit(10)->pluck('profession_id')->all());
@endphp

@section('title', __('Skilled Labour'))
@section('description', __('Explore and hire skilled workers across Sindh easily — electricians, plumbers, drivers and more.'))
@section('og:image', iw_asset('images/banners/jobs-banner.webp'))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="__('Skilled Labour')" />
            <x-iw.banner icon="bi-tools" :tag="__('Skilled Labour')" new photo="jobs-banner.webp" position="88%"
                :title="e(__('Skilled Labour')).' <span>'.e(__('From All Over Sindh')).'</span>'"
                :sub="__('Explore and hire skilled workers across Sindh easily — electricians, plumbers, drivers and more.')"
                :stats="[[\App\Services\Website\PublicFigures::text('workers'), __('Registered Skilled Workers')], [number_format($professions->count()), __('Trades')], [__('No fee'), __('To hire')]]">
                <div class="pb-tiles pb-float" style="position: absolute; top: 22px; left: 0; grid-template-columns: repeat(3, auto); gap: 8px">
                    @foreach ([['bi-lightning-charge', __('Electrician')], ['bi-wrench-adjustable', __('Plumber')], ['bi-hammer', __('Carpenter')]] as [$icon, $label])
                        <div class="pb-tile pb-tile--label"><i class="bi {{ $icon }}"></i>{{ $label }}</div>
                    @endforeach
                </div>
            </x-iw.banner>
        </div>
    </section>

    <section class="section--sm">
        <div class="container">
            <form class="card people-filter" action="{{ route('skilled-labour.index') }}" method="GET" role="search">
                <div class="people-filter__row people-filter__row--3">
                    <select class="select" name="profession_id" aria-label="{{ __('profession') }}">
                        <option value="">{{ __('select_profession') }}</option>
                        @foreach ($professions as $item)<option value="{{ $item->id }}" @selected($profession === (string) $item->id)>{{ $item->name }}</option>@endforeach
                    </select>
                    <select class="select" name="location" aria-label="{{ __('city') }}">
                        <option value="">{{ __('select_city') }}</option>
                        @foreach (\App\Models\SkilledLabour::cities() as $item)<option value="{{ $item }}" @selected($city === $item)>{{ $item }}</option>@endforeach
                    </select>
                    <div class="people-filter__buttons">
                        <button class="btn btn-primary" type="submit">{{ __('Find Workers') }}</button>
                        <a class="btn btn-outline" href="{{ route('skilled-labour.index') }}">{{ __('clear') }}</a>
                    </div>
                </div>
            </form>

            @unless ($rider)<x-iw.popular-professions :professions="$professions" :ids="$popularIds" param="profession_id" />@endunless

            <div class="toolbar">
                @if ($rider)
                    <p class="toolbar__count"><strong>{{ number_format($labors->total()) }}</strong> {{ trans_choice('labourer you registered|labourers you registered', $labors->total()) }}</p>
                @else
                    <p class="toolbar__count"><strong>{{ __('Skilled workers') }}</strong></p>
                @endif
                @if ($rider)
                    <a class="btn btn-primary btn-sm" href="{{ route('skilled-labour.create') }}"><i class="bi bi-plus-lg"></i>{{ __('Add New Labor') }}</a>
                @elseif ($viewer?->role === 'candidate')
                    <a class="btn btn-outline btn-sm" href="{{ route('candidate.skilled-labour.show') }}"><i class="bi bi-person-plus"></i>{{ __('List as Skilled Labour') }}</a>
                @elseif (! $viewer)
                    <a class="btn btn-outline btn-sm" href="{{ route('register') }}"><i class="bi bi-person-plus"></i>{{ __('Register as skilled worker') }}</a>
                @endif
            </div>

            @if ($labors->isNotEmpty())
                <div class="grid grid-3">@foreach ($labors as $labor)<x-iw.labour-card :labor="$labor" />@endforeach</div>
            @else
                <div class="card"><x-iw.empty icon="bi-search" :title="__('No skilled workers found')" :message="$rider && ! request()->query() ? null : __('Try another profession or city.')">
                    @if ($rider)
                        <a class="btn btn-soft btn-sm" href="{{ route('skilled-labour.create') }}">{{ __('Add New Labor') }}</a>
                    @else
                        <a class="btn btn-soft btn-sm" href="{{ route('skilled-labour.index') }}">{{ __('View all workers') }}</a>
                    @endif
                </x-iw.empty></div>
            @endif

            {{ $labors->withQueryString()->links('vendor.pagination.frontend') }}
        </div>
    </section>

    @unless ($rider)
        <section class="section section--muted">
            <div class="container">
                <div class="section-head section-head--center"><div class="eyebrow">{{ __('How it works') }}</div><h2>{{ __('Hire skilled workers in 3 steps') }}</h2></div>
                <div class="grid grid-3">
                    @foreach ([
                        ['bi-search', __('Search by profession'), __('Pick a trade and a city to see approved workers near you.')],
                        ['bi-person-vcard', __('Review the profile'), __('Check the profession, the city and the wage per day before you decide.')],
                        ['bi-telephone', __('Hire directly'), __('Accept the terms, see the phone number and call the worker — no fees, no commission.')],
                    ] as [$icon, $title, $text])
                        <div class="card step reveal"><span class="step__num">0{{ $loop->iteration }}</span><span class="icon-box {{ $loop->last ? 'icon-box--green' : '' }}"><i class="bi {{ $icon }}"></i></span><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
                    @endforeach
                </div>
            </div>
        </section>
    @endunless

    <div class="modal" id="labourModal" role="dialog" aria-modal="true" aria-label="{{ __('Labor Details') }}" hidden>
        <div class="modal__box people-modal">
            <button type="button" class="btn btn-ghost btn-sm btn-icon modal__close" data-modal-close aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>
            <div id="labourModalBody"></div>
        </div>
    </div>
@endsection

@section('script')
    @include('skilledLabor.partials.details-script')
    <script>
        (function() {
            var body = document.getElementById('labourModalBody'), busy = false;

            document.addEventListener('click', function(e) {
                var link = e.target.closest('[data-labour]');
                if (!link || e.ctrlKey || e.metaKey || e.shiftKey) return;
                e.preventDefault();
                if (busy) return;
                busy = true;
                fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function(r) { if (!r.ok) throw r; return r.text(); })
                    .then(function(html) {
                        body.innerHTML = html;
                        if (link.dataset.labour === 'hire') IWLabour.askForPhone(body.querySelector('[data-labour-box]'));
                        IW.openModal('labourModal');
                        body.parentElement.scrollTop = 0;
                        body.parentElement.querySelector('.modal__close').focus();
                    })
                    .catch(function() { toastr.error(@js(__('Error loading labor details'))); })
                    .finally(function() { busy = false; });
            });

            document.querySelectorAll('form[data-confirm]').forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    Swal.fire({
                        title: form.dataset.confirm, icon: 'warning', showCancelButton: true,
                        confirmButtonColor: '#E05151', confirmButtonText: @js(__('delete')), cancelButtonText: @js(__('cancel')),
                    }).then(function(result) { if (result.value) form.submit(); });
                });
            });
        })();
    </script>
@endsection
