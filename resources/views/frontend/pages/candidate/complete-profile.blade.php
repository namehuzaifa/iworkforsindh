@extends('frontend.layouts.app')

@section('title', __('Complete your profile'))

{{-- Shown to a candidate until these details are given; see
     CandidateProfileCompletionController. Every field is required. --}}
@section('css')
    <style>
        .cp-card { background: #fff; border: 1px solid #e4e5e8; border-radius: 12px; padding: 28px; }
        .cp-card h4 { margin-bottom: 6px; }
        .cp-steps { color: #5e6670; font-size: 14px; margin-bottom: 24px; }
        .cp-card label.form-label { font-weight: 500; color: #18191c; margin-bottom: 6px; font-size: 14px; }
        .cp-card .req { color: #e05151; }
        .cp-card .form-control, .cp-card .form-select { height: 48px; }
        /* the theme turns the native arrow back on; keep only Bootstrap's */
        .cp-card select.form-select { -webkit-appearance: none !important; appearance: none !important; padding-left: 12px; }
        .cp-photo { display: flex; align-items: center; gap: 14px; padding: 10px 12px; margin: 0;
            border: 1px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; cursor: pointer; }
        .cp-photo input { display: none !important; }
        .cp-photo img { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; background: #fff; flex-shrink: 0; }
        .cp-photo span { font-size: 14px; color: #475569; word-break: break-all; }
        .cp-photo.is-invalid { border-color: #e05151; }
        .cp-section { font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: #767f8c;
            margin: 26px 0 12px; padding-top: 18px; border-top: 1px solid #eef0f2; }
        .cp-close { text-align: center; margin-top: 16px; font-size: 14px; color: #767f8c; }
        .cp-close button { background: none; border: 0; padding: 0; color: #e05151; text-decoration: underline; }
    </style>
@endsection

@section('main')
    <div class="container tw-py-10">
        <div class="row justify-content-center">
            <div class="col-xl-7 col-lg-8 col-md-10">
                <div class="cp-card">
                    <h4>{{ __('Complete your profile') }}</h4>
                    <p class="cp-steps">
                        {{ __('Employers see these details when you apply. Please fill in all of them correctly; you can change them later in Settings.') }}
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2" role="alert">
                            {{ __('Please correct the fields marked in red.') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('candidate.complete-profile.store') }}" enctype="multipart/form-data" novalidate>
                        @csrf

                        {{-- Photo --}}
                        <div class="mb-3">
                            <label class="form-label" for="photo">{{ __('Profile photo') }} <span class="req">*</span></label>
                            <label class="cp-photo @error('photo') is-invalid @enderror" for="photo">
                                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                                <img id="photoPreview" src="{{ $candidate->photo }}" alt="">
                                <span id="photoName">{{ $hasPhoto ? __('Click to change your photo') : __('Click to choose a clear photo of your face') }}</span>
                            </label>
                            <small class="text-gray-500">{{ __('JPG or PNG, at most 2 MB.') }}</small>
                            @error('photo') <span class="text-danger d-block small">{{ $message }}</span> @enderror
                        </div>

                        <div class="cp-section">{{ __('Identity') }}</div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="nic">{{ __('CNIC number') }} <span class="req">*</span></label>
                                <input id="nic" name="nic" type="text" inputmode="numeric" maxlength="15" data-mask="cnic"
                                    autocomplete="off" placeholder="42101-1234567-1"
                                    value="{{ old('nic', $selected['nic']) }}"
                                    class="form-control @error('nic') is-invalid @enderror">
                                @error('nic') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="phone">{{ __('Mobile number') }} <span class="req">*</span></label>
                                <input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="12" data-mask="phone"
                                    autocomplete="tel" placeholder="0300-1234567"
                                    value="{{ old('phone', $selected['phone']) }}"
                                    class="form-control @error('phone') is-invalid @enderror">
                                @error('phone') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="gender">{{ __('Gender') }} <span class="req">*</span></label>
                                <select id="gender" name="gender" class="form-control form-select @error('gender') is-invalid @enderror">
                                    <option value="" disabled @selected(! old('gender', $candidate->gender))>{{ __('Select') }}</option>
                                    @foreach (['male' => __('Male'), 'female' => __('Female'), 'other' => __('Other')] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('gender', $candidate->gender) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('gender') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="birth_date">{{ __('Date of birth') }} <span class="req">*</span></label>
                                <input id="birth_date" name="birth_date" type="date"
                                    max="{{ now()->subYears(16)->toDateString() }}" min="{{ now()->subYears(70)->toDateString() }}"
                                    value="{{ old('birth_date', $selected['birth_date']) }}"
                                    class="form-control @error('birth_date') is-invalid @enderror">
                                @error('birth_date') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="cp-section">{{ __('Where you live') }}</div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="district">{{ __('District / city') }} <span class="req">*</span></label>
                                <select id="district" name="district" class="form-control form-select @error('district') is-invalid @enderror">
                                    <option value="" disabled @selected(! old('district', $selected['district']))>{{ __('Select your district') }}</option>
                                    @foreach ($cities as $id => $label)
                                        <option value="{{ $id }}" @selected(old('district', $selected['district']) === $id)>{{ $label }}</option>
                                    @endforeach
                                    <option value="other" @selected(old('district', $selected['district']) === 'other')>{{ __('Other city (outside Sindh)') }}</option>
                                </select>
                                @error('district') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3" id="other-city-group" @if (old('district', $selected['district']) !== 'other') hidden @endif>
                                <label class="form-label" for="other_city">{{ __('Your city') }} <span class="req">*</span></label>
                                <input id="other_city" name="other_city" type="text" maxlength="60"
                                    value="{{ old('other_city', $selected['other_city']) }}"
                                    class="form-control @error('other_city') is-invalid @enderror">
                                @error('other_city') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="cp-section">{{ __('Education and work') }}</div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="education">{{ __('Education') }} <span class="req">*</span></label>
                                <select id="education" name="education" class="form-control form-select @error('education') is-invalid @enderror">
                                    <option value="" disabled @selected(! old('education', $selected['education']))>{{ __('Select your highest education') }}</option>
                                    @foreach ($educations as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('education', $selected['education']) === (string) $item->id)>{{ $item->name }}</option>
                                    @endforeach
                                </select>
                                @error('education') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="experience">{{ __('Experience') }} <span class="req">*</span></label>
                                <select id="experience" name="experience" class="form-control form-select @error('experience') is-invalid @enderror">
                                    <option value="" disabled @selected(! old('experience', $selected['experience']))>{{ __('Select your experience') }}</option>
                                    @foreach ($experiences as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('experience', $selected['experience']) === (string) $item->id)>{{ $item->name }}</option>
                                    @endforeach
                                </select>
                                @error('experience') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label" for="profession">{{ __('Profession') }} <span class="req">*</span></label>
                                <select id="profession" name="profession" class="form-control form-select @error('profession') is-invalid @enderror">
                                    <option value="" disabled @selected(! old('profession', $selected['profession']))>{{ __('Select your profession') }}</option>
                                    @foreach ($professions as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('profession', $selected['profession']) === (string) $item->id)>{{ $item->name }}</option>
                                    @endforeach
                                </select>
                                @error('profession') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-2">{{ __('Save and continue') }}</button>
                    </form>
                </div>

                {{-- the same "Close account" as in settings, which this page stands in front of --}}
                <form class="cp-close" action="{{ route('candidate.settingUpdate') }}" method="POST"
                    onsubmit="return confirm('{{ __('Delete your account and everything in it? This cannot be undone.') }}');">
                    @csrf
                    @method('put')
                    <input type="hidden" name="type" value="account-delete">
                    {{ __('Don\'t want an account?') }} <button type="submit">{{ __('Close my account') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <x-pk-id-mask />
    <script>
        (function () {
            var photo = document.getElementById('photo');
            photo.addEventListener('change', function () {
                var file = this.files && this.files[0];
                if (!file) return;
                document.getElementById('photoName').textContent = file.name;
                var reader = new FileReader();
                reader.onload = function (e) { document.getElementById('photoPreview').src = e.target.result; };
                reader.readAsDataURL(file);
            });

            var district = document.getElementById('district');
            var other = document.getElementById('other-city-group');
            district.addEventListener('change', function () {
                other.hidden = this.value !== 'other';
                if (!other.hidden) document.getElementById('other_city').focus();
            });
        })();
    </script>
@endsection
