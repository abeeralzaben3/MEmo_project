@php($sessionsUrl = route('specialist.dashboard', ['screen' => 'sessions']))
<div class="sp-page-heading">
    <div><h1>Sessions</h1><p>Manage bookings and video calls · Amman time</p></div>
    <div class="sp-actions">
        <button class="sp-button" data-open-dialog="weekly-hours">Availability</button>
        <button class="sp-button sp-primary" data-open-dialog="sp-start-session">@include('specialist.icon', ['icon' => 'video']) Start Session</button>
    </div>
</div>
@include('specialist.start-session')
<dialog class="sp-dialog" id="weekly-hours" aria-labelledby="hours-title" @if ($errors->hours->any() || session('hoursSaved')) data-open-on-load @endif>
    <div class="sp-section-heading">
        <h2 id="hours-title">Weekly availability · Date selection</h2>
        <button class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon', ['icon'=>'close'])</button>
    </div>
    <p>Amman time · Publish a date and time window in 30-minute slots. Only future slots appear to families. Existing weekly windows still repeat.</p>
    @if ($errors->hours->any())<p role="alert">{{ $errors->hours->first() }}</p>@endif
    @if (session('hoursSaved'))<p role="status">Availability updated.</p>@endif
    <form method="post" action="{{ route('specialist.sessions.availability') }}">
        @csrf
        <label>Date<input type="date" name="date" required
            min="{{ now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString() }}"
            value="{{ old('date', now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString()) }}"></label>
        <div class="sp-actions">
            <label>From<input type="time" name="start" required value="{{ old('start', '09:00') }}"></label>
            <label>To<input type="time" name="end" required value="{{ old('end', '12:00') }}"></label>
            <button class="sp-button sp-primary">+ Add hours</button>
        </div>
    </form>
    @forelse ($hours as $window)
        <form class="sp-list-row" method="post" action="{{ route('specialist.sessions.availability') }}">
            @csrf
            <strong>{{ $window->available_date ?: ucfirst($window->day_of_week).' (weekly)' }} · {{ substr($window->start_time,0,5) }} – {{ substr($window->end_time,0,5) }}</strong>
            <button class="sp-button sp-danger" name="remove" value="{{ $window->id }}">Remove</button>
        </form>
    @empty
        <p>No hours published yet.</p>
    @endforelse
</dialog>
@if (!$hours->count())<p class="sp-empty">Set your availability so families can request appointments.</p>@endif
@if (session('bookingStatus'))<p role="status">{{ session('bookingStatus') }}</p>@endif
@if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section class="session-directory sp-card" aria-label="Sessions">
    <nav aria-label="Session status">
        @foreach ($counts as $key => $total)
            <a href="{{ request()->fullUrlWithQuery(['tab'=>$key,'page'=>1]) }}" @if ($tab === $key) aria-current="page" @endif>{{ ucfirst($key) }} <span>{{ $total }}</span></a>
        @endforeach
    </nav>
    <form class="session-filter" action="{{ $sessionsUrl }}" method="get">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="search" name="q" aria-label="Child name" placeholder="Search by child name…" value="{{ request('q') }}" maxlength="100">
        <input type="date" name="date" aria-label="Session date" value="{{ request('date') }}">
        <button class="sp-button sp-primary">Apply</button>
        <a class="sp-button" href="{{ $sessionsUrl }}?tab={{ $tab }}">Reset</a>
    </form>
    <div class="session-table">
        <table>
            <thead><tr><th>Child</th><th>Date</th><th>Time</th><th>Duration</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($items as $meeting)
                    @php($localTime = $meeting->scheduled_at->copy()->timezone(\App\Models\Session::DISPLAY_TIMEZONE))
                    <tr>
                        <td><strong>{{ $meeting->child->user->full_name }}</strong></td>
                        <td>{{ $localTime->format('j M Y') }}</td><td>{{ $localTime->format('g:i A') }}</td>
                        <td>{{ $meeting->duration_minutes }} min</td>
                        <td><span class="session-state {{ $tab }}">{{ $tab === 'history' && in_array($meeting->status,['pending','confirmed']) ? 'Expired' : ucfirst($meeting->status) }}</span></td>
                        <td>
                            @if ($tab === 'requests')
                                <form class="sp-actions" method="post" action="{{ route('specialist.sessions.booking-review', $meeting->id) }}">
                                    @csrf
                                    <button class="sp-button sp-primary" name="decision" value="confirm">Accept</button>
                                    <button class="sp-button sp-danger" name="decision" value="decline">Decline</button>
                                </form>
                            @elseif ($tab === 'upcoming')
                                <small>Opens 5 min before</small>
                            @else
                                <a class="sp-button" href="{{ route('specialist.dashboard', ['screen'=>'room','session'=>$meeting->id]) }}">{{ $tab === 'live' ? 'Open Session' : 'View Session' }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="sp-empty">No sessions in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('specialist.pagination')
</section>
