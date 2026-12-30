{{--
    The form a rider fills in for a labourer. $labor: the labourer that is changed, or null for a new one.
    The CNIC number and its pictures are shown here only to the rider who registered the labourer.
--}}
@php
    $labor = $labor ?? null;
    $filled = fn ($name) => old($name, $labor?->$name);
    $invalid = fn ($name) => $errors->has($name) ? 'is-invalid' : '';
    $born = old('birth_date', $labor?->birth_date ? \Carbon\Carbon::parse($labor->birth_date)->format('Y-m-d') : null);
@endphp

@if ($errors->any())
    <div class="alert-card alert-card--danger mb-6" role="alert"><i class="bi bi-exclamation-circle"></i><div>{{ __('Please correct the marked fields.') }}</div></div>
@endif

<form id="skilledLabourForm" action="{{ $labor ? route('skilled-labour.update', $labor->id) : route('skilled-labour.store') }}" method="POST" enctype="multipart/form-data" data-busy-submit>
    @csrf
    @if ($labor) @method('PUT') @endif

    <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-person"></i></span><div><h2>{{ __('Personal Information') }}</h2><p>{{ __('Please fill all required fields') }}</p></div></div>
        <div class="form-grid">
            <x-iw.field class="span-2" name="name" :label="__('full_name')" required>
                <input class="input {{ $invalid('name') }}" type="text" id="name" name="name" value="{{ $filled('name') }}" maxlength="255" required>
            </x-iw.field>
            <x-iw.field name="cnic" :label="__('CNIC')" required>
                <input class="input {{ $invalid('cnic') }}" type="text" id="cnic" name="cnic" value="{{ $filled('cnic') }}" placeholder="XXXXX-XXXXXXX-X" inputmode="numeric" autocomplete="off" data-cnic required>
            </x-iw.field>
            <x-iw.field name="phone" :label="__('phone_number')" required>
                <input class="input {{ $invalid('phone') }}" type="tel" id="phone" name="phone" value="{{ $filled('phone') }}" inputmode="numeric" data-digits="11" required>
            </x-iw.field>
            <x-iw.field name="gender" :label="__('gender')" required>
                <select class="select {{ $invalid('gender') }}" id="gender" name="gender" required>
                    @foreach (['male' => __('male'), 'female' => __('female'), 'other' => __('other')] as $key => $label)<option value="{{ $key }}" @selected(($filled('gender') ?: 'male') == $key)>{{ $label }}</option>@endforeach
                </select>
            </x-iw.field>
            <x-iw.field name="marital_status" :label="__('marital_status')">
                <select class="select {{ $invalid('marital_status') }}" id="marital_status" name="marital_status">
                    <option value="">{{ __('select') }}</option>
                    @foreach (['single' => __('single'), 'married' => __('married'), 'divorced' => __('Divorced'), 'widowed' => __('Widowed')] as $key => $label)<option value="{{ $key }}" @selected($filled('marital_status') == $key)>{{ $label }}</option>@endforeach
                </select>
            </x-iw.field>
            <x-iw.field name="birth_date" :label="__('date_of_birth')" required>
                <input class="input {{ $invalid('birth_date') }}" type="date" id="birth_date" name="birth_date" value="{{ $born }}" max="{{ now()->format('Y-m-d') }}" required>
            </x-iw.field>
        </div>
    </div>

    <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-tools"></i></span><div><h2>{{ __('Professional Information') }}</h2></div></div>
        <div class="form-grid">
            <x-iw.field name="profession_id" :label="__('profession')" required>
                <select class="select {{ $invalid('profession_id') }}" id="profession_id" name="profession_id" required>
                    <option value="">{{ __('select_profession') }}</option>
                    @foreach ($professions as $profession)<option value="{{ $profession->id }}" @selected($filled('profession_id') == $profession->id)>{{ $profession->name }}</option>@endforeach
                </select>
            </x-iw.field>
            <x-iw.field name="vage_per_day" :label="__('Wage per day')" required>
                <input class="input {{ $invalid('vage_per_day') }}" type="text" id="vage_per_day" name="vage_per_day" value="{{ $filled('vage_per_day') }}" maxlength="255" required>
            </x-iw.field>
            <x-iw.field class="span-2" name="work_location" :label="__('Work location')" required>
                <x-forms.sindh-city-select name="work_location" :selected="$labor?->work_location" class="select {{ $invalid('work_location') }}" />
            </x-iw.field>
            <x-iw.field class="span-2" name="description" :label="__('description')" required>
                <textarea class="textarea {{ $invalid('description') }}" id="description" name="description" rows="5" required>{{ $filled('description') }}</textarea>
            </x-iw.field>
        </div>
    </div>

    <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-image"></i></span><div><h2>{{ __('Document Upload') }}</h2><p>{{ $labor ? __('Leave blank to keep current files') : __('Pictures up to 2 MB each') }}</p></div></div>
        <div class="grid grid-3">
            @foreach (['image' => __('Profile Photo'), 'cnic_front_image' => __('CNIC Front Image'), 'cnic_back_image' => __('CNIC Back Image')] as $name => $label)
                <x-iw.field class="photo-field" :name="$name" :label="$label" :required="! $labor">
                    <label class="photo-field__box" for="{{ $name }}">
                        <img src="{{ $labor?->$name ? asset($labor->$name) : '' }}" alt="{{ $label }}" data-preview="{{ $name }}" @unless ($labor?->$name) hidden @endunless>
                        <span data-empty="{{ $name }}" @if ($labor?->$name) hidden @endif><i class="bi bi-cloud-arrow-up"></i>{{ __('Choose a picture') }}</span>
                    </label>
                    <input type="file" id="{{ $name }}" name="{{ $name }}" accept="image/*" data-picture @required(! $labor)>
                </x-iw.field>
            @endforeach
        </div>
    </div>

    <div class="form-actions">
        @if ($labor)
            <a class="btn btn-outline" href="{{ route('skilled-labour.index') }}">{{ __('cancel') }}</a>
            <button class="btn btn-primary" type="submit">{{ __('update') }}</button>
        @else
            <button class="btn btn-outline" type="reset">{{ __('Reset') }}</button>
            <button class="btn btn-primary" type="submit">{{ __('submit') }}</button>
        @endif
    </div>
</form>
