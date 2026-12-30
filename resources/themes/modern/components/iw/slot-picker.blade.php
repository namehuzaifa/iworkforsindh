{{--
    Pick a day, pick a time, send. Books a counseling session, or moves a booking to another time.
    days: weekdays of the session, 0 = Sunday; booking: the booking that is moved; submit: text of the button.
--}}
@props(['session', 'days', 'action', 'submit', 'booking' => null, 'dateLabel' => null, 'notesLabel' => null])

@php
    $role = auth('user')->user()?->role;
    $config = [
        'url' => route('counseling.slots'),
        'token' => csrf_token(),
        'session' => $session->id,
        'days' => collect($days)->map(fn ($day) => (int) $day)->unique()->values(),
        'today' => now()->format('Y-m-d'),
        'date' => old('date', $booking?->booking_date->format('Y-m-d')),
        'time' => old('start_time'),
        // booking: any time may be chosen; moving: a time that is taken may not, except the one it has now
        'moving' => (bool) $booking,
        'current' => $booking ? $booking->booking_date->format('Y-m-d').' '.\Carbon\Carbon::parse($booking->start_time)->format('H:i') : null,
        'text' => [
            'none' => __('No available slots for this date.'),
            'allBooked' => __('All other slots are booked for this date.'),
            'error' => __('Error loading slots. Please try again.'),
            'booked' => __('Booked'),
            'current' => __('Current'),
        ],
    ];
@endphp

<div class="slot-picker" id="slotPicker" data-config="{{ json_encode($config) }}">
    @if ($errors->hasAny(['session_id', 'date', 'start_time', 'end_time']))
        <div class="alert-card alert-card--danger mb-4" role="alert"><i class="bi bi-exclamation-circle"></i>
            <span>{{ $errors->first('date') ?: ($errors->first('start_time') ?: ($errors->first('end_time') ?: $errors->first('session_id'))) }}</span>
        </div>
    @endif

    <h3 class="slot-picker__label">{{ $dateLabel ?? __('Select a Date') }}</h3>
    <div class="calendar">
        <div class="calendar__head">
            <button class="btn btn-ghost btn-sm btn-icon" type="button" data-step="-1" aria-label="{{ __('Previous month') }}"><i class="bi bi-chevron-left"></i></button>
            <strong data-month aria-live="polite"></strong>
            <button class="btn btn-ghost btn-sm btn-icon" type="button" data-step="1" aria-label="{{ __('Next month') }}"><i class="bi bi-chevron-right"></i></button>
        </div>
        <div class="calendar__grid calendar__week" aria-hidden="true">
            @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day)<span>{{ __($day) }}</span>@endforeach
        </div>
        <div class="calendar__grid" data-dates></div>
    </div>
    @if ($session->schedules->count())
        <p class="help">{{ __('Available days:') }} {{ $session->schedules->pluck('day_name')->implode(', ') }}</p>
    @endif

    <div aria-live="polite">
        <p class="slot-picker__state" data-loading hidden><span class="spinner"></span>{{ __('Loading slots...') }}</p>
        <p class="slot-picker__state" data-message hidden></p>
    </div>
    <div data-slots hidden>
        <h3 class="slot-picker__label">{{ __('Available Slots') }}</h3>
        <div class="slot-grid" data-slot-grid></div>
    </div>

    <form class="form-stack slot-picker__form" action="{{ $action }}" method="POST" data-form hidden data-busy-submit>
        @csrf
        @if ($booking) @method('PUT') @else <input type="hidden" name="session_id" value="{{ $session->id }}"> @endif
        <input type="hidden" name="date">
        <input type="hidden" name="start_time">
        <input type="hidden" name="end_time">
        <div class="alert-card" aria-live="polite"><i class="bi bi-calendar-check"></i><strong data-chosen></strong></div>
        <x-iw.field name="notes" :label="$notesLabel ?? __('Notes (optional)')">
            <textarea class="textarea @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3" maxlength="500" placeholder="{{ __('Any specific topic you want to discuss...') }}">{{ old('notes', $booking?->notes) }}</textarea>
        </x-iw.field>
        @if (! $role)
            <a class="btn btn-primary btn-block" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i>{{ __('Login to Book') }}</a>
        @elseif ($role === 'candidate')
            <button class="btn btn-primary btn-block" type="submit">{{ $submit }}</button>
        @else
            <button class="btn btn-primary btn-block no_permission" type="button">{{ $submit }}</button>
        @endif
    </form>
</div>

@push('script')
    <script>
        (function() {
            const root = document.getElementById('slotPicker'), config = JSON.parse(root.dataset.config), text = config.text;
            const part = (name) => root.querySelector(`[data-${name}]`);
            const form = part('form'), dates = part('dates');
            const two = (n) => String(n).padStart(2, '0');
            const parse = (date) => { const [y, m, d] = date.split('-').map(Number); return new Date(y, m - 1, d); };
            const clock = (time) => { const [h, m] = time.split(':').map(Number); return `${h % 12 || 12}:${two(m)} ${h < 12 ? 'AM' : 'PM'}`; };
            const today = parse(config.today);
            let chosen = config.date >= config.today ? config.date : null;
            let month = chosen ? parse(chosen) : today, asked = 0;
            month = new Date(month.getFullYear(), month.getMonth(), 1);

            function drawMonth() {
                const y = month.getFullYear(), m = month.getMonth();
                part('month').textContent = month.toLocaleDateString('en', { month: 'long', year: 'numeric' });
                root.querySelector('[data-step="-1"]').disabled = month <= today;
                dates.innerHTML = '<span></span>'.repeat(month.getDay());
                for (let d = 1; d <= new Date(y, m + 1, 0).getDate(); d++) {
                    const date = `${y}-${two(m + 1)}-${two(d)}`, day = new Date(y, m, d), button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = d;
                    button.dataset.date = date;
                    button.disabled = date < config.today || !config.days.includes(day.getDay());
                    button.classList.toggle('is-today', date === config.today);
                    button.setAttribute('aria-label', day.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));
                    button.setAttribute('aria-pressed', String(date === chosen));
                    dates.append(button);
                }
            }

            function show(state, message) {
                part('loading').hidden = state !== 'loading';
                part('slots').hidden = state !== 'slots';
                part('message').hidden = !message;
                part('message').textContent = message || '';
            }

            function choose(slot, date) {
                form.elements.date.value = date;
                form.elements.start_time.value = slot.start_time;
                form.elements.end_time.value = slot.end_time;
                part('chosen').textContent = parse(date).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
                    + ', ' + clock(slot.start_time) + ' - ' + clock(slot.end_time);
                form.hidden = false;
            }

            function drawSlots(slots, date, time) {
                const grid = part('slot-grid');
                let free = 0;
                grid.innerHTML = '';
                slots.forEach((slot) => {
                    const current = config.moving && config.current === `${date} ${slot.start_time}`;
                    const taken = config.moving && slot.is_booked && !current;
                    const label = document.createElement('label'), input = document.createElement('input'), face = document.createElement('span');
                    input.type = 'radio';
                    input.name = 'slot';
                    input.disabled = taken;
                    input.addEventListener('change', () => choose(slot, date));
                    face.textContent = `${clock(slot.start_time)} - ${clock(slot.end_time)}`;
                    if (current || taken) {
                        const note = document.createElement('small');
                        note.textContent = current ? text.current : text.booked;
                        face.append(note);
                    }
                    label.append(input, face);
                    grid.append(label);
                    if (taken) return;
                    free++;
                    if (time === slot.start_time) { input.checked = true; choose(slot, date); }
                });
                show('slots', free ? '' : text.allBooked);
            }

            function load(date, time) {
                const mine = ++asked;
                form.hidden = true;
                show('loading');
                fetch(config.url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.token, 'Accept': 'application/json' },
                    body: JSON.stringify({ session_id: config.session, date: date }),
                }).then((response) => { if (!response.ok) throw new Error(response.status); return response.json(); })
                    .then((data) => {
                        if (mine !== asked) return;
                        data.slots && data.slots.length ? drawSlots(data.slots, date, time) : show('', text.none);
                    })
                    .catch(() => { if (mine === asked) show('', text.error); });
            }

            root.addEventListener('click', (e) => {
                const step = e.target.closest('[data-step]'), day = e.target.closest('[data-date]');
                if (step) { month = new Date(month.getFullYear(), month.getMonth() + Number(step.dataset.step), 1); drawMonth(); }
                if (day) {
                    chosen = day.dataset.date;
                    dates.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === day)));
                    load(chosen);
                }
            });

            drawMonth();
            if (chosen) load(chosen, config.time);
        })();
    </script>
@endpush
