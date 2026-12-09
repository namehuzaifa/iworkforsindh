@extends('frontend.layouts.app')

{{-- Opened from the admin's invitation email (CounselorInvitationController). --}}

@section('title', 'Set up your counselor account')

@section('css')
    <style>
        .inv-photo { display: flex; align-items: center; gap: 12px; padding: 10px 12px; margin: 0;
            border: 1px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; cursor: pointer; }
        .inv-photo input { display: none !important; }
        .inv-photo img { width: 56px; height: 56px; border-radius: 50%; object-fit: cover; background: #fff; flex-shrink: 0; }
        .inv-photo span { font-size: 14px; color: #475569; word-break: break-all; }
    </style>
@endsection

@section('main')
    <div class="container tw-py-10">
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-9">
                <div class="tw-bg-white tw-rounded-lg tw-border tw-p-6 md:tw-p-8">
                    <h4 class="tw-mb-2">Set up your counselor account</h4>
                    <p class="text-gray-600 tw-mb-6">
                        Hello {{ $invitation->name }}, you have been invited to be a counselor on {{ config('app.name') }}.
                        Fill in the details below. After that you are logged in and can add your counseling sessions.
                    </p>

                    <form action="{{ route('counselor.invitation.accept', $token) }}" method="POST"
                        enctype="multipart/form-data" id="setupForm">
                        @csrf

                        <div class="row tw-mb-2">
                            <div class="col-12">
                                <h6 class="tw-font-semibold tw-mb-3"><i class="ph-user tw-mr-1"></i> Account</h6>
                            </div>
                            <div class="col-md-6 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="email">Email</label>
                                <input type="email" id="email" class="form-control" value="{{ $invitation->email }}" disabled>
                                <small class="text-gray-500">You will log in with this email.</small>
                            </div>
                            <div class="col-md-6 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="name">Full name <span class="tw-text-red-500">*</span></label>
                                <input type="text" id="name" name="name" value="{{ old('name', $invitation->name) }}" maxlength="255" required
                                    class="form-control @error('name') is-invalid @enderror">
                                @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="phone">Phone <span class="tw-text-red-500">*</span></label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" required
                                    placeholder="03XXXXXXXXX" class="form-control @error('phone') is-invalid @enderror">
                                @error('phone') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="nic">CNIC <span class="tw-text-red-500">*</span></label>
                                <input type="text" id="nic" name="nic" value="{{ old('nic') }}" maxlength="15" required
                                    inputmode="numeric" placeholder="13 digits, e.g. 4210112345671"
                                    class="form-control @error('nic') is-invalid @enderror">
                                @error('nic') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="password">Password <span class="tw-text-red-500">*</span></label>
                                <div class="d-flex fromGroup">
                                    <input type="password" id="password" name="password" minlength="8" maxlength="100" required
                                        autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                                    <div onclick="passToText('password', 'eyeIcon')" id="eyeIcon" class="has-badge">
                                        <i class="ph-eye"></i>
                                    </div>
                                </div>
                                <small class="text-gray-500">At least 8 characters.</small>
                                @error('password') <span class="text-danger d-block">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="password_confirmation">Confirm password <span class="tw-text-red-500">*</span></label>
                                <div class="d-flex fromGroup">
                                    <input type="password" id="password_confirmation" name="password_confirmation" required
                                        autocomplete="new-password" class="form-control">
                                    <div onclick="passToText('password_confirmation', 'eyeIcon2')" id="eyeIcon2" class="has-badge">
                                        <i class="ph-eye"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row tw-mb-2">
                            <div class="col-12">
                                <h6 class="tw-font-semibold tw-mb-3"><i class="ph-identification-card tw-mr-1"></i> Counselor profile</h6>
                                <p class="tw-text-sm text-gray-500 tw-mb-3">Candidates see this with your counseling sessions.</p>
                            </div>
                            <div class="col-md-8 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="specialization">Specialization <span class="tw-text-red-500">*</span></label>
                                <input type="text" id="specialization" name="specialization" value="{{ old('specialization') }}" maxlength="255" required
                                    placeholder="e.g. Career counseling" class="form-control @error('specialization') is-invalid @enderror">
                                @error('specialization') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-4 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="experience_years">Experience (years)</label>
                                <input type="number" id="experience_years" name="experience_years" value="{{ old('experience_years') }}" min="0" max="80"
                                    class="form-control @error('experience_years') is-invalid @enderror">
                                @error('experience_years') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="bio">About you</label>
                                <textarea id="bio" name="bio" rows="4" maxlength="5000"
                                    placeholder="Your background and how you help people"
                                    class="form-control @error('bio') is-invalid @enderror">{{ old('bio') }}</textarea>
                                @error('bio') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 tw-mb-3">
                                <label class="tw-font-medium tw-text-sm tw-mb-1" for="photo">Photo</label>
                                {{-- the theme stretches every file input over its nearest positioned
                                     parent (for its drop boxes), so the input is hidden and this box opens it --}}
                                <label class="inv-photo" for="photo">
                                    <input type="file" id="photo" name="photo" accept="image/*">
                                    <img id="photoPreview" src="{{ asset('backend/image/default.png') }}" alt="">
                                    <span id="photoName">Click to choose a photo</span>
                                </label>
                                <small class="text-gray-500">Optional. Max 2 MB.</small>
                                @error('photo') <span class="text-danger d-block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="setupSubmit">
                            <span class="button-text">Create my account</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        function passToText(id, icon) {
            var input = $('#' + id);
            var eyeIcon = $('#' + icon);
            if (input.is('input[type="password"]')) {
                eyeIcon.html('<i class="ph-eye-slash"></i>');
                input.attr('type', 'text');
            } else {
                eyeIcon.html('<i class="ph-eye"></i>');
                input.attr('type', 'password');
            }
        }

        // show the chosen photo in the box
        document.getElementById('photo').addEventListener('change', function () {
            const file = this.files && this.files[0];
            document.getElementById('photoName').textContent = file ? file.name : 'Click to choose a photo';
            if (file) {
                document.getElementById('photoPreview').src = URL.createObjectURL(file);
            }
        });

        // no double submit
        document.getElementById('setupForm').addEventListener('submit', function () {
            const button = document.getElementById('setupSubmit');
            button.disabled = true;
            button.querySelector('.button-text').textContent = 'Please wait...';
        });
    </script>
@endsection
