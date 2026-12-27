@if (!$session->parentCanJoin())
    @include('specialist.session-summary')
@else
<a href="{{ route('specialist.dashboard', ['screen' => 'sessions', 'tab' => 'live']) }}" class="sp-back-link">@include('specialist.icon', ['icon' => 'back']) Sessions</a>
<div class="sp-page-heading">
    <div><h1>Session with {{ $session->child->user->full_name }}</h1><p>{{ $session->scheduled_at->copy()->timezone(\App\Models\Session::DISPLAY_TIMEZONE)->format('M j, Y · g:i A') }} · {{ str($session->status)->headline() }}</p></div>
    <button type="button" class="sp-button sp-danger" data-open-dialog="sp-end-dialog">End Session</button>
</div>
    @if (session('sessionInviteSent'))
        <p class="sp-empty" role="status">An incoming call is available in the child’s My Tasks for two minutes. Choose how to join below to connect.</p>
    @endif
    @include('specialist.shared-room', ['canControlRoom' => true])

<div class="sp-room">
    <section class="sp-card sp-card-pad">
        <h2>Activity Results</h2>
        @if ($roomActivities->isNotEmpty())
            <form method="post" data-room-result action="{{ route('api.specialist.sessions.results', $session->id) }}">
                <label>Published activity<select name="assignment_id" required>@foreach ($roomActivities as $item)<option value="{{ $item->id }}">{{ $item->activity?->title ?? $item->external_title }}</option>@endforeach</select></label>
                <label>Support<select name="assistance" required><option value="direct_support">Direct support</option><option value="verbal_support">Verbal support</option><option value="independent">Independent</option></select></label>
                <label>Private observations and difficulties<textarea name="observations" maxlength="1500"></textarea></label>
                <label>Recommended practice<select name="practice"><option value="none">No recommendation</option><option value="guided">Guided practice</option><option value="independent">Independent practice</option></select></label>
                <label>Score<input type="number" name="score" min="0" max="999999.99" step=".01" required></label>
                <label>Maximum score<input type="number" name="max_score" min=".01" max="999999.99" step=".01" required></label>
                <label>Duration (seconds)<input type="number" name="duration_seconds" min="0" max="86400" required></label>
                <label>Attempts<input type="number" name="attempts" min="1" max="1000" value="1" required></label>
                <p role="alert" data-form-status hidden></p>
                <label><input type="checkbox" name="observed" value="1" required> I verified the child completed this activity.</label>
                <button type="submit" class="sp-button sp-primary">Record Result</button>
            </form>
        @else
            <p class="sp-empty">The child has no eligible published activities for this session.</p>
        @endif
        @if ($roomActivities->isNotEmpty())<h2>Recorded Results</h2>@endif
        <div data-new-results></div>
        @forelse ($roomResults as $result)
            <div class="sp-list-row"><div><strong>{{ $result->activity?->title ?? $result->planActivity?->external_title }}</strong><p>{{ $result->score }} / {{ $result->max_score }} · {{ str($result->assistance ?? "Not classified")->headline() }}</p>@if ($result->notes)<p>Private observations · {{ $result->notes }}</p>@endif</div>
                    <form method="post" data-api-form data-stay action="{{ route('api.specialist.sessions.star', ['session' => $session->id, 'result' => $result->id]) }}" data-success-message="Star awarded for this result.">
                        <button type="submit" class="sp-button">@include('specialist.icon', ['icon' => 'star', 'iconClass' => 'sp-icon-star']) Award Star</button><p role="status" data-form-status hidden></p>
                    </form>
            </div>
        @empty <p class="sp-empty" data-no-results>No results have been recorded for this session.</p>@endforelse
    </section>
    <aside class="sp-room-tools">
        <section class="sp-card sp-card-pad">
            <h2>Participants</h2>
            <div class="sp-video"><strong>{{ $account->full_name }}</strong><small>Specialist</small></div>
            <div class="sp-video"><strong>{{ $session->child->user->full_name }}</strong><small>Child</small></div>
        </section>
        <section class="sp-card sp-card-pad">
            <h2>Private Session Notes</h2>
                <form method="post" data-api-form data-stay action="{{ route('api.specialist.sessions.notes', $session->id) }}" data-method="PATCH" data-success-message="Notes saved.">
                    <label>Notes<textarea name="notes" rows="4" maxlength="4000">{{ $session->notes }}</textarea></label>
                    <button type="submit" class="sp-button">Save Notes</button><p role="status" data-form-status hidden></p>
                </form>
        </section>
    </aside>
</div>
    <dialog class="sp-dialog" id="sp-end-dialog" aria-labelledby="sp-end-title">
        <form method="post" data-api-form action="{{ route('api.specialist.sessions.end', $session->id) }}" data-success-url="{{ route('specialist.dashboard', ['screen' => 'room', 'session' => $session->id]) }}">
            <div class="sp-section-heading"><h2 id="sp-end-title">End this session?</h2><button type="button" class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon', ['icon' => 'close'])</button></div>
            <p>Save any notes before ending. This closes the room for everyone. Sessions without verified attendance are cancelled.</p>
            <p role="alert" data-form-status hidden></p>
            <button class="sp-button sp-danger" type="submit">End Session</button>
        </form>
    </dialog>

@endif
