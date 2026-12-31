@extends('backend.settings.setting-layout')

@section('title')
    {{ __('Website Figures') }}
@endsection

@section('breadcrumbs')
    <div class="row mb-2 mt-4">
        <div class="col-sm-6">
            <h1 class="m-0">{{ __('Website Figures') }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('home') }}</a></li>
                <li class="breadcrumb-item">{{ __('settings') }}</li>
                <li class="breadcrumb-item active">{{ __('Website Figures') }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('website-settings')
    @php
        $fields = [
            'candidates' => __('Registered Candidates'),
            'companies' => __('Registered Companies'),
            'jobs' => __('active_jobs'),
            'workers' => __('Skilled Workers').' (+)',
            'courses' => __('Courses').' (+)',
        ];
    @endphp
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('Figures shown on the website') }}</h3>
        </div>
        <div class="card-body">
            <p class="text-muted">
                {{ __('These figures show on the website and in the app. Leave a box empty to show the real count. Boxes marked (+) are shown with a plus, like 5,000+.') }}
            </p>
            <form action="{{ route('settings.figures.update') }}" method="post">
                @method('put')
                @csrf
                <div class="row">
                    @foreach ($fields as $name => $label)
                        <div class="col-sm-6 col-lg-4">
                            <div class="form-group">
                                <label for="figure-{{ $name }}">{{ $label }}</label>
                                <input type="text" inputmode="numeric" autocomplete="off" id="figure-{{ $name }}"
                                    name="{{ $name }}"
                                    class="form-control @error($name, 'figures') is-invalid @enderror"
                                    value="{{ $errors->figures->any() ? old($name) : ($figures[$name]['entered'] === null ? '' : number_format($figures[$name]['entered'])) }}"
                                    placeholder="{{ number_format($figures[$name]['counted']) }}">
                                @error($name, 'figures')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                                <small class="form-text text-muted">{{ __('Real count') }}: {{ number_format($figures[$name]['counted']) }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if (userCan('setting.update'))
                    <button type="submit" class="btn btn-success"><i class="fas fa-sync"></i> {{ __('update') }}</button>
                @endif
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('Figures only on the admin dashboard') }}</h3>
        </div>
        <div class="card-body">
            <p class="text-muted">
                {{ __('The dashboard shows these beside the three website figures. The website never shows them. Leave a box empty to go back to the number in grey.') }}
            </p>
            <form action="{{ route('settings.figures.dashboard') }}" method="post">
                @method('put')
                @csrf
                <div class="row">
                    @foreach ($dashboard_labels as $name => $label)
                        <div class="col-sm-6 col-lg-4">
                            <div class="form-group">
                                <label for="dashboard-{{ $name }}">{{ $label }}</label>
                                <input type="text" autocomplete="off" maxlength="20" id="dashboard-{{ $name }}" name="{{ $name }}"
                                    class="form-control @error($name, 'dashboard') is-invalid @enderror"
                                    value="{{ $errors->dashboard->any() ? old($name) : \App\Services\Admin\DashboardFigures::text((string) $dashboard_figures[$name]) }}"
                                    placeholder="{{ \App\Services\Admin\DashboardFigures::text(\App\Services\Admin\DashboardFigures::DEFAULTS[$name]) }}">
                                @error($name, 'dashboard')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>
                    @endforeach
                </div>
                @if (userCan('setting.update'))
                    <button type="submit" class="btn btn-success"><i class="fas fa-sync"></i> {{ __('update') }}</button>
                @endif
            </form>
        </div>
    </div>
@endsection
