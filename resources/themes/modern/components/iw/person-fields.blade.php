{{--
    Who is signing up: name, CNIC (an employer gives the company's NTN instead) and
    mobile number. Used by the sign-up form and by "finish signing up" after Google.
    Goes with radio buttons named "role".

    The admin's custom script (Settings > Custom CSS & JS) also changes the
    placeholders of "name" and "nic" when the role changes.
--}}
@props(['name' => null])

@php $company = old('role', request('role')) === 'company'; @endphp

<div class="field">
    <label class="label" for="name"><span id="name-label" data-person="{{ __('full_name') }}" data-company="{{ __('Company Name') }}">{{ $company ? __('Company Name') : __('full_name') }}</span> <span class="req">*</span></label>
    <input class="input @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $name) }}" maxlength="255" autocomplete="name" placeholder="{{ $company ? __('Company Name') : __('full_name') }}" required>
    @error('name')<span class="field__error" role="alert">{{ __($message) }}</span>@enderror
</div>

<div class="form-grid">
    {{-- typed as 42101-1234567-1, stored as 13 digits --}}
    <div class="field" id="nic-group" @if ($company) hidden @endif>
        <label class="label" for="nic">{{ __('CNIC number') }} <span class="req">*</span></label>
        <input class="input @error('nic') is-invalid @enderror" id="nic" name="nic" type="text" value="{{ old('nic') }}" data-mask="cnic" inputmode="numeric" maxlength="15" autocomplete="off"
            pattern="\d{5}-?\d{7}-?\d" title="{{ __('CNIC number e.g. 42101-1234567-1') }}" placeholder="42101-1234567-1" required @disabled($company)>
        @error('nic')<span class="field__error" role="alert">{{ __($message) }}</span>@enderror
    </div>
    {{-- employers: the company's NTN, in place of a CNIC --}}
    <div class="field" id="ntn-group" @unless ($company) hidden @endunless>
        <label class="label" for="ntn">{{ __('Company NTN') }} <span class="req">*</span></label>
        <input class="input @error('ntn') is-invalid @enderror" id="ntn" name="ntn" type="text" value="{{ old('ntn') }}" data-mask="ntn" inputmode="numeric" maxlength="9" autocomplete="off"
            pattern="\d{7}-?\d" title="{{ __('Company NTN e.g. 1234567-8') }}" placeholder="1234567-8" required @disabled(! $company)>
        @error('ntn')<span class="field__error" role="alert">{{ __($message) }}</span>@enderror
    </div>
    {{-- typed as 0300-1234567 (or +92 300 …), stored as 03001234567 --}}
    <div class="field">
        <label class="label" for="phone">{{ __('Mobile number') }} <span class="req">*</span></label>
        <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" value="{{ old('phone') }}" data-mask="phone" inputmode="numeric" maxlength="12" autocomplete="tel"
            pattern="\d{4}-?\d{7}" title="{{ __('Mobile number e.g. 0300-1234567') }}" placeholder="0300-1234567" required>
        @error('phone')<span class="field__error" role="alert">{{ __($message) }}</span>@enderror
    </div>
</div>

@pushOnce('script')
    <x-pk-id-mask />
    <script>
        $(function() {
            // employers give the company's NTN, everyone else a CNIC
            function showRole() {
                var company = $('input[name="role"]:checked').val() === 'company';
                var label = $('#name-label');
                label.text(company ? label.data('company') : label.data('person'));
                $('#ntn-group').prop('hidden', !company);
                $('#ntn').prop('disabled', !company);
                $('#nic-group').prop('hidden', company);
                $('#nic').prop('disabled', company);
                // after the site's custom script, which calls the CNIC "NIC" or "NTN"
                setTimeout(function() {
                    $('#name').attr('placeholder', label.text());
                    $('#nic').attr('placeholder', '42101-1234567-1');
                }, 0);
            }
            showRole();
            $('input[name="role"]').on('change', showRole);
        });
    </script>
@endPushOnce
