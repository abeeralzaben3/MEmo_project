@php
    $scheduledNow = $session->status === 'confirmed' && $session->scheduled_at->lte(now())
        && $session->scheduled_at->copy()->addMinutes($session->duration_minutes)->gt(now());
    $upcomingConfirmed = $session->status === 'confirmed'
        && $session->scheduled_at->copy()->addMinutes($session->duration_minutes)->gt(now()) && $heading !== 'Session History';
    $meetingLink = filter_var($session->meeting_url, FILTER_VALIDATE_URL)
        && strtolower(parse_url($session->meeting_url, PHP_URL_SCHEME) ?? '') === 'https'
        && $session->status === 'confirmed' && $session->scheduled_at->copy()->addMinutes($session->duration_minutes)->gt(now())
        ? $session->meeting_url : null;
@endphp
<div class="sp-list-row family-session-row">
    <div>
        <strong>{{ $session->specialist->user->full_name }}</strong>
        <p class="sp-muted">{{ $selected->user->full_name }} · <time datetime="{{ $session->scheduled_at->toIso8601String() }}">{{ $session->scheduled_at->copy()->setTimezone(\App\Models\Session::DISPLAY_TIMEZONE)->format('M j, Y · g:i A') }}</time> · Amman · {{ $session->duration_minutes }} min</p>
        @if ($session->status === 'completed')
            @if ($session->shared_feedback)<p>Specialist feedback · {{ $session->shared_feedback }}</p>@endif
            @foreach ($session->results->where('child_id', $session->child_id) as $attempt)
                <p>{{ $attempt->activity?->title ?? $attempt->planActivity?->external_title }} · {{ $attempt->score }}/{{ $attempt->max_score }} · {{ str($attempt->assistance ?? 'Not classified')->headline() }}</p>
            @endforeach
        @endif
    </div>
    <div class="memo-actions">
        <span @class(['sp-badge', 'sp-good' => $session->status === 'confirmed', 'sp-wait' => $session->status === 'pending'])>{{ $scheduledNow ? 'Scheduled now' : str($session->status)->headline() }}</span>
        @if ($meetingLink)
            <a class="sp-button sp-primary" href="{{ $meetingLink }}" target="_blank" rel="noopener noreferrer">@include('specialist.icon', ['icon' => 'video']) {{ $scheduledNow ? 'Observe Session' : 'Preview Session Room' }}</a>
        @elseif ($upcomingConfirmed)
            <a class="sp-button sp-primary" href="{{ route('family.sessions.room', $session->id) }}">@include('specialist.icon', ['icon' => 'video']) {{ $session->parentCanJoin() ? 'Join Session' : 'Prepare Session Room' }}</a>
        @endif
    </div>
</div>
