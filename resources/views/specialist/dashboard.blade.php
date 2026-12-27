@php
    $nextToday = $todaySessions->first(fn ($item) => $item->scheduled_at->gt($now));
    $nextSession = $liveSession ?? $nextToday ?? $scope->sessions()->where('status', 'confirmed')
        ->where('scheduled_at', '>', $now)->with('child.user:id,full_name')->orderBy('scheduled_at')->first();
    $roomUrl = $nextSession ? route('specialist.dashboard', ['screen' => 'room', 'session' => $nextSession->id]) : null;
    $sessionActivity = null;
    if ($nextSession && \Illuminate\Support\Facades\Schema::hasTable('session_room_states')) {
        $selectedActivity = \App\Models\SessionRoomState::find($nextSession->id)?->plan_activity_id;
        if ($selectedActivity) {
            $sessionActivity = \App\Http\Controllers\Specialist\WorkspaceController::roomActivities($scope, $nextSession->child_id)
                ->find($selectedActivity)?->activity?->title;
        }
    }
    $start = $now->copy()->startOfWeek()->subWeeks(5);
    $pendingByWeek = $scope->assignments()->where('status', 'pending_review')->where('created_at', '>=', $start)
        ->pluck('created_at')->countBy(fn ($date) => \Illuminate\Support\Carbon::parse($date)->format('o-W'));
    $scale = max(4, max(array_column($chart, 'published')), max(array_column($chart, 'completed')), $pendingByWeek->max() ?? 0);
    $previousCompleted = $chart[3]['completed'];
    $trend = $previousCompleted ? round(100 * ($chart[4]['completed'] - $previousCompleted) / $previousCompleted) : null;
    $reportsUrl = route('specialist.dashboard', ['screen' => 'reports']);
    $sessionsUrl = route('specialist.dashboard', ['screen' => 'sessions']);
    $nameParts = str($account->full_name)->trim()->explode(' ')->filter()->values();
    $greetingName = $nameParts->first() === 'Dr.' ? $nameParts->take(2)->implode(' ') : $nameParts->first();
@endphp

<div class="sp-page-heading sp-dashboard-heading">
    <div><h1>Welcome, {{ $greetingName }}!</h1></div>
    <div class="memo-actions">
        <a class="sp-button sp-primary" href="{{ route('specialist.dashboard', ['screen' => 'library']) }}">@include('specialist.icon', ['icon' => 'plus']) Assign Activity</a>
        <button type="button" class="sp-button sp-secondary" data-open-dialog="sp-start-session">@include('specialist.icon', ['icon' => 'video']) Start Session</button>
    </div>
</div>
@include('specialist.start-session')

<div class="sp-dashboard-stack">
    <div class="sp-kpi-grid" aria-label="Workspace summary">
        @foreach ([
            ['Today’s sessions', $todaySessions->count(), $sessionsUrl],
            ['Awaiting approval', $pendingCount, route('specialist.dashboard', ['screen' => 'library'])],
            ['Completed activities', $completedCount, route('specialist.dashboard', ['screen' => 'library'])],
            ['My children', $linkedCount, route('specialist.dashboard', ['screen' => 'children'])],
        ] as [$label, $count, $url])
            <a class="sp-card sp-kpi" href="{{ $url }}"><h2>{{ $label }}</h2><strong>{{ $count }}</strong></a>
        @endforeach
    </div>

    <div class="sp-dashboard-panels">
    <section class="sp-card sp-card-pad sp-progress-card">
            <div class="sp-section-heading">
                <div><h2>Activity progress</h2><p class="sp-muted">Last six weeks</p></div>
                <div class="sp-progress-key" aria-label="Chart legend">
                    <span class="sp-series-assigned">Assigned</span>
                    <span class="sp-series-pending">Pending Review</span>
                    <span class="sp-series-completed">Completed</span>
                </div>
            </div>
            @if (array_sum(array_column($chart, 'published')) || array_sum(array_column($chart, 'completed')) || $pendingByWeek->sum())
            <div class="sp-chart">
                @foreach ($chart as $index => ['label' => $label, 'published' => $published, 'completed' => $completed])
                    @php($pending = $pendingByWeek->get($start->copy()->addWeeks($index)->format('o-W'), 0))
                    <div class="sp-chart-group" tabindex="0" aria-label="{{ $label }}: {{ $published }} assigned, {{ $pending }} still pending, {{ $completed }} completed">
                        <div aria-hidden="true">
                            <span class="sp-series-assigned" style="--value: {{ 100 * $published / $scale }}%" title="{{ $published }} assigned"></span>
                            <span class="sp-series-pending" style="--value: {{ 100 * $pending / $scale }}%" title="{{ $pending }} still pending"></span>
                            <span class="sp-series-completed" style="--value: {{ 100 * $completed / $scale }}%" title="{{ $completed }} completed"></span>
                        </div>
                        <small>{{ $label }}</small>
                    </div>
                @endforeach
            </div>
            @else
                <p class="sp-empty">No activity in the last six weeks.</p>
            @endif
            @if ($trend !== null)
                <p class="sp-muted sp-chart-note">Completed last week · {{ $trend > 0 ? '+' : '' }}{{ $trend }}% vs. the week before</p>
            @endif
        </section>

        <section class="sp-card sp-card-pad sp-session-feature">
            <div class="sp-section-heading"><h2>@include('specialist.icon', ['icon' => 'video']) Next session</h2></div>
            @if ($nextSession)
                <div class="sp-session-learner">
                    <span class="sp-avatar" aria-hidden="true">{{ mb_substr($nextSession->child->user->full_name, 0, 1) }}</span>
                    <div>
                        <strong>{{ $nextSession->child->user->full_name }}</strong>
                        <p>{{ $sessionActivity ?? 'No activity selected yet' }}</p>
                    </div>
                </div>
                @php($minutesUntil = (int) ceil($now->diffInMinutes($nextSession->scheduled_at)))
                @if ($liveSession)
                    <span class="sp-badge sp-live-badge">Scheduled now</span>
                @elseif ($minutesUntil <= 60)
                    <span class="sp-badge sp-wait">Starting in {{ $minutesUntil }}m</span>
                @else
                    <span class="sp-badge">{{ $nextSession->scheduled_at->format('M j, g:i A') }}</span>
                @endif
                <a class="sp-button sp-primary" href="{{ $roomUrl }}">@include('specialist.icon', ['icon' => 'video']) Open Session</a>
            @else
                <p class="sp-empty">No confirmed sessions are coming up.</p>
                <a class="sp-button sp-secondary" href="{{ $sessionsUrl }}">View Sessions</a>
            @endif
        </section>
    </div>

    <section class="sp-card sp-card-pad sp-report-strip">
        <div>
            <h2>@include('specialist.icon', ['icon' => 'sparkles']) Progress reports</h2>
            @if ($aiDraftCounts === null)
                <p class="sp-muted">Progress report storage is unavailable.</p>
            @elseif ($aiDraftCounts->get('draft', 0))
                <p class="sp-muted">{{ $aiDraftCounts->get('draft') }} ready for you to review and choose a parent</p>
            @elseif ($aiDraftCounts->get('pending_review', 0))
                <p class="sp-muted">{{ $aiDraftCounts->get('pending_review') }} ready for you to review and send</p>
            @else
                <p class="sp-muted">Choose a learner to draft a report from their activity results.</p>
            @endif
        </div>
        <a class="sp-button sp-secondary" href="{{ $reportsUrl }}">{{ $aiDraftCounts === null || $aiDraftCounts->get('draft') || $aiDraftCounts->get('pending_review') ? 'View Reports' : 'Request AI Draft' }}</a>
    </section>
</div>
