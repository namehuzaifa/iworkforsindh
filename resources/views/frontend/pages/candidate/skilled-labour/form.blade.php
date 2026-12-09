@extends('frontend.layouts.app')

@section('title', $labor ? __('Edit Skilled Labour Listing') : __('List Yourself as Skilled Labour'))

@section('css')
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/bootstrap-datepicker.min.css') }}">
    <style>
        .sl-card { border: 1px solid #e5e7eb; border-radius: 10px; margin-bottom: 20px; background: #fff; }
        .sl-card-header { padding: 12px 18px; border-bottom: 1px solid #e5e7eb; font-weight: 600; }
        .sl-card-body { padding: 18px; }
        .required-field::after { content: " *"; color: #dc2626; }
        .sl-upload { cursor: pointer; display: block; }
        .sl-upload input { display: none; }
        .sl-preview { width: 100%; height: 140px; object-fit: contain; border: 1px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; }
        .sl-from-profile { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f8fafc; }
        .sl-intro { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; }
    </style>
@endsection

@section('main')
    <div class="dashboard-wrapper">
        <div class="container">
            <div class="row">
                <x-website.candidate.sidebar />
                <div class="col-lg-9">
                    <div class="dashboard-right tw-ps-0 lg:tw-ps-5">
                        <div class="dashboard-right-header">
                            <div class="left-text">
                                <h5>{{ $labor ? __('Edit Skilled Labour Listing') : __('List Yourself as Skilled Labour') }}</h5>
                                <p class="m-0">{{ __('People looking for skilled workers can find you and call you.') }}</p>
                            </div>
                            <span class="sidebar-open-nav">
                                <i class="ph-list"></i>
                            </span>
                        </div>

                        <div class="sl-intro">
                            @if ($labor)
                                {{ __('After you save changes, your listing goes to the admin for approval again.') }}
                            @else
                                {{ __('Fill in your details. Your listing will be shown on the Skilled Helper page after an admin approves it.') }}
                            @endif
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form id="skilledLabourForm" method="POST" enctype="multipart/form-data"
                            action="{{ $labor ? route('candidate.skilled-labour.update') : route('candidate.skilled-labour.store') }}">
                            @csrf
                            @if ($labor)
                                @method('PUT')
                            @endif

                            {{-- Personal Information --}}
                            <div class="sl-card">
                                <div class="sl-card-header">{{ __('Personal Information') }}</div>
                                <div class="sl-card-body">
                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label for="name" class="form-label required-field">{{ __('Full Name') }}</label>
                                            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $prefill['name'] ?? '') }}" required maxlength="255">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="cnic" class="form-label required-field">CNIC</label>
                                            <input type="text" class="form-control" id="cnic" name="cnic" value="{{ old('cnic', $prefill['cnic'] ?? '') }}" placeholder="XXXXX-XXXXXXX-X" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label required-field">{{ __('Phone Number') }}</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone', $prefill['phone'] ?? '') }}" placeholder="03XXXXXXXXX" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="gender" class="form-label required-field">{{ __('Gender') }}</label>
                                            @php $gender = old('gender', $prefill['gender'] ?? 'male'); @endphp
                                            <select class="form-control" id="gender" name="gender" required>
                                                <option value="male" {{ $gender === 'male' ? 'selected' : '' }}>{{ __('Male') }}</option>
                                                <option value="female" {{ $gender === 'female' ? 'selected' : '' }}>{{ __('Female') }}</option>
                                                <option value="other" {{ $gender === 'other' ? 'selected' : '' }}>{{ __('Other') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="marital_status" class="form-label">{{ __('Marital Status') }}</label>
                                            @php $marital = old('marital_status', $prefill['marital_status'] ?? ''); @endphp
                                            <select class="form-control" id="marital_status" name="marital_status">
                                                <option value="">{{ __('Select') }}</option>
                                                @foreach (['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed'] as $value => $label)
                                                    <option value="{{ $value }}" {{ $marital === $value ? 'selected' : '' }}>{{ __($label) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="birth_date" class="form-label required-field">{{ __('Date of Birth') }}</label>
                                            <input type="text" class="form-control" id="birth_date" name="birth_date" value="{{ old('birth_date', $prefill['birth_date'] ?? '') }}" placeholder="YYYY-MM-DD" autocomplete="off" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Work Information --}}
                            <div class="sl-card">
                                <div class="sl-card-header">{{ __('Work Information') }}</div>
                                <div class="sl-card-body">
                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label for="profession_id" class="form-label required-field">{{ __('Profession') }}</label>
                                            @php $professionId = (string) old('profession_id', $prefill['profession_id'] ?? ''); @endphp
                                            {{-- profession already chosen in profile settings: show it, ask only if they want to change --}}
                                            @php $useProfileProfession = $profileProfession && ! $errors->has('profession_id') && $professionId === (string) $profileProfession->id; @endphp
                                            @if ($useProfileProfession)
                                                <div class="sl-from-profile" id="professionSummary">
                                                    <span><strong>{{ $profileProfession->name }}</strong>
                                                        <small class="text-muted">({{ __('from your profile') }})</small></span>
                                                    <button type="button" class="btn btn-sm btn-outline-primary" id="changeProfession">{{ __('Change') }}</button>
                                                </div>
                                            @endif
                                            <div id="professionSelect" class="{{ $useProfileProfession ? 'd-none' : '' }}">
                                                <select class="form-control sl-select2" id="profession_id" name="profession_id" required>
                                                    <option value="">{{ __('Select Profession') }}</option>
                                                    @foreach ($professions as $profession)
                                                        <option value="{{ $profession->id }}" {{ $professionId === (string) $profession->id ? 'selected' : '' }}>{{ $profession->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="vage_per_day" class="form-label required-field">{{ __('Wage per day') }}</label>
                                            <input type="text" class="form-control" id="vage_per_day" name="vage_per_day" value="{{ old('vage_per_day', $prefill['vage_per_day'] ?? '') }}" placeholder="e.g. 2000" required maxlength="255">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="work_location" class="form-label required-field">{{ __('Work location') }}</label>
                                            <x-forms.sindh-city-select name="work_location" class="form-control sl-select2" :selected="$prefill['work_location'] ?? null" />
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label for="description" class="form-label required-field">{{ __('About your work') }}</label>
                                            <textarea class="form-control" id="description" name="description" rows="5" required maxlength="5000"
                                                placeholder="{{ __('Your experience, the kind of work you do, your availability...') }}">{{ old('description', $prefill['description'] ?? '') }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Photos --}}
                            <div class="sl-card">
                                <div class="sl-card-header">{{ __('Photo and CNIC') }}</div>
                                <div class="sl-card-body">
                                    @if ($labor)
                                        <p class="text-muted small">{{ __('Choose a new picture only if you want to change it.') }}</p>
                                    @endif
                                    <div class="row">
                                        @foreach ([
                                            'image' => __('Your Photo'),
                                            'cnic_front_image' => __('CNIC Front'),
                                            'cnic_back_image' => __('CNIC Back'),
                                        ] as $field => $label)
                                            @php
                                                // the profile photo is used unless they pick another one
                                                $fromProfile = $field === 'image' && ! $labor && $profilePhoto;
                                                $required = ! $labor && ! $fromProfile;
                                                $preview = match (true) {
                                                    $labor && (bool) $labor->$field => asset($labor->$field),
                                                    $fromProfile => asset($profilePhoto),
                                                    default => asset('backend/image/default.png'),
                                                };
                                            @endphp
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label {{ $required ? 'required-field' : '' }}" for="{{ $field }}">{{ $label }}</label>
                                                <label class="sl-upload" for="{{ $field }}">
                                                    <input type="file" id="{{ $field }}" name="{{ $field }}" accept="image/*" {{ $required ? 'required' : '' }}
                                                        data-preview="{{ $field }}_preview">
                                                    <img id="{{ $field }}_preview" class="sl-preview" alt="{{ $label }}" src="{{ $preview }}">
                                                </label>
                                                @if ($fromProfile)
                                                    <small class="text-muted">{{ __('Your profile photo will be used. Click to choose a different one.') }}</small>
                                                @else
                                                    <small class="text-muted">{{ __('Click to choose. Max 2 MB.') }}</small>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end" style="gap: 10px;">
                                @if ($labor)
                                    <a href="{{ route('candidate.skilled-labour.show') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                                @endif
                                <button type="submit" class="btn btn-primary" id="slSubmit">
                                    {{ $labor ? __('Save and send for approval') : __('Submit for approval') }}
                                </button>
                            </div>
                        </form>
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
        $(function () {
            $('#birth_date').datepicker({
                format: 'yyyy-mm-dd',
                endDate: '-1d',
                autoclose: true,
            });

            $('.sl-select2').select2({ width: '100%' });

            // profession from profile: show the list only when they want to change it
            $('#changeProfession').on('click', function () {
                $('#professionSummary').addClass('d-none');
                $('#professionSelect').removeClass('d-none');
                $('#profession_id').select2('open');
            });

            // picture preview
            $('input[type=file][data-preview]').on('change', function () {
                const file = this.files[0];
                if (file) {
                    document.getElementById(this.dataset.preview).src = URL.createObjectURL(file);
                }
            });

            // CNIC as XXXXX-XXXXXXX-X
            $('#cnic').on('input', function () {
                let v = this.value.replace(/\D/g, '');
                if (v.length > 5) v = v.substring(0, 5) + '-' + v.substring(5);
                if (v.length > 13) v = v.substring(0, 13) + '-' + v.substring(13);
                this.value = v.substring(0, 15);
            }).trigger('input');

            // phone: digits only
            $('#phone').on('input', function () {
                this.value = this.value.replace(/\D/g, '').substring(0, 11);
            });

            // no double submit
            $('#skilledLabourForm').on('submit', function () {
                $('#slSubmit').prop('disabled', true).text('{{ __('Please wait...') }}');
            });
        });
    </script>
@endsection
