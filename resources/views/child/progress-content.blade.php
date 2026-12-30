@php
    $context = $familyMode && $child ? ['child' => $child->id] : [];
    $weekLabel = $week->first()->format('M j').' – '.$week->last()->format('M j');
    $maxCompleted = max(1, $days->max('completed'));
@endphp
<div class="progress-summary">
    <section class="memo-glass-card progress-card progress-blue" aria-labelledby="overall-progress">
        <svg class="progress-ring" viewBox="0 0 104 104" aria-hidden="true">
            <defs><linearGradient id="progress-gradient" x1="0" x2="1" y1="1" y2="0" gradientUnits="objectBoundingBox"><stop stop-color="#d24dff"/><stop offset="1" stop-color="#6b20e8"/></linearGradient></defs>
            <circle class="progress-track" cx="52" cy="52" r="43" pathLength="100"/>
            @if ($percentage)
                <circle class="progress-value" cx="52" cy="52" r="43" pathLength="100" stroke-dasharray="{{ $percentage }} 100" transform="rotate(-90 52 52)"/>
            @endif
        </svg>
        <div><strong class="progress-number">{{ $percentage === null ? '—' : $percentage.'%' }}</strong>
            <h2 id="overall-progress">Overall Progress</h2><p>{{ $completed }} of {{ $total }} completed</p>
        </div>
    </section>
    <section class="memo-glass-card progress-card progress-peach">
        <span class="progress-trophy" aria-hidden="true">🏆</span>
        <div><strong class="progress-number">{{ $days->sum('completed') }}</strong>
            <h2>Tasks done</h2><p>{{ $weekLabel }}</p></div>
    </section>
    <section class="memo-glass-card progress-card progress-mint">
        <img src="{{ asset('images/child-fluent/medal.png') }}" alt="" width="92" height="92">
        <div><strong class="progress-number">{{ $achievementCount }}</strong><h2>Achievements</h2><p>All time</p></div>
    </section>
    <button type="button" class="memo-glass-card progress-card progress-visit" aria-haspopup="dialog" aria-controls="session-evaluations" data-evaluation-open>
        <img src="{{ asset('images/child-fluent/video.png') }}" alt="" width="56" height="56">
        <span><strong class="evaluation-label">Session Evaluation</strong>
            <span class="evaluation-date">{{ $date->format('M j') }} · {{ $sessions->count() }} {{ str('session')->plural($sessions->count()) }}</span>
        </span>
    </button>
</div>

<div class="progress-main-grid">
    <section class="memo-glass-card progress-card progress-lavender progress-activities" aria-labelledby="activity-progress">
        <h2 id="activity-progress"><img src="{{ asset('images/child-fluent/book.png') }}" alt="">Activity Progress</h2>
        <div class="progress-calendar" data-progress-navigation>
            <div class="progress-calendar-heading">
                <h3>Learning Calendar</h3>
                <div>
                    <a class="memo-child-action" href="{{ route('child.progress', $context + ['date' => $date->subMonthNoOverflow()->toDateString()]) }}" aria-label="Previous month">‹</a>
                    <strong>{{ $date->format('F Y') }}</strong>
                    <a class="memo-child-action" href="{{ route('child.progress', $context + ['date' => $date->addMonthNoOverflow()->toDateString()]) }}" aria-label="Next month">›</a>
                    <a class="memo-child-action" href="{{ route('child.progress', $context + ['date' => $today->toDateString()]) }}">Today</a>
                </div>
            </div>
            @include('child.week-calendar', ['calendarRoute' => 'child.progress', 'calendarLabel' => 'Learning calendar', 'filters' => $context, 'calendarEvents' => $days])
            <ul class="progress-legend" aria-label="Calendar key">
                <li><i class="progress-dot progress-dot-scheduled"></i> Assigned</li>
                <li><i class="progress-dot progress-dot-completed"></i> Completed</li>
                <li><i class="progress-dot progress-dot-sessions"></i> Sessions</li>
                <li><i class="progress-dot progress-dot-results"></i> Results available</li>
            </ul>
        </div>
        <h3 class="progress-date">{{ $date->format('l, M j') }}</h3>
        @forelse ($assignments as $task)
            @php
                $card = \App\Support\LearningCard::fromTask($task);
                $result = $results->get($task['id']);
                $accuracy = $result && $result->max_score > 0 ? round($result->score * 100 / $result->max_score) : null;
                $completedTask = $task['status'] === 'completed';
            @endphp
            <details class="progress-row">
                <summary>
                    <img src="{{ asset(\App\Support\LearningCard::iconPath($card['icon'])) }}" alt="">
                    <span><strong>{{ $card['title'] }}</strong><small>{{ $task['activity']['domain'] ?? $card['type'] }}</small></span>
                    @if ($accuracy !== null)
                        <meter class="progress-task-meter" min="0" max="100" value="{{ $accuracy }}" aria-label="Recorded score percentage"></meter>
                    @endif
                    <span class="progress-task-state @if ($completedTask) progress-task-done @endif">{{ $completedTask ? 'Done' : ($task['status'] === 'in_progress' ? 'In progress' : 'Not started') }}</span>
                    @if ($accuracy !== null)<span class="progress-score">{{ $accuracy }}%</span>@endif
                </summary>
                <div class="progress-row-body">
                    @if ($card['goal'])<p><strong>Learning goal</strong> {{ $card['goal'] }}</p>@endif
                    @if ($result)
                        <p>Completed {{ $result->completed_at->copy()->timezone(\App\Models\Session::DISPLAY_TIMEZONE)->format('M j, g:i A') }}</p>
                        @if($result->assistance)<p>{{ str($result->assistance)->headline() }}</p>@endif
                        @if($result->session_id && $sessions->contains('id', $result->session_id))
                            <a href="#evaluation-{{ $result->session_id }}">View session</a>
                        @endif
                        <dl class="progress-metrics">
                            @if ($accuracy !== null)<div><dt>Score</dt><dd>{{ $result->score }} / {{ $result->max_score }}</dd></div>@endif
                            @if ($result->attempts !== null)<div><dt>Attempts</dt><dd>{{ $result->attempts }}</dd></div>@endif
                            @if ($result->duration_seconds !== null)<div><dt>Activity time</dt><dd>{{ intdiv($result->duration_seconds, 60) }}m {{ $result->duration_seconds % 60 }}s</dd></div>@endif
                        </dl>
                    @else
                        <p>{{ $task['external_activity'] && $task['status'] !== 'assigned' ? 'Awaiting evaluation. No score recorded for this date.' : 'No score recorded for this date.' }}</p>
                    @endif
                </div>
            </details>
        @empty
            <p class="progress-empty">No activities scheduled or completed on this date.</p>
        @endforelse
    </section>

    <div class="progress-side">
        <section class="memo-glass-card progress-card progress-lavender" aria-labelledby="weekly-activity">
            <h2 id="weekly-activity"><img src="{{ asset('images/child-fluent/clipboard.png') }}" alt="">Weekly Activity</h2>
            <p>Activities completed each day</p>
            <ul class="progress-chart">
                @foreach ($week as $day)
                    @php
                        $count = $days->get($day->toDateString())['completed'];
                    @endphp
                    <li aria-label="{{ $day->format('l') }}: {{ $count }} completed">
                        <div class="progress-bar-slot"><div class="progress-chart-bar" style="--bar-height:{{ $count / $maxCompleted * 100 }}%"><strong>{{ $count }}</strong></div></div>
                        <span>{{ $day->format('D') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
<dialog class="evaluation-popup" id="session-evaluations" aria-labelledby="session-evaluation">
            <form method="dialog"><button aria-label="Close" type="submit">×</button></form>
            <h2 id="session-evaluation"><img src="{{ asset('images/child-fluent/video.png') }}" alt="">Video Session Evaluation</h2>
            <p>{{ $date->format('l, F j, Y') }}</p>
            @forelse ($sessions as $item)
                <details class="progress-row progress-session" id="evaluation-{{ $item->id }}" @if(request()->integer('session') === $item->id) open data-selected-session @endif>
                    <summary>
                        <span><strong>Session with {{ $item->specialist?->user?->full_name ?? 'your specialist' }}</strong><small>{{ $item->scheduled_at->copy()->setTimezone(\App\Models\Session::DISPLAY_TIMEZONE)->format('g:i A') }} · {{ ucfirst($item->status) }}</small></span>
                        <span class="progress-task-state">{{ $item->status === 'completed' ? ($item->shared_feedback ? 'Reviewed' : 'Awaiting evaluation') : 'Scheduled' }}</span>
                    </summary>
                    <div class="progress-row-body">
                        <p><strong>Scheduled duration</strong> {{ $item->duration_minutes }} minutes</p>
                        @if ($item->status === 'completed')
                            <p>{{ $item->shared_feedback ?: 'No evaluation has been shared.' }}</p>
                            @if ($item->attended_at && $item->attendanceStar)<p>★ Session star earned</p>@endif
                            @include('child.session-rating')
                            @php
                                $practiced = $sessionResults->get($item->id, collect());
                            @endphp
                            @if ($practiced->isNotEmpty())
                                <p><strong>Recorded activities</strong></p>
                                <ul>@foreach ($practiced as $record)<li>{{ $record->activity?->title ?? $record->planActivity?->external_title }}@if ($record->planActivity?->goal) · {{ $record->planActivity->goal->title }}@endif · {{ $record->score }}/{{ $record->max_score }} · {{ str($record->assistance ?? "Not classified")->headline() }}</li>@endforeach</ul>
                            @endif
                        @endif
                    </div>
                </details>
            @empty
                <p class="progress-empty">No video sessions on this date.</p>
            @endforelse
</dialog>
