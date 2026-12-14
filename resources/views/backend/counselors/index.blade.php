@extends('backend.layouts.app')

@section('title')
    Counselors
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6 d-flex align-items-center" style="gap: 12px;">
            <h1 class="m-0">Counselors</h1>
            <a href="{{ route('admin.counselors.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-paper-plane mr-1"></i> Invite Counselor
            </a>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item active">Counselors</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            @if (session('counselor_invite_link'))
                <div class="alert alert-warning">
                    <strong>The invitation email to {{ session('counselor_invite_link')['email'] }} could not be sent.</strong>
                    Send the counselor this link yourself (for example on WhatsApp). It is shown only once;
                    use Resend below to make a new one.
                    <input type="text" class="form-control form-control-sm mt-2" readonly
                        value="{{ session('counselor_invite_link')['link'] }}" onclick="this.select()">
                </div>
            @endif
            @if ($pendingCount > 0)
                <div class="alert alert-warning">
                    <i class="fas fa-user-clock mr-1"></i>
                    {{ $pendingCount }} counselor account(s) are inactive. New counselors stay inactive until you approve them.
                    Turn the switch on to approve; the counselor gets an approval email and can then log in.
                    <a href="{{ route('admin.counselors.index', ['status' => 0]) }}" class="alert-link ml-1">Show them</a>
                </div>
            @endif
            @if ($invitations->isNotEmpty())
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Invited, not joined yet ({{ $invitations->count() }})</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-vcenter mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Invited</th>
                                        <th>Link</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($invitations as $invitation)
                                        <tr>
                                            <td class="font-weight-medium">{{ $invitation->name }}</td>
                                            <td>{{ $invitation->email }}</td>
                                            <td>{{ $invitation->created_at->format('d M Y') }}</td>
                                            <td>
                                                @if ($invitation->isExpired())
                                                    <span class="badge badge-danger">Expired</span>
                                                @else
                                                    <span class="text-muted">Works until {{ $invitation->expires_at->format('d M Y') }}</span>
                                                @endif
                                            </td>
                                            <td class="text-right text-nowrap">
                                                <form action="{{ route('admin.counselors.invitations.resend', $invitation) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-redo mr-1"></i> Resend
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.counselors.invitations.cancel', $invitation) }}" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Cancel this invitation? Its link will stop working.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-times mr-1"></i> Cancel
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
            <div class="card">
                {{-- Search & Filter Bar --}}
                <div class="card-header">
                    <form action="{{ route('admin.counselors.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                        <div class="input-group" style="max-width: 300px;">
                            <input type="text" name="keyword" value="{{ request('keyword') }}"
                                class="form-control" placeholder="Search by name or email...">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>

                        <select name="status" class="form-control" style="max-width: 160px;" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive / Waiting approval</option>
                        </select>

                        <select name="sort_by" class="form-control" style="max-width: 160px;" onchange="this.form.submit()">
                            <option value="latest" {{ request('sort_by') == 'latest' ? 'selected' : '' }}>Latest First</option>
                            <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        </select>

                        @if(request()->anyFilled(['keyword', 'status', 'sort_by']))
                            <a href="{{ route('admin.counselors.index') }}" class="btn btn-secondary">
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
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Registered</th>
                                    <th class="text-center">Sessions</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($counselors->count() > 0)
                                    @foreach ($counselors as $counselor)
                                        <tr>
                                            <td>{{ $loop->iteration + ($counselors->currentPage() - 1) * $counselors->perPage() }}</td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="{{ $counselor->counselor?->image_url ?? $counselor->image_url }}"
                                                        alt="{{ $counselor->name }}"
                                                        class="rounded-circle mr-2"
                                                        style="width:36px; height:36px; flex:0 0 36px; object-fit:cover; object-position:center 15%;">
                                                    <span class="font-weight-medium">{{ $counselor->name }}</span>
                                                </div>
                                            </td>
                                            <td class="text-muted">{{ $counselor->email }}</td>
                                            <td class="text-muted">
                                                {{ $counselor->phone ?? ($counselor->contactInfo ? $counselor->contactInfo->phone : '-') }}
                                            </td>
                                            <td class="text-muted">
                                                {{ $counselor->created_at->diffForHumans() }}
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('admin.counseling-sessions.index', ['counselor' => $counselor->id]) }}">
                                                    {{ $counselor->counseling_sessions_count }}
                                                </a>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center align-items-center">
                                                    @if ($counselor->status)
                                                        <span class="badge badge-success mr-2">Active</span>
                                                    @else
                                                        <span class="badge badge-danger mr-2">Inactive</span>
                                                    @endif
                                                    {{-- Toggle Switch --}}
                                                    <div class="custom-control custom-switch">
                                                        <input
                                                            type="checkbox"
                                                            class="custom-control-input counselor-status-toggle"
                                                            id="counselorStatus{{ $counselor->id }}"
                                                            data-id="{{ $counselor->id }}"
                                                            data-url="{{ route('admin.counselors.status.change') }}"
                                                            {{ $counselor->status ? 'checked' : '' }}>
                                                        <label class="custom-control-label"
                                                            for="counselorStatus{{ $counselor->id }}"></label>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @php
                                                    $bookings = $bookingCounts[$counselor->id] ?? ['total' => 0, 'upcoming' => 0];
                                                    $warning = 'Delete ' . $counselor->name . ' permanently?' . "\n\n"
                                                        . 'This deletes the account, its ' . $counselor->counseling_sessions_count . ' counseling session(s) and '
                                                        . $bookings['total'] . ' booking(s) on them.';
                                                    if ($bookings['upcoming'] > 0) {
                                                        $warning .= "\n\n" . $bookings['upcoming'] . ' booking(s) have not happened yet. Those candidates are not told; contact them first if needed.';
                                                    }
                                                    $warning .= "\n\n" . 'This cannot be undone.';
                                                @endphp
                                                <form action="{{ route('admin.counselors.destroy', $counselor->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete counselor"
                                                        onclick="return confirm({{ \Illuminate\Support\Js::from($warning) }});">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <div class="empty py-4">
                                                <x-not-found message="No counselors found" />
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Pagination --}}
                @if ($counselors->hasPages())
                    <div class="card-footer clearfix">
                        {{ $counselors->withQueryString()->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    $(document).ready(function () {

        // Status toggle handler
        $(document).on('change', '.counselor-status-toggle', function () {
            const checkbox = $(this);
            const userId = checkbox.data('id');
            const url = checkbox.data('url');
            const newStatus = checkbox.is(':checked') ? 1 : 0;
            const row = checkbox.closest('tr');

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    id: userId,
                    status: newStatus,
                    _token: '{{ csrf_token() }}'
                },
                success: function (response) {
                    // Update badge
                    const badge = row.find('.badge');
                    if (newStatus === 1) {
                        badge.removeClass('badge-danger').addClass('badge-success').text('Active');
                    } else {
                        badge.removeClass('badge-success').addClass('badge-danger').text('Inactive');
                    }
                    toastr.success(response.message ?? 'Status updated successfully');
                },
                error: function (xhr) {
                    // Revert toggle on error
                    checkbox.prop('checked', !checkbox.is(':checked'));
                    toastr.error(xhr.responseJSON?.message ?? 'Failed to update status. Please try again.');
                }
            });
        });

    });
</script>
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
    .badge {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 20px;
    }
</style>
@endsection
