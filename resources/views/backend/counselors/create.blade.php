@extends('backend.layouts.app')

@section('title')
    Invite Counselor
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Invite Counselor</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.counselors.index') }}">Counselors</a></li>
                <li class="breadcrumb-item active">Invite</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <form action="{{ route('admin.counselors.store') }}" method="POST" id="counselorForm">
                @csrf

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Counselor</h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">
                            The counselor gets an email with a link. On that page they add their phone, CNIC,
                            password and profile, and can then add counseling sessions. The link works for
                            {{ \App\Models\CounselorInvitation::DAYS_VALID }} days.
                        </p>

                        <div class="form-group">
                            <label for="name">Full name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="255" required
                                class="form-control @error('name') is-invalid @enderror">
                            @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group mb-0">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" required
                                class="form-control @error('email') is-invalid @enderror">
                            @error('email') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="d-flex" style="gap: 10px;">
                    <button type="submit" class="btn btn-primary" id="counselorSubmit">
                        <i class="fas fa-paper-plane mr-1"></i> Send Invitation
                    </button>
                    <a href="{{ route('admin.counselors.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('script')
    <script>
        // no double submit
        document.getElementById('counselorForm').addEventListener('submit', function () {
            const button = document.getElementById('counselorSubmit');
            button.disabled = true;
            button.textContent = 'Sending...';
        });
    </script>
@endsection
