<a href="{{ route('specialist.dashboard', ['screen' => 'children']) }}" class="sp-back-link">@include('specialist.icon', ['icon' => 'back']) My Children</a>
<div class="sp-page-heading">
    <div><h1><bdi>{{ $child->user->full_name }}</bdi></h1><p>Age {{ $child->date_of_birth->age }}</p></div>
    @if ($child->parents()->where('role', 'parent')->where('status', 'active')->exists())
        <a class="sp-button sp-primary" href="{{ route('specialist.dashboard', ['screen' => 'messages', 'child' => $child->id]) }}">@include('specialist.icon', ['icon' => 'message']) Message Parent</a>
    @endif
</div>
@php
    $scores = $results->groupBy('plan_activity_id');
    $unscored = $assignments->filter(fn ($task) => in_array($task->status, ['in_progress','completed']) && !$scores->has($task->id));
    $tz = \App\Models\Session::DISPLAY_TIMEZONE;
@endphp
<section class="sp-card child-record" data-child-profile>
    <div class="sp-tabs" role="tablist" aria-label="Child profile">
        @foreach (['Goals'=>$goals->count(), 'Assigned Activities'=>$assignments->count(), 'Results'=>$results->count()+$unscored->count(), 'Progress'=>null] as $label=>$count)
            <button type="button" role="tab" id="sp-tab-{{ $loop->index }}" aria-controls="sp-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">{{ $label }} @if (!is_null($count))<span>{{ $count }}</span>@endif</button>
        @endforeach
    </div>
    <div role="tabpanel" id="sp-panel-0" aria-labelledby="sp-tab-0">
        <div class="sp-section-heading">
            <h2>Learning goals</h2>
            <button class="sp-button sp-primary" data-open-dialog="goal-new">+ Add Goal</button>
        </div>
        @if (session('goal_saved'))<p role="status">Goal saved.</p>@endif
        @foreach ($goals as $goal)
            <div class="record-line">
                <div><strong>{{ $goal->title }}</strong><p>{{ $goal->description }}</p><small>Target score · {{ (float)$goal->target_score }}</small></div>
                <span class="record-tag">{{ str($goal->status)->headline() }}</span>
                @if ($goal->learningPlan->status === 'active' && in_array($goal->status, ['pending','in_progress']))
                    <button class="sp-button" data-open-dialog="goal-{{ $goal->id }}">Edit goal</button>
                @endif
            </div>
        @endforeach
        @if ($goals->isEmpty())<p class="sp-empty">Add a goal for this child, then choose an activity to practice it.</p>@endif
        @foreach (collect([null])->concat($goals->filter(fn ($item) => $item->learningPlan->status === 'active' && in_array($item->status,['pending','in_progress']))) as $goal)
            <dialog class="sp-dialog" id="goal-{{ $goal?->id ?? 'new' }}" @if ($errors->any() && old('editing') == ($goal?->id ?? 'new')) data-open-on-load @endif>
                <form class="sp-form" method="post" action="{{ route('specialist.goals.save', ['child'=>$child->id,'goal'=>$goal?->id]) }}">
                    @csrf
                    <input type="hidden" name="editing" value="{{ $goal?->id ?? 'new' }}">
                    <div class="sp-section-heading"><h2>{{ $goal ? 'Edit goal' : 'Add goal' }}</h2><button type="button" class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon',['icon'=>'close'])</button></div>
                    @if ($errors->any() && old('editing') == ($goal?->id ?? 'new'))<p role="alert">{{ $errors->first() }}</p>@endif
                    @if (!$goal && $goalPlans->count() > 1)
                        <label>Learning plan<select name="learning_plan_id" required>@foreach ($goalPlans as $plan)<option value="{{ $plan->id }}">{{ $plan->title }}</option>@endforeach</select></label>
                    @endif
                    @include('specialist.goal-fields')
                </form>
            </dialog>
        @endforeach
    </div>
    <div role="tabpanel" id="sp-panel-1" aria-labelledby="sp-tab-1" hidden>
        <div class="sp-section-heading"><h2>Assigned activities</h2><small>Published to this child · Amman time</small></div>
        @if ($assignments->isEmpty())
            <p class="sp-empty">Activities appear here after admin approval.</p>
        @else
            <div class="record-scroll"><table>
                <thead><tr><th>Activity / Goal</th><th>Due date</th><th>Opened</th><th>Completion</th><th>Result</th></tr></thead>
                <tbody>
                @foreach ($assignments as $assignment)
                    @php
                        $title = $assignment->external_title ?? $assignment->activity?->title ?? 'Activity';
                        $result = $scores->get($assignment->id)?->first();
                        $done = $assignment->status === 'completed' || $result;
                        $opened = $assignment->first_opened_at || $assignment->status === 'in_progress';
                    @endphp
                    <tr>
                        <td><strong>{{ $title }}</strong><small>{{ $assignment->goal->title }}</small></td>
                        <td>{{ $assignment->due_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $assignment->open_count ? $assignment->open_count.' ×' : ($opened ? 'Opened' : ($done ? 'No launch logged' : 'Not opened')) }}
                            @if ($assignment->last_opened_at)<small>Last · {{ $assignment->last_opened_at->timezone($tz)->format('d M, g:i A') }}</small>@endif
                        </td>
                        <td><span class="record-tag {{ $done ? 'done' : ($opened ? 'started' : '') }}">{{ $done ? 'Completed' : ($assignment->child_finished_at ? 'Child marked done' : str($assignment->status)->headline()) }}</span>
                            @if ($assignment->child_finished_at)<small>{{ $assignment->child_finished_at->timezone($tz)->format('d M, g:i A') }}</small>@endif
                        </td>
                        <td>
                            @if ($result)
                                <button class="sp-button" data-show-results="result-{{ $result->id }}">{{ (float)$result->score }} / {{ (float)$result->max_score }} ↗</button>
                            @elseif (in_array($assignment->status, ['in_progress','completed']))
                                <button class="sp-button" data-open-dialog="score-{{ $assignment->id }}">Record result</button>

                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
    <div role="tabpanel" id="sp-panel-2" aria-labelledby="sp-tab-2" hidden>
        <div class="sp-section-heading">
            <h2>Activity results</h2>
            <div class="sp-actions">
                @if ($reportPlans->isNotEmpty())<button class="sp-button" data-open-dialog="create-report" data-report-mode="manual">Write Report</button>@endif
                @if ($reportResults->isNotEmpty())<button class="sp-button sp-primary" data-open-dialog="create-report" data-report-mode="ai">New AI Report</button>@endif
            </div>
        </div>
        @if (session('scoreSaved'))<p role="status">Result saved.</p>@endif
        @if ($unscored->isNotEmpty())
            <h3>Awaiting a score</h3>
            @foreach ($unscored as $item)
                <div class="record-line">
                    <div>
                        <strong>{{ $item->external_title ?? $item->activity?->title ?? 'Activity' }}</strong>
                        <p>{{ $item->goal->title }} · {{ $item->status === 'completed' ? 'Completed' : ($item->child_finished_at ? 'Child marked done' : 'Opened, completion not confirmed') }}</p>
                        @if ($item->first_opened_at)
                            <small>{{ $item->open_count }} {{ Str::plural('launch', $item->open_count) }} · First {{ $item->first_opened_at->timezone($tz)->format('d M Y, g:i A') }} · Last {{ $item->last_opened_at?->timezone($tz)->format('d M Y, g:i A') }}</small>
                        @endif
                    </div>
                    <button class="sp-button" data-open-dialog="score-{{ $item->id }}">Record result</button>
                </div>
            @endforeach
            @if ($results->isNotEmpty())<h3>Scored activities</h3>@endif
        @endif
        @forelse ($results as $result)
            <div class="record-line" id="result-{{ $result->id }}" tabindex="-1">
                <div><strong>{{ $result->planActivity?->external_title ?? $result->activity?->title ?? 'Activity' }}</strong>
                    <p>{{ $result->planActivity?->goal?->title }} · {{ $result->completed_at?->timezone($tz)->format('d M Y, g:i A') }}</p>
                    @if ($result->score_source === 'tab_ocr')
                        <small>AI · Read from shared game tab · Unverified</small>
                    @else
                        <small>{{ $result->session_id ? 'Session' : 'Individual activity' }} · {{ $result->attempts }} {{ Str::plural('attempt',$result->attempts) }} · {{ $result->duration_seconds }} sec · {{ str($result->assistance ?? 'Not classified')->headline() }}</small>
                    @endif
                    @if ($result->notes)<p>Private notes · {{ $result->notes }}</p>@endif
                </div>
                <strong>{{ (float)$result->score }} / {{ (float)$result->max_score }}</strong>
                @if ($result->max_score > 0)<span class="record-tag done">{{ round(100*$result->score/$result->max_score) }}%</span>@endif
            </div>
        @empty
            @if ($unscored->isEmpty())<p class="sp-empty">Activity launches and session results will appear here.</p>@endif
        @endforelse
    </div>
    <div role="tabpanel" id="sp-panel-3" aria-labelledby="sp-tab-3" hidden>
        <h2>Goal progress</h2>
        @forelse ($goals as $goal)
            @php
                $tasks = $assignments->where('goal_id',$goal->id);
                $completed = $tasks->where('status','completed')->count();
                $average = $results->whereIn('plan_activity_id',$tasks->modelKeys())->where('max_score','>',0)->avg(fn($r) => 100*$r->score/$r->max_score);
            @endphp
            <div class="record-line"><div><strong>{{ $goal->title }}</strong><p>{{ $completed }} of {{ $tasks->count() }} activities completed · Target score {{ (float)$goal->target_score }}</p>
                <progress aria-label="Activity completion" max="{{ max(1,$tasks->count()) }}" value="{{ $completed }}"></progress></div>
                <span>{{ is_null($average) ? 'No scores yet' : 'Average score · '.round($average).'%' }}</span>
            </div>
        @empty <p class="sp-empty">Add a goal to track progress.</p>@endforelse
        @unless ($reportsAvailable)<p class="sp-muted">Report storage is not enabled yet.</p>@endunless
        @if ($reportPlans->isNotEmpty())
            <div class="sp-actions">
                <button type="button" class="sp-button sp-primary" data-open-dialog="create-report" data-report-mode="manual">@include('specialist.icon', ['icon' => 'edit']) Write Report</button>
                @if ($reportResults->isNotEmpty())<button type="button" class="sp-button" data-open-dialog="create-report" data-report-mode="ai">New AI Report</button>@endif
            </div>
        @elseif (request()->query('new_report') === 'manual' && $reportsAvailable)
            <p class="sp-empty">This child needs a learning plan before you can publish a progress report.</p>
            <a href="{{ route('specialist.dashboard', ['screen' => 'reports']) }}">Back to Reports</a>
        @endif
        @foreach ($reports as $report)
            <div class="sp-list-row"><strong>{{ $report->period_start->toDateString() }} – {{ $report->period_end->toDateString() }}</strong><span>{{ str($report->status)->headline() }}</span></div>
            <p>{{ $report->content['summary'] }}</p>
        @endforeach
    </div>
</section>
@foreach ($unscored as $assignment)
    @include('specialist.profile-score',['title'=>$assignment->external_title ?? $assignment->activity?->title ?? 'Activity'])
@endforeach
@if ($reportPlans->isNotEmpty())
    @include('specialist.report-form', ['reportChildren'=>collect([$child]), 'plans'=>$reportPlans])
    @vite('resources/js/reports.js')
@endif
