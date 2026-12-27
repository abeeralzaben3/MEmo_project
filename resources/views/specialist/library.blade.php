@vite('resources/js/learning-cards.js')
<div class="sp-page-heading">
    <div><h1>Activity Library</h1><p>Choose an activity or save a new link to reuse with your children.</p></div>
    <button type="button" class="sp-button sp-primary" data-open-dialog="sp-external-activity">@include('specialist.icon', ['icon' => 'plus']) Add External Activity</button>
</div>
@if (session('externalActivitySaved'))
    <p class="sp-empty" role="status">{{ session('externalActivitySaved') }}</p>
@endif
<dialog class="sp-dialog" id="sp-external-activity" aria-labelledby="sp-external-title" @if ($errors->externalActivity->any()) data-open-on-load @endif>
    <form method="post" action="{{ route('specialist.external-activities.store') }}" data-activity-draft="{{ route('specialist.external-activities.preview') }}">
        @csrf
        <div class="sp-section-heading"><h2 id="sp-external-title">Add External Activity</h2><button type="button" class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon', ['icon' => 'close'])</button></div>
        <p class="sp-muted">Save a game, video, or worksheet link to your library.</p>
        @if ($errors->externalActivity->any())
            <ul role="alert">@foreach ($errors->externalActivity->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        @endif
        @include('specialist.activity-fields')
        <div class="memo-actions">
            <button type="submit" class="sp-button">Save to Library</button>
            <button type="submit" class="sp-button sp-primary" name="next" value="library_assign">Save and assign</button>
        </div>
    </form>
</dialog>
@php
    $libraryUrl = route('specialist.dashboard',['screen'=>'library']);
@endphp
<section class="session-directory library-table sp-card" aria-label="Activity library">
    <form class="session-filter" method="get" action="{{ $libraryUrl }}">
        <input type="search" name="q" maxlength="100" placeholder="Search by title or code…" aria-label="Title or code" value="{{ request('q') }}">
        <select name="domain" aria-label="Domain">
            <option value="">All domains</option>
            @foreach ($domains as $domain)<option value="{{ $domain->id }}" @selected(request()->integer('domain') === $domain->id)>{{ $domain->name }}</option>@endforeach
        </select>
        <select name="skill" aria-label="Skill">
            <option value="">All skills</option>
            @foreach ($skills as $skill)<option value="{{ $skill->id }}" @selected(request()->integer('skill') === $skill->id)>{{ $skill->name }}</option>@endforeach
        </select>
        <button class="sp-button sp-primary">Apply</button>
        <a class="sp-button" href="{{ $libraryUrl }}">Reset</a>
    </form>
    <div class="session-table">
        <table>
            <thead><tr><th>Code</th><th>English title</th><th>Arabic title</th><th>Learning objective</th><th>Template</th><th>Child status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($activities as $activity)
                    @php
                        $saved = $activity instanceof \App\Models\ExternalActivity;
                        $key = ($saved ? 'saved-' : 'memo-').$activity->id;
                        $tasks = $libraryAssignments->get($key,collect());
                        $added = $tasks->whereNotNull('published_at')->unique('goal.learningPlan.child_id');
                        $pending = $tasks->whereNull('published_at')->where('status','pending_review')->unique('goal.learningPlan.child_id');
                        $objective = $saved ? ($activity->details['learning_goal'] ?? null) : ($activity->learningObjective?->description ?? $activity->learningObjective?->subSkill?->name);
                        $type = $saved ? $activity->type : ($activity->template_key ?? $activity->type);
                        $url = $saved ? $activity->url : ($activity->content_json['launch_url'] ?? null);
                        $canAssign = $saved || $activity->levels->isNotEmpty();
                    @endphp
                    <tr>
                        <td>{{ $saved ? 'EXT-'.$activity->id : ($activity->code ?: 'MEMO-'.$activity->id) }}</td>
                        <td><button class="library-title" data-open-dialog="activity-{{ $key }}"><bdi>{{ $activity->title }}</bdi></button></td>
                        <td dir="auto">{{ $saved ? '—' : ($activity->title_ar ?: '—') }}</td>
                        <td>{{ $objective ?: '—' }}</td>
                        <td>{{ str($type)->headline() }}</td>
                        <td>
                            @if ($tasks->isEmpty())<span class="session-state">Not assigned</span>@endif
                            @foreach (['Added'=>$added,'Pending'=>$pending] as $label=>$group)
                                @if ($group->isNotEmpty())
                                    <button type="button" class="session-state {{ $label === 'Added' ? 'approved' : 'pending' }}" data-open-dialog="activity-{{ $key }}">
                                        {{ $label === 'Added' ? '✓ Added' : 'Pending' }} · <bdi>{{ $group->first()->goal->learningPlan->child->user->full_name }}</bdi>
                                        @if ($group->count()>1) +{{ $group->count()-1 }} @endif
                                    </button>
                                @endif
                            @endforeach
                        </td>
                        <td>
                            <div class="sp-actions">
                                @if (\App\Support\ActivityDestination::isAllowed($url))
                                    <a class="sp-button" data-launch href="{{ $url }}" target="_blank" rel="noopener noreferrer">Open Activity</a>
                                @else
                                    <button class="sp-button" data-open-dialog="activity-{{ $key }}">Preview</button>
                                @endif
                                @if ($canAssign)@include('specialist.library-button')@endif
                            </div>
                            <dialog id="activity-{{ $key }}" class="sp-dialog" aria-labelledby="title-{{ $key }}">
                                <div class="sp-section-heading">
                                    <h2 id="title-{{ $key }}"><bdi>{{ $activity->title }}</bdi></h2>
                                    <button class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon',['icon'=>'close'])</button>
                                </div>
                                @if ($saved && !empty($activity->details['cover']))<img src="{{ asset($activity->details['cover']) }}" width="120" alt="">@endif
                                <dl>
                                    @foreach ([
                                        'Description'=>$saved ? ($activity->details['description'] ?? null) : $activity->description,
                                        'Learning objective'=>$objective,
                                        'Domain'=>$saved ? null : $activity->learningDomain?->name,
                                        'Difficulty'=>$saved ? ($activity->details['difficulty'] ?? null) : $activity->levels->pluck('difficulty')->implode(', '),
                                        'Instructions'=>$saved ? ($activity->details['instructions'] ?? null) : null,
                                    ] as $field=>$value)
                                        @if (filled($value))<dt>{{ $field }}</dt><dd dir="auto">{{ $value }}</dd>@endif
                                    @endforeach
                                </dl>
                                <h2>Child assignments</h2>
                                @forelse ($tasks as $task)
                                    <div class="sp-list-row">
                                        <div><strong><bdi>{{ $task->goal->learningPlan->child->user->full_name }}</bdi></strong>
                                            <p>{{ $task->goal->title }} · {{ $task->due_date?->format('j M Y') ?? 'No due date' }}</p>
                                        </div>
                                        <span class="session-state {{ $task->published_at ? 'approved' : 'pending' }}">{{ $task->published_at ? '✓ Added · '.str($task->status)->headline() : 'Pending admin' }}</span>
                                    </div>
                                @empty <p>No assignments yet.</p>@endforelse
                                <div class="sp-actions">
                                    @if (\App\Support\ActivityDestination::isAllowed($url))
                                        <a class="sp-button" data-launch href="{{ $url }}" target="_blank" rel="noopener noreferrer">Open Activity</a>
                                    @endif
                                    @if ($canAssign)@include('specialist.library-button')@endif
                                </div>
                            </dialog>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="sp-empty">No activities match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('specialist.pagination',['items'=>$activities])
</section>

@if ($justSaved)
    @include('specialist.library-button', ['activity'=>$justSaved,'saved'=>true,'auto'=>true])
@endif
<dialog id="library-assign" class="sp-dialog" aria-labelledby="assignment-title">
    <div class="sp-section-heading">
        <h2 id="assignment-title">Assign activity</h2>
        <button class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon',['icon'=>'close'])</button>
    </div>
    <p dir="auto" data-selected-title></p>
    @if ($linkedChildren->isEmpty())
        <p>No linked children yet. A child must be linked before you can assign an activity.</p>
    @else
        <form data-api-form method="post" action="{{ route('api.specialist.assignments.store') }}">
            @csrf
            <input type="hidden" name="source">
            <input type="hidden" data-activity-id>
            <label>Find a child<input type="search" placeholder="Search by name" data-find-child></label>
            <label>Child<select name="child_id" required>
                <option value="">Choose a child</option>
                @foreach ($linkedChildren as $kid)
                    <option value="{{ $kid->id }}">{{ $kid->user->full_name }}</option>
                @endforeach
            </select></label>
            <label>Learning goal<input type="text" name="goal_title" dir="auto" maxlength="150" placeholder="Write a goal for this child" required></label>
            <label>Difficulty<select name="activity_level_id" required></select></label>
            <label>Due date<input name="due_date" type="date" required min="{{ now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString() }}" value="{{ now(\App\Models\Session::DISPLAY_TIMEZONE)->addWeek()->toDateString() }}"></label>
            <label>Instructions<textarea name="instructions" required maxlength="4000"></textarea></label>
            <p class="sp-muted">The child receives this activity after admin approval.</p>
            <p role="alert" data-form-status hidden></p>
            <button type="submit" class="sp-button sp-primary" disabled>Send for approval</button>
        </form>
    @endif
</dialog>
