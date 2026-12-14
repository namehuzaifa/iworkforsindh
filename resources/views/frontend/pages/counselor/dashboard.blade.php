@extends('frontend.layouts.app')

@section('title', __('counselor_dashboard'))

@section('css')
    <style>
        .cn-photo-card {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px 24px;
            margin-bottom: 24px;
            border: 1px solid #e4e5e8;
            border-radius: 8px;
            background: #fff;
        }

        .cn-photo {
            width: 96px;
            height: 96px;
            flex: 0 0 96px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #e4e5e8;
            background: #f1f2f4;
        }

        .cn-photo-body h6 {
            margin: 0 0 4px;
            font-size: 18px;
            font-weight: 600;
            color: #18191c;
        }

        .cn-photo-body p {
            margin: 0 0 12px;
            color: #5e6670;
            font-size: 14px;
        }

        .cn-photo-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .cn-photo-name {
            color: #5e6670;
            font-size: 13px;
            word-break: break-all;
        }

        @media (max-width: 575px) {
            .cn-photo-card {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
@endsection

@section('main')
    <div class="dashboard-wrapper">
        <div class="container">
            <div class="row">
                <x-website.counselor.sidebar />
                <div class="col-lg-9">
                    <div class="dashboard-right tw-ps-0 lg:tw-ps-5">
                        <div class="dashboard-right-header">
                            <div class="left-text">
                                <h5>{{ __('hello') }}, {{ ucfirst(auth()->user()->name) }}</h5>
                                <p class="m-0">Welcome to your Counselor Dashboard</p>
                            </div>
                            <span class="sidebar-open-nav">
                                <i class="ph-list"></i>
                            </span>
                        </div>
                        {{-- the photo candidates see on the sessions and bookings --}}
                        <div class="cn-photo-card">
                            <img id="cn-photo-preview" src="{{ $photoUrl }}" alt="{{ __('Your photo') }}" class="cn-photo">
                            <div class="cn-photo-body">
                                <h6>{{ __('Profile photo') }}</h6>
                                <p>{{ __('Candidates see this photo on your sessions and bookings. JPG, PNG or WEBP, up to 2 MB.') }}</p>
                                <form action="{{ route('counselor.photo.update') }}" method="POST" enctype="multipart/form-data" class="cn-photo-form">
                                    @csrf
                                    <label for="cn-photo-input" class="btn btn-sm btn-outline-primary m-0">{{ $hasPhoto ? __('Change photo') : __('Upload photo') }}</label>
                                    <input type="file" id="cn-photo-input" name="photo" accept="image/jpeg,image/png,image/webp" hidden>
                                    <button type="submit" id="cn-photo-save" class="btn btn-sm btn-primary" hidden>{{ __('Save photo') }}</button>
                                    <span id="cn-photo-name" class="cn-photo-name"></span>
                                </form>
                                <span id="cn-photo-error" class="text-danger d-block">@error('photo'){{ $message }}@enderror</span>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xl-4 col-lg-6 col-md-6">
                                <div class="single-feature-box">
                                    <div class="single-feature-data">
                                        <h6 class="tw-text-[#18191C] tw-text-2xl tw-font-semibold">{{ $totalSessions }}</h6>
                                        <p>Total Sessions</p>
                                    </div>
                                    <div class="single-feature-icon">
                                        <i class="ph-chalkboard-teacher"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-4 col-lg-6 col-md-6">
                                <div class="single-feature-box">
                                    <div class="single-feature-data">
                                        <h6 class="tw-text-[#18191C] tw-text-2xl tw-font-semibold">{{ $activeSessions }}</h6>
                                        <p>Active Sessions</p>
                                    </div>
                                    <div class="single-feature-icon">
                                        <i class="ph-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-4 col-lg-6 col-md-6">
                                <div class="single-feature-box bg-success-50">
                                    <div class="single-feature-data">
                                        <h6 class="tw-text-[#18191C] tw-text-2xl tw-font-semibold">{{ $totalBookings }}</h6>
                                        <p>Total Bookings</p>
                                    </div>
                                    <div class="single-feature-icon">
                                        <i class="ph-calendar-check text-success-500"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="dashboard-footer text-center body-font-4 text-gray-500">
            <x-website.footer-copyright />
        </div>
    </div>
@endsection

@section('script')
    <script>
        // show the chosen photo before it is saved; refuse a file over 2 MB at once
        (function () {
            var input = document.getElementById('cn-photo-input');
            if (!input) return;
            var preview = document.getElementById('cn-photo-preview');
            var save = document.getElementById('cn-photo-save');
            var name = document.getElementById('cn-photo-name');
            var error = document.getElementById('cn-photo-error');
            var original = preview.src;

            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                error.textContent = '';
                save.hidden = true;
                name.textContent = '';
                preview.src = original;
                if (!file) return;

                if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                    error.textContent = @json(__('The photo must be a JPG, PNG or WEBP picture.'));
                    input.value = '';
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    error.textContent = @json(__('The photo can be at most 2 MB.'));
                    input.value = '';
                    return;
                }

                preview.src = URL.createObjectURL(file);
                name.textContent = file.name;
                save.hidden = false;
            });
        })();
    </script>
@endsection
