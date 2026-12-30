{{-- The profile of a skilled labourer: in the pop-up of /skilled-helper and on its own page. The phone number shows after the terms are accepted. --}}
<div data-labour-box>
    <div class="labour" data-labour-details>
        <div>
            <img class="labour__photo" src="{{ asset($labor->image ?: 'backend/image/default.png') }}" alt="{{ $labor->name }}">
            <h2 class="labour__name">{{ $labor->name }}</h2>
            <p class="text-muted mb-0">{{ $labor->profession?->name }}@if ($labor->skill) - {{ $labor->skill->name }}@endif</p>
            <div class="labour__contact">
                <span class="text-muted">{{ __('phone') }}</span>
                <strong>
                    <span data-phone-masked>{{ Str::mask((string) $labor->phone, '*', 2, max(0, Str::length((string) $labor->phone) - 4)) }}</span>
                    <a data-phone href="tel:{{ preg_replace('/[^\d+]/', '', (string) $labor->phone) }}" hidden>{{ $labor->phone }}</a>
                </strong>
                <button type="button" class="btn btn-green btn-sm btn-block" data-show-phone><i class="bi bi-telephone"></i>{{ __('Show phone number') }}</button>
            </div>
        </div>
        <div>
            @auth
                <section>
                    <h3>{{ __('Personal Details') }}</h3>
                    <div class="overview">
                        <div class="overview__item"><i class="bi bi-person"></i><div><small>{{ __('gender') }}</small><strong>{{ ucfirst($labor->gender) }}</strong></div></div>
                        <div class="overview__item"><i class="bi bi-calendar-event"></i><div><small>{{ __('date_of_birth') }}</small><strong>{{ \Carbon\Carbon::parse($labor->birth_date)->format('d M Y') }}</strong></div></div>
                        <div class="overview__item"><i class="bi bi-heart"></i><div><small>{{ __('marital_status') }}</small><strong>{{ $labor->marital_status ? ucfirst($labor->marital_status) : __('Not specified') }}</strong></div></div>
                    </div>
                </section>
            @endauth
            <section>
                <h3>{{ __('Professional Details') }}</h3>
                <div class="overview">
                    <div class="overview__item"><i class="bi bi-tools"></i><div><small>{{ __('profession') }}</small><strong>{{ $labor->profession?->name ?: __('Not specified') }}</strong></div></div>
                    @if ($labor->skill)<div class="overview__item"><i class="bi bi-stars"></i><div><small>{{ __('Skill') }}</small><strong>{{ $labor->skill->name }}</strong></div></div>@endif
                    <div class="overview__item"><i class="bi bi-cash-stack"></i><div><small>{{ __('Wage per day') }}</small><strong>{{ $labor->vage_per_day ?: __('Not specified') }}</strong></div></div>
                    <div class="overview__item"><i class="bi bi-geo-alt"></i><div><small>{{ __('Work location') }}</small><strong>{{ $labor->work_location ?: __('Not specified') }}</strong></div></div>
                </div>
            </section>
            <section>
                <h3>{{ __('description') }}</h3>
                <p>{{ $labor->description }}</p>
            </section>
        </div>
    </div>

    <div class="labour-terms" data-labour-terms hidden>
        <h2>{{ __('Terms and Conditions') }}</h2>
        <p>{{ __('By viewing this contact information, you agree to:') }}</p>
        <ul>
            <li>IWork4Sindh is a platform for the people of Sindh. We verify worker data, including CNIC images and photographs, before listing them. However, final verification is the responsibility of the user. Please confirm all details independently before hiring anyone. The Sindh Information Department will not be responsible for any fraud, theft, or misconduct.</li>
            <li>IWork4Sindh is a public service project by the Sindh Information Department. It helps connect skilled workers with the general public across Sindh so essential services can be accessed quickly—often with just one phone call.</li>
            <li>This service is completely free of cost. IWork4Sindh does not charge any fee from either the laborer or the skilled professional.</li>
        </ul>
        <label class="check"><input type="checkbox" data-agree> {{ __('I agree to these terms and conditions') }}</label>
        <div class="form-actions">
            <button type="button" class="btn btn-ghost" data-terms-cancel>{{ __('cancel') }}</button>
            <button type="button" class="btn btn-primary" data-terms-accept disabled>{{ __('Show Contact') }}</button>
        </div>
    </div>
</div>
