@extends('backend.layouts.app')

@section('title')
    Counseling Bookings
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Counseling Bookings</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item active">Counseling Bookings</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    @php($statusLinkBase = request()->except(['status', 'page']))
    <div class="row">
        <div class="col-12">
            @if ($session)
                <div class="alert alert-info">
                    Showing bookings of session <strong>{{ $session->title }}</strong>.
                    <a href="{{ route('admin.counseling-bookings.index') }}" class="alert-link ml-1">Show all bookings</a>
                </div>
            @endif

            {{-- Status tabs with counts --}}
            <div class="btn-group flex-wrap mb-3" role="group">
                <a href="{{ route('admin.counseling-bookings.index', $statusLinkBase) }}"
                    class="btn btn-sm {{ request('status') ? 'btn-outline-secondary' : 'btn-secondary' }}">
                    All <span class="badge badge-light">{{ array_sum($counts) }}</span>
                </a>
                @foreach (\App\Models\CounselingBooking::DISPLAY_STATUSES as $key => $label)
                    <a href="{{ route('admin.counseling-bookings.index', $statusLinkBase + ['status' => $key]) }}"
                        class="btn btn-sm {{ request('status') === $key ? 'btn-primary' : 'btn-outline-primary' }}">
                        {{ $label }} <span class="badge badge-light">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="card">
                {{-- Filters --}}
                <div class="card-header">
                    <form action="{{ route('admin.counseling-bookings.index') }}" method="GET" class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                        @if (request('status'))
                            <input type="hidden" name="status" value="{{ request('status') }}">
                        @endif
                        @if (request('session'))
                            <input type="hidden" name="session" value="{{ request('session') }}">
                        @endif
                        <div class="input-group" style="max-width: 300px;">
                            <input type="text" name="keyword" value="{{ request('keyword') }}" class="form-control"
                                placeholder="Candidate name, email, phone or session...">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                            </div>
                        </div>

                        <select name="counselor" class="form-control" style="max-width: 240px;" onchange="this.form.submit()">
                            <option value="">All Counselors</option>
                            @foreach ($counselors as $counselor)
                                <option value="{{ $counselor->id }}" {{ (string) request('counselor') === (string) $counselor->id ? 'selected' : '' }}>
                                    {{ $counselor->name }}
                                </option>
                            @endforeach
                        </select>

                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <label class="mb-0 small text-muted" for="from">From</label>
                            <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-control" style="max-width: 160px;" onchange="this.form.submit()">
                            <label class="mb-0 small text-muted" for="to">To</label>
                            <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-control" style="max-width: 160px;" onchange="this.form.submit()">
                        </div>

                        @if (request()->anyFilled(['keyword', 'status', 'counselor', 'session', 'from', 'to']))
                            <a href="{{ route('admin.counseling-bookings.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        @endif
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-vcenter mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th>Candidate</th>
                                    <th>Session</th>
                                    <th>Counselor</th>
                                    <th>Date &amp; Time</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                    <th>Booked On</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($bookings as $booking)
                                    @php($candidateUser = $booking->candidate?->user)
                                    @php($bookedSession = $booking->counselingSession)
                                    <tr>
                                        <td>{{ $loop->iteration + ($bookings->currentPage() - 1) * $bookings->perPage() }}</td>
                                        <td>
                                            {{ $candidateUser?->name ?? '-' }}
                                            <div class="text-muted small">{{ $candidateUser?->email }}</div>
                                            @if ($candidateUser?->phone)
                                                <div class="text-muted small">{{ $candidateUser->phone }}</div>
                                            @endif
                                        </td>
                                        <td style="max-width: 240px;">
                                            @if ($bookedSession)
                                                <a href="{{ route('admin.counseling-sessions.show', $bookedSession->id) }}">{{ $bookedSession->title }}</a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $bookedSession?->counselor?->user?->name ?? '-' }}</td>
                                        <td class="text-nowrap">
                                            {{ $booking->booking_date?->format('d M Y') }}
                                            <div class="text-muted small">
                                                {{ \Carbon\Carbon::parse($booking->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($booking->end_time)->format('h:i A') }}
                                            </div>
                                        </td>
                                        <td style="max-width: 260px;">
                                            @include('backend.counseling-bookings.partials.status-badge', ['status' => $booking->display_status])
                                            @if ($booking->status === 'absent')
                                                @php($counselorAbsent = $booking->absent_party === 'counselor')
                                                <div class="text-muted small">
                                                    {{ $counselorAbsent ? 'The candidate says the counselor did not come' : 'The counselor says the candidate did not come' }}
                                                    ({{ $booking->absent_reported_at?->timezone(\App\Models\CounselingBooking::TIMEZONE)->format('d M, h:i A') }})@if ($booking->absent_disputed_at); {{ $counselorAbsent ? 'the counselor' : 'the candidate' }} says they were there
                                                        ({{ $booking->absent_disputed_at->timezone(\App\Models\CounselingBooking::TIMEZONE)->format('d M, h:i A') }})@endif
                                                </div>
                                            @endif
                                            @if ($booking->review)
                                                <x-website.counseling-stars :review="$booking->review" />
                                            @endif
                                        </td>
                                        <td class="small" style="max-width: 220px;">{{ $booking->notes ?: '-' }}</td>
                                        <td class="text-muted small text-nowrap">{{ $booking->created_at?->format('d M Y, h:i A') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <x-not-found message="No bookings found" />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($bookings->hasPages())
                    <div class="card-footer clearfix">
                        {{ $bookings->links() }}
                    </div>
                @endif
            </div>

            <p class="text-muted small">
                Times are Pakistan time. <strong>Expired</strong>: the booking time has passed and nobody marked it completed or absent.
                <strong>Disputed</strong>: one says the other did not come, and that person says they were there.
            </p>
        </div>
    </div>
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
</style>
@endsection
