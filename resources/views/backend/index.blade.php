{{-- The dashboard. The live numbers come from App\Services\Admin\DashboardStats (counted
     every five minutes), the hand-entered ones from DashboardFigures, the charts are drawn by
     public/backend/js/admin-dashboard.js. --}}
@extends('backend.layouts.app')
@section('title')
    {{ __('dashboard') }}
@endsection

@php
    $regions = ['label' => __('Candidate Region'), 'url' => route('candidates.regions'), 'text' => __('View candidates by district')];
    $week = fn ($count) => $count ? __('+:count in the last 7 days', ['count' => number_format($count)]) : __('None new in the last 7 days');
    $sets = [
        'website' => [
            'main' => [
                [__('total_candidates'), $figures['candidates'], null, route('candidate.index')],
                [__('total_employers'), $figures['companies'], null, route('company.index')],
                [__('active_jobs'), $figures['jobs'], null, route('job.index')],
                [__('Visitors'), $figures['visitors'], null, null],
            ],
            'more' => [
                [__('total_verified_users'), $figures['verified_users']],
                [__('all_jobs'), $figures['all_jobs']],
                [__('pending_jobs'), $figures['pending_jobs']],
                [__('expired_jobs'), $figures['expired_jobs']],
                [__('Learn & Earn enrolled candidates'), $figures['learn_enrolled']],
                [__('Courses completed'), $figures['courses_completed']],
                [__('Ongoing courses'), $figures['courses_ongoing']],
            ],
        ],
        'live' => [
            'main' => [
                [__('total_candidates'), number_format($stats['candidates']), $week($stats['week']['candidates']), route('candidate.index')],
                [__('total_employers'), number_format($stats['companies']), $week($stats['week']['companies']), route('company.index')],
                [__('active_jobs'), number_format($stats['jobs']['active']), $week($stats['week']['jobs']), route('job.index')],
                [__('Applications'), number_format($stats['applications']), $week($stats['week']['applications']), route('applied.jobs')],
            ],
            'more' => [
                [__('total_verified_users'), number_format($stats['verified_users'])],
                [__('all_jobs'), number_format($stats['jobs']['all'])],
                [__('pending_jobs'), number_format($stats['jobs']['pending'])],
                [__('expired_jobs'), number_format($stats['jobs']['expired'])],
                [__('Skilled Workers'), number_format($stats['workers'])],
                [__('Courses'), number_format($stats['courses'])],
                [__('Counseling bookings'), number_format($stats['bookings'])],
            ],
        ],
    ];
    $series = [
        'candidates' => __('Candidates'),
        'companies' => __('Companies'),
        'jobs' => __('jobs'),
        'applications' => __('Applications'),
    ];
    $jobStates = [
        ['active', __('Active'), $stats['jobs']['active']],
        ['pending', __('Pending'), $stats['jobs']['pending']],
        ['expired', __('Expired'), $stats['jobs']['expired']],
    ];
    $toDo = array_sum(array_column($waiting, 'count'));
@endphp

@section('breadcrumbs')
    <div class="dash-head">
        <div>
            <h1 class="m-0">{{ __('dashboard') }}</h1>
            <p>{{ now()->format('l, d F Y') }}</p>
        </div>
        <form action="{{ route('admin.dashboard.refresh') }}" method="post">
            @csrf
            <span>{{ __('Live data counted :time', ['time' => $stats['at']->diffForHumans()]) }}</span>
            <button type="submit" class="btn btn-default"><i class="bi bi-arrow-clockwise"></i> {{ __('Count again') }}</button>
        </form>
    </div>
@endsection

@section('content')
    @if ($appSetup->where('status', 0)->count())
        <x-setup-guide />
    @endif

    {{-- Figures: hand-entered or counted --}}
    <section class="card dash-figures" data-figures>
        <div class="card-header dash-bar">
            <h2 class="card-title">{{ __('Figures') }}</h2>
            <div class="ui-switch" role="group" aria-label="{{ __('Figures') }}">
                <button type="button" data-figures-show="website" aria-pressed="true">{{ __('Website figures') }}</button>
                <button type="button" data-figures-show="live" aria-pressed="false">{{ __('Live data') }}</button>
            </div>
        </div>
        @foreach ($sets as $name => $set)
            <div data-figures-set="{{ $name }}" @if ($name !== 'website') hidden @endif>
                <div class="dash-main">
                    @foreach ($set['main'] as [$label, $number, $note, $url])
                        <div class="dash-figure">
                            <span>{{ $label }}</span>
                            <strong>{{ $number }}</strong>
                            @if ($note)
                                <small>{{ $note }}</small>
                            @endif
                            @if ($url)
                                <a href="{{ $url }}" aria-label="{{ $label }}"><i class="bi bi-arrow-up-right"></i></a>
                            @endif
                        </div>
                    @endforeach
                </div>
                <dl class="dash-more">
                    @foreach ($set['more'] as [$label, $number])
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $number }}</dd>
                        </div>
                    @endforeach
                    @if (userCan('candidate.view'))
                        <div>
                            <dt>{{ $regions['label'] }}</dt>
                            <dd><a href="{{ $regions['url'] }}">{{ $regions['text'] }}</a></dd>
                        </div>
                    @endif
                </dl>
                @if ($name === 'website')
                    <p class="dash-note">
                        {{ __('These numbers are entered by hand.') }}
                        @if (userCan('setting.view'))
                            <a href="{{ route('settings.figures') }}">{{ __('Change them') }}</a>
                        @endif
                    </p>
                @endif
            </div>
        @endforeach
    </section>

    <div class="row">
        {{-- New per month --}}
        <div class="col-xl-8">
            <section class="card dash-tall">
                <div class="card-header dash-bar">
                    <h2 class="card-title">{{ __('New each month') }}</h2>
                    <div class="ui-switch" role="group" aria-label="{{ __('New each month') }}">
                        @foreach ($series as $key => $label)
                            <button type="button" data-chart-show="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ ucfirst($label) }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="card-body">
                    <div class="dash-chart" id="monthChart" role="img" aria-label="{{ __('New records in each of the last twelve months. The same numbers are in the table below.') }}"></div>
                    <details class="dash-table">
                        <summary>{{ __('Show as a table') }}</summary>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Month') }}</th>
                                        @foreach ($series as $label)
                                            <th class="text-right">{{ ucfirst($label) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($stats['months']['labels'] as $i => $month)
                                        <tr>
                                            <td>{{ $month }}</td>
                                            @foreach ($series as $key => $label)
                                                <td class="text-right">{{ number_format($stats['months'][$key][$i]) }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            </section>
        </div>

        {{-- Waiting for an admin --}}
        <div class="col-xl-4">
            <section class="card dash-tall">
                <div class="card-header dash-bar">
                    <h2 class="card-title">{{ __('Waiting for you') }}</h2>
                    <span class="badge {{ $toDo ? 'badge-warning' : 'badge-success' }}">{{ $toDo ? number_format($toDo) : __('All done') }}</span>
                </div>
                <ul class="dash-list">
                    @foreach ($waiting as $row)
                        <li>
                            <a href="{{ $row['url'] }}" class="{{ $row['count'] ? '' : 'is-none' }}">
                                <i class="bi bi-{{ $row['icon'] }}"></i>
                                <span>{{ $row['label'] }}</span>
                                <strong>{{ number_format($row['count']) }}</strong>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>

    <div class="row">
        @foreach ([[__('Candidates by district'), $stats['candidate_districts'], __('candidates have no district in their profile.'), userCan('candidate.view') ? route('candidates.regions') : null], [__('Open jobs by district'), $stats['job_districts'], __('open jobs name no district.'), null]] as [$title, $districts, $none, $url])
            <div class="col-lg-6 col-xl-4">
                <section class="card dash-tall">
                    <div class="card-header dash-bar">
                        <h2 class="card-title">{{ $title }}</h2>
                        @if ($url)
                            <a href="{{ $url }}">{{ __('view_all') }}</a>
                        @endif
                    </div>
                    <div class="card-body">
                        @php $most = max([1, ...array_column($districts['top'], 'total')]); @endphp
                        @if ($districts['top'])
                            <ul class="dash-bars">
                                @foreach ($districts['top'] as $row)
                                    <li>
                                        <span>{{ ucwords(strtolower($row['name'])) }}</span>
                                        <strong>{{ number_format($row['total']) }}</strong>
                                        <i style="width: {{ max(0.6, round($row['total'] / $most * 100, 1)) }}%"></i>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="dash-empty">{{ __('no_data_found') }}</p>
                        @endif
                        @if ($districts['more'] || $districts['none'])
                            <p class="dash-note">
                                @if ($districts['more'])
                                    {{ __(':count more districts.', ['count' => number_format($districts['more'])]) }}
                                @endif
                                @if ($districts['none'])
                                    {{ number_format($districts['none']) }} {{ $none }}
                                @endif
                            </p>
                        @endif
                    </div>
                </section>
            </div>
        @endforeach

        {{-- Jobs by status, counseling --}}
        <div class="col-xl-4">
            <section class="card">
                <div class="card-header dash-bar">
                    <h2 class="card-title">{{ __('Jobs by status') }}</h2>
                    <a href="{{ route('job.index') }}">{{ __('all_jobs') }}</a>
                </div>
                <div class="card-body">
                    @if (array_sum(array_column($jobStates, 2)))
                        <div class="dash-split" aria-hidden="true">
                            @foreach ($jobStates as [$state, $label, $total])
                                @if ($total)
                                    <i class="is-{{ $state }}" style="flex-grow: {{ $total }}"></i>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <ul class="dash-legend">
                        @foreach ($jobStates as [$state, $label, $total])
                            <li><i class="is-{{ $state }}"></i> <span>{{ $label }}</span> <strong>{{ number_format($total) }}</strong></li>
                        @endforeach
                    </ul>
                </div>
            </section>
            <section class="card">
                <div class="card-header dash-bar">
                    <h2 class="card-title">{{ __('Next counseling sessions') }}</h2>
                    <a href="{{ route('admin.counseling-bookings.index', ['status' => 'upcoming']) }}">{{ __('view_all') }}</a>
                </div>
                @if ($bookings->isEmpty())
                    <p class="dash-empty">{{ __('No session is booked.') }}</p>
                @else
                    <ul class="dash-list">
                        @foreach ($bookings as $booking)
                            <li>
                                <a href="{{ $booking->counselingSession ? route('admin.counseling-sessions.show', $booking->counselingSession->id) : route('admin.counseling-bookings.index') }}">
                                    <span>
                                        {{ $booking->candidate?->user?->name ?? '-' }}
                                        <small>{{ __('with :name', ['name' => $booking->counselingSession?->counselor?->user?->name ?? '-']) }}</small>
                                    </span>
                                    <span class="dash-when">
                                        {{ $booking->booking_date?->format('d M') }}
                                        <small>{{ \Carbon\Carbon::parse($booking->start_time)->format('h:i A') }}</small>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>

    <section class="card">
        <div class="card-header dash-bar">
            <h2 class="card-title">{{ __('recently_published_jobs') }}</h2>
            <a href="{{ route('job.index') }}" class="btn btn-default">{{ __('view_all') }}</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>{{ __('title') }}</th>
                        <th>{{ __('company') }}</th>
                        <th>{{ __('experience') }}</th>
                        <th>{{ __('job_type') }}</th>
                        <th>{{ __('status') }}</th>
                        <th>{{ __('created_time') }}</th>
                        <th class="text-right">{{ __('action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latest_jobs as $latest)
                        <tr>
                            <td><a class="dash-strong" href="{{ route('job.show', $latest->id) }}">{{ $latest->title }}</a></td>
                            <td>{{ $latest->company?->user?->name ?? ($latest->company_name ?: '-') }}</td>
                            <td>{{ $latest->experience?->name ?? '-' }}</td>
                            <td>{{ $latest->job_type?->name ?? '-' }}</td>
                            <td>
                                <span class="badge badge-{{ ['active' => 'success', 'pending' => 'warning'][$latest->status] ?? 'secondary' }}">{{ ucfirst($latest->status) }}</span>
                            </td>
                            <td class="text-muted text-nowrap">{{ $latest->created_at?->diffForHumans() }}</td>
                            <td class="text-right">
                                <a href="{{ route('job.show', $latest->id) }}" class="btn btn-default" aria-label="{{ __('view') }}: {{ $latest->title }}"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5"><x-not-found message="{{ __('no_data_found') }}" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header dash-bar">
            <h2 class="card-title">{{ __('latest_users') }}</h2>
            <div class="dash-actions">
                <a href="{{ route('candidate.index') }}" class="btn btn-default">{{ __('view_all_candidates') }}</a>
                <a href="{{ route('company.index') }}" class="btn btn-default">{{ __('view_all_company') }}</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('name') }}</th>
                        <th>{{ __('email') }}</th>
                        <th>{{ __('role') }}</th>
                        <th>{{ __('status') }}</th>
                        @if ($email_verification)
                            <th>{{ __('email_verification') }}</th>
                        @endif
                        <th>{{ __('created_time') }}</th>
                        <th class="text-right">{{ __('action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $row)
                        @php
                            $page = match (true) {
                                $row->role === 'company' && $row->company => route('company.show', $row->company->id),
                                $row->role === 'counselor' => route('admin.counselors.index', ['keyword' => $row->email]),
                                (bool) $row->candidate => route('candidate.show', $row->candidate->id),
                                default => null,
                            };
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                @if ($page)
                                    <a class="dash-strong" href="{{ $page }}">{{ $row->name }}</a>
                                @else
                                    {{ $row->name }}
                                @endif
                            </td>
                            <td>{{ $row->email }}</td>
                            <td><span class="badge badge-{{ $row->role === 'company' ? 'info' : 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $row->role)) }}</span></td>
                            <td><span class="badge badge-{{ $row->status ? 'success' : 'warning' }}">{{ $row->status ? __('active') : __('inactive') }}</span></td>
                            @if ($email_verification)
                                <td>{{ $row->email_verified_at ? __('verified') : __('not_verified') }}</td>
                            @endif
                            <td class="text-muted text-nowrap">{{ $row->created_at?->diffForHumans() }}</td>
                            <td class="text-right">
                                @if ($page)
                                    <a href="{{ $page }}" class="btn btn-default" aria-label="{{ __('view') }}: {{ $row->name }}"><i class="bi bi-eye"></i></a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5"><x-not-found message="{{ __('no_data_found') }}" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section('script')
    <script>
        window.dashboardMonths = @json($stats['months']);
    </script>
    <script src="{{ asset('backend/js/admin-dashboard.js') }}?v={{ @filemtime(public_path('backend/js/admin-dashboard.js')) }}"></script>
@endsection
