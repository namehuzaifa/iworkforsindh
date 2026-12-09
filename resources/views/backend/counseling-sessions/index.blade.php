@extends('backend.layouts.app')

@section('title')
    Counseling Sessions
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Counseling Sessions</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item active">Counseling Sessions</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            @if ($counselorUser)
                <div class="alert alert-info">
                    Showing sessions of <strong>{{ $counselorUser->name }}</strong> ({{ $counselorUser->email }}).
                    <a href="{{ route('admin.counseling-sessions.index') }}" class="alert-link ml-1">Show all sessions</a>
                </div>
            @endif

            <div class="card">
                {{-- Search & Filter Bar --}}
                <div class="card-header">
                    <form action="{{ route('admin.counseling-sessions.index') }}" method="GET" class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                        @if (request('counselor'))
                            <input type="hidden" name="counselor" value="{{ request('counselor') }}">
                        @endif
                        <div class="input-group" style="max-width: 300px;">
                            <input type="text" name="keyword" value="{{ request('keyword') }}"
                                class="form-control" placeholder="Title, counselor name or email...">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>

                        <select name="status" class="form-control" style="max-width: 150px;" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>

                        <select name="category_id" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>

                        <select name="sort_by" class="form-control" style="max-width: 150px;" onchange="this.form.submit()">
                            <option value="latest" {{ request('sort_by') == 'latest' ? 'selected' : '' }}>Latest First</option>
                            <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        </select>

                        @if (request()->anyFilled(['keyword', 'status', 'category_id', 'sort_by', 'counselor']))
                            <a href="{{ route('admin.counseling-sessions.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        @endif
                    </form>
                </div>

                {{-- Table --}}
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-vcenter mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th>Session</th>
                                    <th>Counselor</th>
                                    <th>Category</th>
                                    <th>Schedule</th>
                                    <th class="text-center">Bookings</th>
                                    <th>Created</th>
                                    <th class="text-center">Active</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($sessions as $session)
                                    @php($counselorAccount = $session->counselor?->user)
                                    <tr>
                                        <td>{{ $loop->iteration + ($sessions->currentPage() - 1) * $sessions->perPage() }}</td>
                                        <td style="max-width: 280px;">
                                            <a href="{{ route('admin.counseling-sessions.show', $session->id) }}" class="font-weight-medium">{{ $session->title }}</a>
                                            @if ($session->description)
                                                <div class="text-muted small text-truncate">{{ \Illuminate\Support\Str::limit($session->description, 80) }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($counselorAccount)
                                                <div>{{ $counselorAccount->name }}</div>
                                                <div class="text-muted small">{{ $counselorAccount->email }}</div>
                                                @if (! $counselorAccount->status)
                                                    <span class="badge badge-danger" title="Counselor account is inactive, so this session is hidden on the website and app">Counselor inactive</span>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-muted">{{ $session->counselingCategory?->name ?? '-' }}</td>
                                        <td class="text-muted small">
                                            @forelse ($session->schedules as $schedule)
                                                <div>{{ $schedule->day_name }} {{ \Carbon\Carbon::parse($schedule->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('h:i A') }}</div>
                                            @empty
                                                -
                                            @endforelse
                                        </td>
                                        <td class="text-center">
                                            @if ($session->bookings_count)
                                                <a href="{{ route('admin.counseling-bookings.index', ['session' => $session->id]) }}">{{ $session->bookings_count }}</a>
                                            @else
                                                0
                                            @endif
                                            @if ($session->upcoming_bookings_count)
                                                <div class="text-muted small">{{ $session->upcoming_bookings_count }} upcoming</div>
                                            @endif
                                        </td>
                                        <td class="text-muted small">{{ $session->created_at?->format('d M Y, h:i A') }}</td>
                                        <td class="text-center">
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox"
                                                    class="custom-control-input session-status-toggle"
                                                    id="sessionStatus{{ $session->id }}"
                                                    data-url="{{ route('admin.counseling-sessions.status', $session->id) }}"
                                                    {{ $session->is_active ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="sessionStatus{{ $session->id }}"></label>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center align-items-center">
                                                <a href="{{ route('admin.counseling-sessions.show', $session->id) }}" class="btn btn-info btn-sm mr-1" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <form action="{{ route('admin.counseling-sessions.destroy', $session->id) }}" method="POST" class="d-inline session-delete-form"
                                                    data-bookings="{{ (int) $session->bookings_count }}">
                                                    @method('DELETE')
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <div class="empty py-4">
                                                <x-not-found message="No counseling sessions found" />
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($sessions->hasPages())
                    <div class="card-footer clearfix">
                        {{ $sessions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('script')
    @include('backend.counseling-sessions.partials.actions-script')
@endsection

@section('style')
<style>
    .table th {
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6c757d;
    }
    .font-weight-medium {
        font-weight: 500;
    }
</style>
@endsection
