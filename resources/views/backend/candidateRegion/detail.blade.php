@extends('backend.layouts.app')

@section('title')
    {{ __('Candidates') }}: {{ $district }}
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ __('Candidates') }}: {{ $district }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('candidates.regions') }}">{{ __('Candidates by district') }}</a></li>
                <li class="breadcrumb-item active">{{ $district }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header ui-tools">
            <form action="{{ route('candidates.region', $district) }}" method="GET" class="input-group">
                <input type="search" name="keyword" value="{{ request('keyword') }}" class="form-control" placeholder="{{ __('Name, email or phone') }}" aria-label="{{ __('search') }}">
                <div class="input-group-append">
                    <button class="btn btn-default" type="submit" aria-label="{{ __('search') }}"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <div class="dash-actions">
                @foreach (['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $type => $label)
                    <a class="btn btn-default" href="{{ route('candidate.export', ['type' => $type, 'district' => $district]) }}"><i class="bi bi-download"></i> {{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>{{ __('name') }}</th>
                        <th>{{ __('email') }}</th>
                        <th>{{ __('Phone') }}</th>
                        <th>{{ __('Region') }}</th>
                        <th>{{ __('District') }}</th>
                        <th>{{ __('Gender') }}</th>
                        <th>{{ __('Marital status') }}</th>
                        <th>CV</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($candidates as $candidate)
                        @php $resume = $candidate->resumes->first(); @endphp
                        <tr>
                            <td class="text-muted">{{ $candidate->id }}</td>
                            <td><a class="dash-strong" href="{{ route('candidate.show', $candidate->id) }}">{{ $candidate->user?->name ?? '-' }}</a></td>
                            <td>{{ $candidate->user?->email ?? '-' }}</td>
                            <td class="text-nowrap">{{ $candidate->user?->phone ?? '-' }}</td>
                            <td>{{ $candidate->region ?: '-' }}</td>
                            <td>{{ $candidate->district ?: '-' }}</td>
                            <td>{{ $candidate->gender ? ucfirst($candidate->gender) : '-' }}</td>
                            <td>{{ $candidate->marital_status ? ucfirst($candidate->marital_status) : '-' }}</td>
                            <td>
                                @if ($resume?->file)
                                    <a href="{{ url($resume->file) }}" target="_blank" rel="noopener">{{ __('Open CV') }}</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">{{ request('keyword') ? __('No candidate matches.') : __('No candidates found in this district.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($candidates->hasPages())
            <div class="card-footer">{{ $candidates->links() }}</div>
        @endif
    </div>
@endsection
