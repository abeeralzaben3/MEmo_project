@php
    $start = $session->scheduled_at->copy()->timezone(\App\Models\Session::DISPLAY_TIMEZONE);
    $childName = $session->child->user->full_name;
    $expired = in_array($session->status, ['confirmed', 'pending']) && $start->isPast();
    $status = $expired ? 'expired' : $session->status;
    $backTab = match ($status) {
        'confirmed' => 'upcoming',
        'pending' => 'requests',
        default => 'history',
    };
    $resultsUrl = route('specialist.dashboard', ['screen'=>'child', 'child'=>$session->child_id, 'tab'=>'results']);
@endphp
<div class="session-summary">
    <a href="{{ route('specialist.dashboard', ['screen'=>'sessions','tab'=>$backTab]) }}" class="sp-back-link">
        @include('specialist.icon', ['icon'=>'back']) Sessions / {{ ucfirst($backTab) }}
    </a>
    <div class="summary-heading">
        <h1>Session with <bdi>{{ $childName }}</bdi></h1>
        <span class="summary-status {{ $status }}">{{ ucfirst($status) }}</span>
    </div>
    <section class="sp-card summary-overview" aria-label="Session details">
        <dl>
            <div><dt>Session date</dt><dd>{{ $start->format('D, j M Y') }}</dd></div>
            <div><dt>Start time · Amman</dt><dd>{{ $start->format('g:i A') }}</dd></div>
            <div><dt>Scheduled duration</dt><dd>{{ $session->duration_minutes }} minutes</dd></div>
        </dl>
        <div class="summary-people">
            @foreach (['Child' => $childName, 'Specialist' => $account->full_name] as $role => $person)
                <div class="summary-person">
                    <span aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($person), 0, 1)) }}</span>
                    <div><small>{{ $role }}</small><strong><bdi>{{ $person }}</bdi></strong></div>
                </div>
            @endforeach
            <a class="sp-button" href="{{ route('specialist.dashboard', ['screen'=>'child','child'=>$session->child_id]) }}">View child profile @include('specialist.icon', ['icon'=>'external'])</a>
        </div>
        @if ($status === 'cancelled' || $expired)
            <div class="summary-notice">
                @include('specialist.icon', ['icon'=>'video'])
                <span>{{ $expired ? 'The scheduled time has passed.' : 'This session was cancelled.' }} The room is closed.</span>
            </div>
        @endif
    </section>
    @if ($roomResults->isNotEmpty())
        <section class="sp-card sp-card-pad">
            <h2>Activity results ({{ $roomResults->count() }})</h2>
            @foreach ($roomResults as $result)
                <div class="sp-list-row">
                    <div><strong>{{ $result->activity?->title ?? $result->planActivity?->external_title ?? 'Activity' }}</strong>
                        <p>{{ str($result->assistance ?? 'Not classified')->headline() }}</p>
                        @if (filled($result->notes))<p>Private observations · {{ $result->notes }}</p>@endif
                    </div>
                    <strong>{{ $result->score }} / {{ $result->max_score }}</strong>
                </div>
            @endforeach
        </section>
    @endif
    @if (filled($session->notes))
        <section class="sp-card sp-card-pad">
            <h2>Private session notes</h2>
            <p class="summary-notes">{{ $session->notes }}</p>
        </section>
    @endif
    @if ($session->status === 'completed')
        <section class="sp-card sp-card-pad">
            <h2>Child Session Feedback</h2>
            @if ($session->rated_at)<p>Submitted {{ $session->rated_at->copy()->timezone(\App\Models\Session::DISPLAY_TIMEZONE)->format('M j, Y · g:i A') }}</p>@endif
            <p>Child rating · {{ $session->child_rating ? $session->child_rating.'/5' : 'Not rated yet' }}</p>
            <h2>Session Evaluation</h2>
            @foreach($practiced as $task)
                <p>{{ $task->activity?->title ?? $task->external_title }} · {{ $task->goal->title }} · {{ $roomResults->contains('plan_activity_id', $task->id) ? 'Recorded' : 'Practiced only' }}</p>
            @endforeach
            <form action="{{ route('specialist.sessions.feedback', $session) }}" method="post">
                @csrf
                <label>Feedback shared with child and family<textarea required name="shared_feedback" maxlength="2000">{{ $session->shared_feedback }}</textarea></label>
                <button class="sp-button">Share evaluation</button>
                @if(session('feedbackSaved'))<p role="status">Evaluation shared.</p>@endif
            </form>
            <p>Recorded activity scores are available in this session and on the child’s Results tab.</p>
            <a class="sp-button" href="{{ $resultsUrl }}">Open Child Results</a>
        </section>
    @endif
</div>
