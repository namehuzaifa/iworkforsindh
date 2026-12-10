@extends('backend.layouts.app')
@section('title')
{{ __('edit_candidate') }}
@endsection
@section('content')
@if (userCan('candidate.create'))
<div class="container-fluid">
    <form action="{{ route('candidate.update', $candidate->id) }}" method="POST" enctype="multipart/form-data">
        @method('PUT')
        @csrf
        <div class="card">
            <div class="card-header">
                <h4 class="card-title line-height-36">{{ __('edit_candidate') }}</h4>
                <button type="submit"
                    class="btn bg-primary float-right d-flex align-items-center justify-content-center">
                    <i class="fas fa-sync"></i>&nbsp;
                    {{ __('save') }}
                </button>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        {{ __('account_details') }}
                    </div>
                    <div class="card-body row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <x-forms.label name="name" />
                                <x-forms.input type="text" name="name" placeholder="name"
                                    value="{{ old('name', $user->name) }}" />
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <x-forms.label name="email" />
                                <x-forms.input type="email" value="{{ old('email', $user->email) }}" name="email"
                                    placeholder="email" />
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <div class="form-group">
                                    <x-forms.label name="password" :required="false" />
                                    <x-forms.input type="password" name="password" placeholder="password" />
                                </div>
                            </div>
                        </div>
                        {{-- formatted while typing (x-pk-id-mask); saved as digits --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nic">CNIC number</label>
                                <input type="text" name="nic" id="nic" data-mask="cnic" inputmode="numeric" maxlength="15"
                                    value="{{ old('nic', $user->nic ? \App\Support\PakistanId::formatCnic($user->nic) : '') }}"
                                    placeholder="42101-1234567-1" class="form-control @error('nic') is-invalid @enderror">
                                @error('nic')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="phone">Mobile number</label>
                                <input type="tel" name="phone" id="phone" data-mask="phone" inputmode="numeric" maxlength="12"
                                    value="{{ old('phone', $user->phone ? \App\Support\PakistanId::formatPhone($user->phone) : '') }}"
                                    placeholder="0300-1234567" class="form-control @error('phone') is-invalid @enderror">
                                @error('phone')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        City / District
                    </div>
                    {{-- the same choice as the candidate's "Complete your profile" (no map) --}}
                    <div class="card-body row">
                        <div class="col-md-6 form-group mb-0">
                            <label for="district">District</label>
                            <select name="district" id="district" class="form-control select2bs4 w-100-p @error('district') is-invalid @enderror">
                                <option value="">Not set</option>
                                @foreach ($cities as $id => $label)
                                    <option value="{{ $id }}" @selected(old('district', $district) === $id)>{{ $label }}</option>
                                @endforeach
                                <option value="{{ \App\Support\CandidateLocation::OTHER }}" @selected(old('district', $district) === \App\Support\CandidateLocation::OTHER)>Other city (outside Sindh)</option>
                            </select>
                            @error('district')
                                <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                        </div>
                        <div class="col-md-6 form-group mb-0" id="other-city-group" @if (old('district', $district) !== \App\Support\CandidateLocation::OTHER) hidden @endif>
                            <label for="other_city">City name</label>
                            <input type="text" name="other_city" id="other_city" value="{{ old('other_city', $otherCity) }}"
                                placeholder="e.g. Lahore" class="form-control @error('other_city') is-invalid @enderror">
                            @error('other_city')
                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                        </div>
                        @if ($candidate->exact_location)
                            <div class="col-12 mt-2 text-muted small">Saved now: {{ $candidate->exact_location }}</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        {{ __('image') }}
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <x-forms.label name="image" />
                                <input name="image" type="file" data-show-errors="true" data-width="100%"
                                    data-default-file="{{ asset($candidate->photo) }}" class="dropify">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        {{ __('files') }}
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <x-forms.label name="cv" />
                                    <div class="custom-file">
                                        <input name="cv" type="file"
                                            class="custom-file-input @error('cv') is-invalid @enderror"
                                            accept="application/pdf">
                                        <label class="custom-file-label" for="cvInputFile">{{ __('choose_cv') }}</label>
                                        @error('cv')
                                        <span class="error invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    
                                    @if($candidate?->getCVPath)
                                    @foreach ($candidate?->getCVPath as $index => $item)
                                    <div class="mt-2">
                                        <a href="{{ asset($item->file) }}" target="_blank">
                                            {{ __('view_uploaded_cv') ." ". $index +1}}
                                        </a>
                                    </div>
                                    @endforeach
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        {{ __('profile_details') }}
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <x-forms.label name="profession" />
                                    <select name="profession_id" id="profession"
                                        class="select2bs4 form-control @error('profession_id') is-invalid @enderror">
                                        @foreach ($professions as $profession)
                                        <option {{ $profession->id == old('profession_id', $candidate->profession_id) ?
                                            'selected' : '' }}
                                            value="{{ $profession->id }}">
                                            {{ $profession->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                    @error('profession_id')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <x-forms.label name="experience" />
                                    <select name="experience" id="experience"
                                        class="form-control select2bs4 @error('experience') is-invalid @enderror">
                                        @foreach ($experiences as $experience)
                                        <option {{ old('experience', $candidate->experience_id) == $experience->id ?
                                            'selected' : '' }}
                                            value="{{ $experience->id }}">{{ $experience->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                    @error('experience')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <x-forms.label name="job_role" />
                                    <select name="role_id"
                                        class="form-control select2bs4 @error('role_id') is-invalid @enderror"
                                        id="role_id">
                                        <option value=""> {{ __('select_one') }}</option>
                                        @foreach ($job_roles as $role)
                                        <option {{ old('role_id', $candidate->role_id) == $role->id ? 'selected' : '' }}
                                            value="{{ $role->id }}"> {{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('role_id')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <x-forms.label name="education" />
                                    <select name="education" id="education"
                                        class="form-control select2bs4 @error('education') is-invalid @enderror">
                                        @foreach ($educations as $education)
                                        <option {{ $education->id == old('education_id', $candidate->education_id) ?
                                            'selected' : '' }}
                                            value="{{ $education->id }}"> {{ $education->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('education')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <x-forms.label name="gender" />
                                    <select name="gender" id="gender"
                                        class="form-control @error('gender') is-invalid @enderror">
                                        <option value="male" {{ $candidate->gender == 'male' ? 'selected' : '' }}>
                                            {{ __('male') }}</option>
                                        <option value="female" {{ $candidate->gender == 'female' ? 'selected' : '' }}>
                                            {{ __('female') }}</option>
                                        <option value="other" {{ $candidate->gender == 'other' ? 'selected' : '' }}>
                                            {{ __('other') }}</option>
                                    </select>
                                    @error('gender')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <x-forms.label name="website" />
                                    <input type="text" id="website" name="website"
                                        value="{{ old('website', $candidate->website) }}"
                                        class="form-control @error('website') is-invalid @enderror"
                                        placeholder="{{ __('website') }}">
                                    @error('website')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <x-forms.label name="birth_date" />
                                    <input type="text" value="{{ old('birth_date', $candidate->birth_date ? date('d-m-Y', strtotime($candidate->birth_date)) : '') }}"
                                        class="form-control @error('birth_date') is-invalid @enderror" name="birth_date"
                                        id="birth_date" placeholder="{{ __('birth_date') }}">
                                    @error('birth_date')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <x-forms.label name="marital_status" />
                                    <select id="marital_status" name="marital_status"
                                        class="form-control @error('marital_status') is-invalid @enderror">
                                        <option>{{ __('marital_status') }}</option>
                                        <option value="married" @if ($candidate->marital_status == 'married') selected
                                            @endif>
                                            {{ __('married') }}</option>
                                        <option value="single" @if ($candidate->marital_status == 'single') selected
                                            @endif>
                                            {{ __('single') }}</option>
                                    </select>
                                    @error('marital_status')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <x-forms.label name="skills" :required="false" />
                                    <select id="skills" name="skills[]"
                                        class="select2-taggable form-control @error('skills') is-invalid @enderror"
                                        multiple>
                                        @foreach ($skills as $skill)
                                        <option {{ $candidate->skills ? (in_array($skill->id,
                                            $candidate->skills->pluck('id')->toArray()) ? 'selected' : '') : '' }}
                                            value="{{ $skill->id }}">{{ $skill->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('skills')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <x-forms.label name="languages" :required="false" />
                                    <select id="languages" name="languages[]" multiple
                                        class="select2bs4 form-control @error('languages') is-invalid @enderror">
                                        @foreach ($candidate_languages as $language)
                                        <option {{ $candidate->languages ? (in_array($language->id,
                                            $candidate->languages->pluck('id')->toArray()) ? 'selected' : '') : '' }}
                                            value="{{ $language->id }}">{{ $language->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('languages')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <x-forms.label name="bio" :required="false" />
                                    <textarea name="bio" id="image_ckeditor" placeholder="{{ __('bio') }}"
                                        value="{{ old('bio') }}" class="form-control @error('bio') is-invalid @enderror"
                                        id="bio" cols="1" rows="4">{!! $candidate->bio !!}</textarea>
                                    @error('bio')
                                    <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endif
@endsection
@section('style')
<link rel="stylesheet" href="{{ asset('backend') }}/plugins/select2/css/select2.min.css">
<link rel="stylesheet" href="{{ asset('backend') }}/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
<link rel="stylesheet" href="{{ asset('frontend') }}/assets/css/bootstrap-datepicker.min.css">
<style>
    .ck-editor__editable_inline {
        min-height: 300px;
    }

    .select2-results__option[aria-selected=true] {
        display: none;
    }

    .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice {
        color: #fff;
        border: 1px solid #fff;
        background: #007bff;
        border-radius: 30px;
    }

    .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice__remove {
        color: #fff;
    }
</style>
@endsection

@section('script')
@livewireScripts
<x-pk-id-mask />
<script>
    $(document).ready(function() {
            $('.select21').select2();
        });
        window.addEventListener('render-select2', event => {
            console.log('fired');
            $('.select21').select2();
        })
</script>
@stack('js')
<script src="{{ asset('backend/plugins/select2/js/select2.full.min.js') }}"></script>
<script src="{{ asset('frontend/assets/js/bootstrap-datepicker.min.js') }}"></script>
<script src="{{ asset('frontend') }}/assets/js/axios.min.js"></script>
<script src="{{ asset('backend') }}/plugins/dropify/js/dropify.min.js"></script>
@if (app()->getLocale() == 'ar')
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/locales/bootstrap-datepicker.ar.min.js
                                            "></script>
@endif
<script>
    $('#customFile').on('change', function(event) {
            $('#defaulthide').addClass('d-block')
            $('#defaulthide').removeClass('d-none')
        });
        // dropify image
        $('.dropify').dropify();
        //init datepicker
        $(document).ready(function() {
            $('#birth_date').datepicker({
                format: 'dd-mm-yyyy',
                isRTL: "{{ app()->getLocale() == 'ar' ? true : false }}",
                language: "{{ app()->getLocale() }}",
            });
        });
        //Initialize Select2 Elements
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        })
        $('.select2-taggable').select2({
            theme: 'bootstrap4',
            tags: true
        })
</script>
<script>
    document.querySelector('.custom-file-input').addEventListener('change', function (e) {
        var fileName = e.target.files[0].name;
        var label = e.target.nextElementSibling;
        label.textContent = fileName;
    });
</script>
<script>
    // "Other city" asks for the city name
    $('#district').on('change', function () {
        $('#other-city-group').prop('hidden', this.value !== 'other');
    });
</script>
<script type="text/javascript">
    $(document).ready(function() {
            $("[data-toggle=tooltip]").tooltip()
        })
</script>
@endsection