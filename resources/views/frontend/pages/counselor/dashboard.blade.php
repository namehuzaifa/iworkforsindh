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

        .cn-photo-card {
            flex-wrap: wrap;
        }

        .cn-photo-body {
            flex: 1 1 260px;
        }

        /* crop box: the photo is dragged and zoomed under a round window */
        .cn-crop-panel {
            flex: 1 1 100%;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 24px;
            padding-top: 20px;
            border-top: 1px solid #e4e5e8;
        }

        .cn-crop-panel[hidden] {
            display: none;
        }

        .cn-crop {
            position: relative;
            width: 260px;
            max-width: 100%;
            aspect-ratio: 1 / 1;
            overflow: hidden;
            border-radius: 8px;
            background: #f1f2f4;
            cursor: grab;
            touch-action: none;
            user-select: none;
        }

        .cn-crop.is-dragging {
            cursor: grabbing;
        }

        .cn-crop img {
            position: absolute;
            left: 0;
            top: 0;
            max-width: none !important;
            transform-origin: 0 0;
            pointer-events: none;
        }

        .cn-crop-ring {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 0 0 999px rgba(24, 25, 28, 0.55);
            pointer-events: none;
        }

        .cn-crop-side {
            flex: 1 1 220px;
        }

        .cn-crop-side h6 {
            margin: 0 0 4px;
            font-size: 16px;
            font-weight: 600;
            color: #18191c;
        }

        .cn-crop-side p {
            margin: 0 0 16px;
            color: #5e6670;
            font-size: 14px;
        }

        .cn-zoom {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
            color: #5e6670;
            font-size: 18px;
            font-weight: 600;
        }

        .cn-zoom input {
            flex: 1;
        }

        .cn-crop-actions {
            display: flex;
            gap: 8px;
        }

        @media (max-width: 575px) {
            .cn-photo-card {
                flex-direction: column;
                align-items: flex-start;
            }

            .cn-crop-panel {
                width: 100%;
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
                                <form id="cn-photo-form" action="{{ route('counselor.photo.update') }}" method="POST" enctype="multipart/form-data" class="cn-photo-form">
                                    @csrf
                                    {{-- the square picked in the crop box, in the picture's own pixels --}}
                                    <input type="hidden" name="adjust" id="cn-adjust" value="0">
                                    <input type="hidden" name="crop_x" id="cn-crop-x">
                                    <input type="hidden" name="crop_y" id="cn-crop-y">
                                    <input type="hidden" name="crop_size" id="cn-crop-size">
                                    <label for="cn-photo-input" class="btn btn-sm btn-outline-primary m-0">{{ $hasPhoto ? __('Change photo') : __('Upload photo') }}</label>
                                    @if ($hasPhoto)
                                        <button type="button" id="cn-photo-adjust" class="btn btn-sm btn-outline-secondary" data-src="{{ $photoUrl }}">{{ __('Adjust photo') }}</button>
                                    @endif
                                    <input type="file" id="cn-photo-input" name="photo" accept="image/jpeg,image/png,image/webp" hidden>
                                    <span id="cn-photo-name" class="cn-photo-name"></span>
                                </form>
                                <span id="cn-photo-error" class="text-danger d-block">@error('photo'){{ $message }}@enderror</span>
                            </div>
                            <div id="cn-crop-panel" class="cn-crop-panel" hidden>
                                <div id="cn-crop" class="cn-crop">
                                    <img id="cn-crop-img" alt="" draggable="false">
                                    <span class="cn-crop-ring"></span>
                                </div>
                                <div class="cn-crop-side">
                                    <h6>{{ __('Place your face in the circle') }}</h6>
                                    <p>{{ __('Drag the photo to move it and use the slider to zoom in, so your face fills the circle.') }}</p>
                                    <label class="cn-zoom" for="cn-crop-zoom">
                                        <span aria-hidden="true">&minus;</span>
                                        <input type="range" id="cn-crop-zoom" min="1" max="4" step="0.01" value="1" aria-label="{{ __('Zoom') }}">
                                        <span aria-hidden="true">+</span>
                                    </label>
                                    <div class="cn-crop-actions">
                                        <button type="submit" form="cn-photo-form" id="cn-photo-save" class="btn btn-sm btn-primary">{{ __('Save photo') }}</button>
                                        <button type="button" id="cn-crop-cancel" class="btn btn-sm btn-outline-secondary">{{ __('Cancel') }}</button>
                                    </div>
                                </div>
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
        // Profile photo: choose a picture (or "Adjust photo" for the current one), then drag
        // and zoom it under the round window; the square in the window is what gets saved.
        (function () {
            var form = document.getElementById('cn-photo-form');
            if (!form) return;
            var $ = function (id) { return document.getElementById(id); };
            var input = $('cn-photo-input'), nameEl = $('cn-photo-name'), error = $('cn-photo-error');
            var panel = $('cn-crop-panel'), box = $('cn-crop'), img = $('cn-crop-img'), zoom = $('cn-crop-zoom');
            var adjust = $('cn-adjust'), adjustBtn = $('cn-photo-adjust'), cancel = $('cn-crop-cancel');
            var fx = $('cn-crop-x'), fy = $('cn-crop-y'), fs = $('cn-crop-size');
            var st = { nw: 0, nh: 0, base: 1, s: 1, ox: 0, oy: 0, v: 260 }, drag = null;

            function apply() {
                // the picture always covers the window
                st.ox = Math.min(0, Math.max(st.v - st.nw * st.s, st.ox));
                st.oy = Math.min(0, Math.max(st.v - st.nh * st.s, st.oy));
                img.style.width = (st.nw * st.s) + 'px';
                img.style.height = (st.nh * st.s) + 'px';
                img.style.transform = 'translate(' + st.ox + 'px,' + st.oy + 'px)';
                fx.value = Math.round(-st.ox / st.s);
                fy.value = Math.round(-st.oy / st.s);
                fs.value = Math.round(st.v / st.s);
            }

            function open(src, isAdjust) {
                adjust.value = isAdjust ? '1' : '0';
                error.textContent = '';
                panel.hidden = false;
                img.onload = function () {
                    st.v = box.clientWidth || 260;
                    st.nw = img.naturalWidth;
                    st.nh = img.naturalHeight;
                    st.base = Math.max(st.v / st.nw, st.v / st.nh);
                    st.s = st.base;
                    zoom.value = 1;
                    st.ox = (st.v - st.nw * st.s) / 2;
                    st.oy = -(st.nh * st.s - st.v) * 0.15;   // faces are usually near the top
                    apply();
                };
                img.src = src;
                panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }

            function close() {
                panel.hidden = true;
                img.removeAttribute('src');
                fx.value = fy.value = fs.value = '';
                adjust.value = '0';
                input.value = '';
                nameEl.textContent = '';
            }

            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                error.textContent = '';
                if (!file) return;
                if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                    close();
                    error.textContent = @json(__('The photo must be a JPG, PNG or WEBP picture.'));
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    close();
                    error.textContent = @json(__('The photo can be at most 2 MB.'));
                    return;
                }
                nameEl.textContent = file.name;
                open(URL.createObjectURL(file), false);
            });

            if (adjustBtn) {
                adjustBtn.addEventListener('click', function () {
                    input.value = '';
                    nameEl.textContent = '';
                    open(adjustBtn.getAttribute('data-src'), true);
                });
            }

            cancel.addEventListener('click', close);

            zoom.addEventListener('input', function () {
                // zoom around the middle of the window
                var c = st.v / 2, cx = (c - st.ox) / st.s, cy = (c - st.oy) / st.s;
                st.s = st.base * parseFloat(zoom.value);
                st.ox = c - cx * st.s;
                st.oy = c - cy * st.s;
                apply();
            });

            box.addEventListener('wheel', function (e) {
                if (panel.hidden) return;
                e.preventDefault();
                zoom.value = Math.min(4, Math.max(1, parseFloat(zoom.value) - e.deltaY * 0.002));
                zoom.dispatchEvent(new Event('input'));
            }, { passive: false });

            box.addEventListener('pointerdown', function (e) {
                if (!img.getAttribute('src')) return;
                drag = { x: e.clientX, y: e.clientY, ox: st.ox, oy: st.oy };
                box.setPointerCapture(e.pointerId);
                box.classList.add('is-dragging');
                e.preventDefault();
            });
            box.addEventListener('pointermove', function (e) {
                if (!drag) return;
                st.ox = drag.ox + (e.clientX - drag.x);
                st.oy = drag.oy + (e.clientY - drag.y);
                apply();
            });
            ['pointerup', 'pointercancel'].forEach(function (type) {
                box.addEventListener(type, function () {
                    drag = null;
                    box.classList.remove('is-dragging');
                });
            });

            window.addEventListener('resize', function () {
                var v = box.clientWidth;
                if (panel.hidden || !v || v === st.v) return;
                var r = v / st.v;
                st.ox *= r; st.oy *= r; st.base *= r; st.s *= r; st.v = v;
                apply();
            });
        })();
    </script>
@endsection
