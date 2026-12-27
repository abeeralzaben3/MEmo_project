<section class="sp-card sp-card-pad" id="request-session">
    <h2>Request a Session for {{ $selected->user->full_name }}</h2>
    @if ($linkedSpecialists->isEmpty())
        <p class="family-card-empty">A specialist must be linked to this child before you can book a session.</p>
        <a class="sp-button" href="{{ $directoryUrl }}">Browse Specialists</a>
    @else
        <form method="post" action="{{ route('family.sessions.store') }}">
            @csrf
            <input type="hidden" name="child_id" value="{{ $selected->id }}">
            <label>Specialist<select name="specialist_id" required>
                <option value="">Choose a linked specialist</option>
                @foreach ($linkedSpecialists as $link)
                    <option value="{{ $link->specialist_id }}" @selected((int) old('specialist_id') === $link->specialist_id)>{{ $link->specialist->user->full_name }}</option>
                @endforeach
            </select></label>
            <label>Available date · Amman time<select data-booking-day required disabled></select></label>
            <label>Available time<select name="scheduled_at" required disabled></select></label>
            <p role="status" data-booking-status></p>
            @error('scheduled_at')<p role="alert">{{ $message }}</p>@enderror
            @error('specialist_id')<p role="alert">{{ $message }}</p>@enderror
            <p class="sp-muted">Sessions are {{ \App\Models\Session::BOOKING_DURATION }} minutes. Your specialist confirms the proposed time.</p>
            <button class="sp-button sp-primary" type="submit" disabled>Send Session Request</button>
        </form>
        <script>
            (() => {
                const form = document.querySelector('#request-session form');
                const specialist = form.elements.specialist_id;
                const day = form.querySelector('[data-booking-day]');
                const time = form.elements.scheduled_at;
                const slots = {{ Illuminate\Support\Js::from($bookingSlots) }};
                const options = () => Object.entries(slots[specialist.value] || {});
                function times() {
                    time.replaceChildren(new Option('Choose a time', ''));
                    for (const [value, slot] of options()) {
                        if (slot.day === day.value) time.add(new Option(slot.label, value));
                    }
                    time.disabled = !day.value;
                    form.querySelector('button').disabled = !time.value;
                }
                function dates() {
                    const days = [...new Set(options().map(([, slot]) => slot.day))];
                    day.replaceChildren(new Option('Choose a date', ''), ...days.map(d => new Option(d,d)));
                    day.disabled = !days.length;
                    form.querySelector('[data-booking-status]').textContent = specialist.value && !days.length
                        ? 'No available appointments in the next 28 days.' : '';
                    times();
                }
                specialist.onchange = dates;
                day.onchange = times;
                time.onchange = () => form.querySelector('button').disabled = !time.value;
                dates();
            })();
        </script>
    @endif
</section>
