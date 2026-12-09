@extends('backend.layouts.app')

@section('title')
    Counseling Session
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Counseling Session</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.counseling-sessions.index') }}">Counseling Sessions</a></li>
                <li class="breadcrumb-item active">#{{ $session->id }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    @php($counselorAccount = $session->counselor?->user)
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0 flex-grow-1">{{ $session->title }}</h3>
                    <div class="custom-control custom-switch mr-3" title="Active: shown on the website and app">
                        <input type="checkbox" class="custom-control-input session-status-toggle" id="sessionStatus{{ $session->id }}"
                            data-url="{{ route('admin.counseling-sessions.status', $session->id) }}"
                            {{ $session->is_active ? 'checked' : '' }}>
                        <label class="custom-control-label" for="sessionStatus{{ $session->id }}">Active</label>
                    </div>
                    <form action="{{ route('admin.counseling-sessions.destroy', $session->id) }}" method="POST" class="d-inline session-delete-form"
                        data-bookings="{{ (int) $session->bookings->count() }}">
                        @method('DELETE')
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                </div>
                <div class="card-body">
                    @if ($counselorAccount && ! $counselorAccount->status)
                        <div class="alert alert-warning">
                            The counselor's account is inactive, so this session is hidden on the website and app even if it is active here.
                        </div>
                    @endif

                    <h6 class="text-muted text-uppercase small">Description</h6>
                    <p style="white-space: pre-line;">{{ $session->description ?: '-' }}</p>

                    <table class="table table-sm mb-0">
                        <tr>
                            <th style="width: 180px;">Category</th>
                            <td>{{ $session->counselingCategory?->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Fee</th>
                            <td>{{ $session->fee !== null ? $session->fee : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Schedule</th>
                            <td>
                                @forelse ($session->schedules as $schedule)
                                    <div>{{ $schedule->day_name }}: {{ \Carbon\Carbon::parse($schedule->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('h:i A') }}</div>
                                @empty
                                    -
                                @endforelse
                            </td>
                        </tr>
                        <tr>
                            <th>Zoom link</th>
                            <td class="text-break">{{ $session->zoom_link ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Zoom meeting ID</th>
                            <td>{{ $session->zoom_meeting_id ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Zoom passcode</th>
                            <td>{{ $session->zoom_passcode ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Created</th>
                            <td>{{ $session->created_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                        <tr>
                            <th>Last updated</th>
                            <td>{{ $session->updated_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">Bookings ({{ $session->bookings->count() }})</h3>
                    @if ($session->bookings->count())
                        <a href="{{ route('admin.counseling-bookings.index', ['session' => $session->id]) }}" class="float-right small">Filter these bookings</a>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Candidate</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($session->bookings as $booking)
                                    <tr>
                                        <td>
                                            {{ $booking->candidate?->user?->name ?? '-' }}
                                            <div class="text-muted small">{{ $booking->candidate?->user?->email }}</div>
                                        </td>
                                        <td>{{ $booking->booking_date?->format('d M Y') }}</td>
                                        <td>{{ \Carbon\Carbon::parse($booking->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($booking->end_time)->format('h:i A') }}</td>
                                        <td>@include('backend.counseling-bookings.partials.status-badge', ['status' => $booking->display_status])</td>
                                        <td class="small" style="max-width: 220px;">{{ $booking->notes ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No bookings yet</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">Counselor</h3>
                </div>
                <div class="card-body">
                    @if ($counselorAccount)
                        <p class="mb-1 font-weight-bold">{{ $counselorAccount->name }}</p>
                        <p class="mb-1 text-muted">{{ $counselorAccount->email }}</p>
                        @if ($counselorAccount->phone)
                            <p class="mb-1 text-muted">{{ $counselorAccount->phone }}</p>
                        @endif
                        <p class="mb-2 text-muted small">Registered {{ $counselorAccount->created_at?->format('d M Y, h:i A') }}</p>
                        @if ($counselorAccount->status)
                            <span class="badge badge-success">Account active</span>
                        @else
                            <span class="badge badge-danger">Account inactive</span>
                        @endif
                        <hr>
                        <a href="{{ route('admin.counseling-sessions.index', ['counselor' => $counselorAccount->id]) }}" class="d-block mb-1">All sessions of this counselor</a>
                        <a href="{{ route('admin.counselors.index', ['keyword' => $counselorAccount->email]) }}" class="d-block">Approve / deactivate this counselor</a>
                    @else
                        <p class="text-muted mb-0">Counselor account not found.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @include('backend.counseling-sessions.partials.actions-script')
@endsection
