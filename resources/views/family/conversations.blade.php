@php
    $activeScreen = $screen;
    $title = match ($screen) {
        'children' => 'My Children', 'tasks' => 'Tasks & Progress', 'reports' => 'Progress Reports',
        'sessions' => 'Sessions', 'messages' => 'Messages', 'profile' => 'My Profile', default => 'Parent Dashboard',
    };
    $childParam = $selected ? ['child' => $selected->id] : [];
    $directoryUrl = route('family.specialists', $childParam);
@endphp
@extends('family.layout')

@section('content')
<div class="sp-page-heading">
    <div>
        <h1>@if ($screen === 'dashboard')Welcome back, <bdi>{{ auth()->user()->full_name }}</bdi>!@else{{ $title }}@endif</h1>
    </div>
    <div class="memo-actions">
        @if (in_array($screen, ['dashboard', 'children'], true))
            <button class="sp-button {{ $screen === 'children' || !$selected ? 'sp-primary' : '' }}" type="button" data-open-dialog="family-add-child" aria-haspopup="dialog">@include('specialist.icon', ['icon' => 'plus']) Add Child Profile</button>
        @endif
        @if ($screen === 'sessions' || ($screen === 'dashboard' && $selected))
            <a class="sp-button sp-primary" href="{{ $screen === 'dashboard' ? route('family.conversations', ['view' => 'sessions'] + $childParam).'#request-session' : $directoryUrl }}">
                @include('specialist.icon', ['icon' => 'video']) {{ $screen === 'dashboard' ? 'Request Session' : 'Browse Specialists' }}
            </a>
        @endif
    </div>
</div>
@if (in_array($screen, ['dashboard', 'children'], true))
    @include('family.child-profile-form')
@endif
@if (session('familyStatus'))
    <p class="sp-card sp-card-pad family-feedback" role="status">{{ session('familyStatus') }}</p>
@endif

@if ($screen === 'profile')
    <section class="sp-card sp-card-pad family-profile">
        <div class="sp-workspace">
            <span class="sp-avatar" aria-hidden="true">{{ mb_substr(auth()->user()->full_name, 0, 1) }}</span>
            <div><h2>{{ auth()->user()->full_name }}</h2><p class="sp-muted">Parent account</p></div>
            <span class="sp-badge sp-good">Active</span>
        </div>
        <dl class="sp-details">
            <div><dt>Email</dt><dd>{{ auth()->user()->email }}</dd></div>
            @if (auth()->user()->phone)<div><dt>Phone</dt><dd>{{ auth()->user()->phone }}</dd></div>@endif
            <div><dt>Linked children</dt><dd><a href="{{ route('family.conversations', ['view' => 'children']) }}">{{ $children->count() }}</a></dd></div>
            <div><dt>Workspace</dt><dd><a href="{{ route('family.space') }}">Family Space</a></dd></div>
        </dl>
        <form method="post" action="{{ route('logout') }}" data-workspace-logout data-redirect="{{ route('landing') }}">
            @csrf
            <button class="sp-button" type="submit">@include('specialist.icon', ['icon' => 'logout']) Log out</button>
            <p role="status"></p>
        </form>
    </section>
@elseif ($screen === 'messages')
    <div class="sp-chat-workspace" data-message-workspace data-family-messages>
        @include('family.message-sidebar')
        <section class="sp-chat-pane" aria-label="Conversation"><div class="sp-chat-idle">
            @include('specialist.icon', ['icon' => 'message'])
            <h2>Choose a conversation</h2><p class="sp-muted">Select a specialist to see messages or start a conversation.</p>
        </div></section>
    </div>
@elseif ($children->isEmpty() && $screen === 'dashboard')
    <section class="sp-card sp-card-pad family-start">
        <div><h2>Start with a child profile</h2>
        <p>Use Add Child Profile above to set up tasks, connect with a specialist and follow progress.</p></div>
        @include('hero-scene')
    </section>
@elseif ($children->isEmpty())
    <section class="sp-card sp-card-pad family-empty">
        <span class="sp-metric-icon" aria-hidden="true">@include('specialist.icon', ['icon' => 'users'])</span>
        <h2>No child profiles yet</h2>
        <p class="sp-muted">Add a child profile to track their tasks, progress, and reports.</p>
        @if (in_array($screen, ['dashboard', 'children'], true))
            <button class="sp-button sp-primary" type="button" data-open-dialog="family-add-child">Add a Child</button>
        @else
            <a class="sp-button" href="{{ route('family.conversations', ['view' => 'children']) }}">Go to My Children</a>
        @endif
    </section>
@elseif ($screen === 'children')
    <div class="family-directory-grid">
        @foreach ($children as $child)
            <article class="sp-card sp-card-pad">
                <div class="sp-workspace"><span class="sp-avatar" aria-hidden="true">{{ mb_substr($child->user->full_name, 0, 1) }}</span><div><h2>{{ $child->user->full_name }}</h2>@if ($screen === 'children')<p class="sp-muted">Age {{ $child->date_of_birth->age }}</p>@endif</div></div>
                <div class="sp-actions"><a class="sp-button" href="{{ route('family.conversations', ['view' => 'tasks', 'child' => $child->id]) }}">View Progress</a>
                    <a class="sp-button" href="{{ route('child.home', ['child' => $child->id]) }}">Preview Child Space</a>
                    <a class="sp-button" href="{{ route('family.specialists', ['child' => $child->id]) }}">Find Specialists</a></div>
            </article>
        @endforeach
    </div>
@else
    @if ($screen !== 'dashboard')
    <nav class="family-child-picker" aria-label="Choose a child">
        @foreach ($children as $child)
            <a class="sp-button" @if ($child->id === $selected->id) aria-current="page" @endif href="{{ route('family.conversations', ['view' => $screen, 'child' => $child->id]) }}">
                <span class="sp-avatar" aria-hidden="true">{{ mb_substr($child->user->full_name, 0, 1) }}</span>
                {{ $child->user->full_name }}
            </a>
        @endforeach
    </nav>
    @endif
    @if ($screen === 'dashboard')
        @include('family.dashboard-summary')
    @elseif ($screen === 'tasks')
        <div class="sp-card sp-card-pad sp-workspace">
            <span class="sp-avatar" aria-hidden="true">{{ mb_substr($selected->user->full_name, 0, 1) }}</span>
            <div><h2>{{ $selected->user->full_name }}</h2><p class="sp-muted">Age {{ $selected->date_of_birth->age }}</p></div>
        </div>
        @php($allowed = $selected->allowsScoreReader())
        <form class="sp-card sp-card-pad" method="post" action="{{ route('family.score-consent', $selected->id) }}">
            @csrf
            <div class="sp-section-heading"><h2>Automatic game scores</h2><span class="sp-badge">{{ $allowed ? 'Allowed' : 'Off' }}</span></div>
            <p>Allow {{ $selected->user->full_name }} to share a game tab with Memo for up to 30 minutes per activity. The browser reads the final score locally. No screenshots or audio are uploaded. Scores are saved for the specialist and can be used in reports.</p>
            <p>Your child still chooses a tab each time. Only share the game, and stop before visiting another page.</p>
            <button class="sp-button {{ $allowed ? 'sp-danger' : 'sp-primary' }}" name="allow" value="{{ $allowed ? 0 : 1 }}">{{ $allowed ? 'Turn off' : 'Allow score reading' }}</button>
        </form>
        <div class="family-dashboard-metrics">
            <div class="sp-card sp-metric"><span>Learning Progress</span><strong>{{ $progress }}%</strong><small>{{ $completedTasks }} of {{ $totalTasks }} tasks completed</small></div>
            <div class="sp-card sp-metric"><span><span class="memo-star" aria-hidden="true">★</span> Stars Earned</span><strong>{{ $stars }}</strong></div>
        </div>
    @endif
    @if ($screen === 'sessions')
        @include('family.session-booking')
    @endif
    <div @class(['family-dashboard-grid' => in_array($screen, ['dashboard', 'sessions'], true), 'family-overview-grid' => $screen === 'dashboard', 'memo-stack' => !in_array($screen, ['dashboard', 'sessions'], true)])>
        @if (in_array($screen, ['dashboard', 'tasks'], true))
            <section class="sp-card sp-card-pad">
                <div class="sp-section-heading"><h2>{{ $screen === 'dashboard' ? 'Today’s tasks' : 'Assigned Tasks' }}</h2>
                    @if ($screen === 'dashboard')<a href="{{ route('family.conversations', ['view' => 'tasks'] + $childParam) }}">All tasks</a>@endif
                </div>
                @if ($screen === 'dashboard' && ($dueToday ?? 0) > 0)
                    <div class="family-progress-summary">
                        <span>{{ $completedToday }} of {{ $dueToday }} due today completed</span>
                        <progress value="{{ $completedToday }}" max="{{ max(1, $dueToday) }}" aria-label="Tasks due today completed">{{ $completedToday }} of {{ $dueToday }}</progress>
                    </div>
                @endif
                @forelse ($tasks as $task)
                    <div class="sp-list-row"><div><strong>{{ $task->external_title ?? $task->activityLevel?->activity?->title ?? 'Activity' }}</strong>
                        @if ($task->due_date)<p class="sp-muted">Due {{ $task->due_date->format('M j, Y') }}</p>@endif
                        @if ($screen === 'tasks' && $task->instructions)<p>{{ $task->instructions }}</p>@endif
                        @if ($screen === 'tasks' && $task->goal)<p><strong>{{ $task->goal->title }}</strong> {{ $task->goal->description }}</p>@endif
                    </div><span @class(['sp-badge', 'sp-good' => $task->status === 'completed'])>
                        @if ($task->status === 'completed')<span aria-hidden="true">✓</span>@endif
                        {{ str($task->status)->headline() }}</span></div>
                @empty
                    <p class="family-card-empty">@include('specialist.icon', ['icon' => 'clipboard'])
                        {{ !$selected ? 'Add a child to see their tasks here.' : ($screen === 'dashboard' ? 'No tasks are due today.' : 'No tasks have been published for this child.') }}
                    </p>
                @endforelse
                @include('specialist.pagination', ['items' => $tasks])
            </section>
        @endif
        @if ($screen === 'tasks')
            <section class="sp-card sp-card-pad">
                <h2>Activity Results</h2>
                @forelse ($results as $result)
                    <div class="sp-list-row">
                        <div><strong>{{ $result->planActivity?->external_title ?? $result->activity?->title ?? 'Activity' }}</strong>
                            <p class="sp-muted">{{ $result->completed_at->format('M j, Y · g:i A') }}</p></div>
                        <span class="sp-badge">{{ $result->score }} / {{ $result->max_score }} @if($result->assistance) · {{ str($result->assistance)->headline() }} @endif</span>
                    </div>
                @empty
                    <p class="sp-empty">No activity results have been recorded yet.</p>
                @endforelse
                @include('specialist.pagination', ['items' => $results])
            </section>
        @endif
        @if (in_array($screen, ['dashboard', 'sessions'], true))
            @foreach ($screen === 'sessions' ? ['Upcoming Sessions' => $upcomingSessions, 'Session History' => $sessionHistory] : ['Upcoming sessions' => $upcomingSessions ?? []] as $heading => $items)
                <section class="sp-card sp-card-pad">
                    <div class="sp-section-heading"><h2>{{ $heading }}</h2>
                        @if ($screen === 'dashboard')<a href="{{ route('family.conversations', ['view' => 'sessions'] + $childParam) }}">Schedule</a>@endif
                    </div>
                    @forelse ($items as $session)
                        @include('family.session-row')
                    @empty
                        <p class="family-card-empty">@include('specialist.icon', ['icon' => 'video']) {{ $selected ? 'No sessions to show.' : 'Add a child to see upcoming sessions.' }}</p>
                    @endforelse
                    @if ($screen === 'sessions') @include('specialist.pagination', ['items' => $items]) @endif
                </section>
            @endforeach
        @endif
        @if ($screen === 'dashboard')
            <section class="sp-card sp-card-pad family-message-preview">
                <div class="sp-section-heading"><h2>Messages</h2><a href="{{ route('family.conversations', ['view' => 'messages']) }}">Inbox</a></div>
                @forelse ($messagePreview ?? [] as $preview)
                    <a class="family-preview-row" href="{{ route('family.messages', ['child' => $selected->id, 'recipient' => $preview['specialist']->id]) }}">
                        <span class="sp-avatar" aria-hidden="true">{{ mb_substr($preview['specialist']->full_name, 0, 1) }}</span>
                        <div class="family-preview-copy"><strong>{{ $preview['specialist']->full_name }}</strong>
                            <p class="sp-muted">{{ str($preview['message']->message_content)->squish()->limit(125) }}</p></div>
                        <time class="sp-muted" datetime="{{ $preview['message']->sent_at->toIso8601String() }}">{{ $preview['message']->sent_at->diffForHumans() }}</time>
                    </a>
                @empty
                    <p class="family-card-empty">@include('specialist.icon', ['icon' => 'message']) {{ $selected ? 'No messages yet for '.$selected->user->full_name.'.' : 'Messages with linked specialists will appear here.' }}</p>
                    @if (isset($linkedSpecialists) && $linkedSpecialists->isNotEmpty())
                        <a class="sp-button" href="{{ route('family.messages', ['child' => $selected->id, 'recipient' => $linkedSpecialists->first()->specialist->user_id]) }}">Message Specialist</a>
                    @endif
                @endforelse
            </section>
        @endif
        @if ($screen === 'dashboard')
            <details class="family-more" @if ($pendingLinks ?? 0) open @endif>
                <summary>Specialists and reports @if ($pendingLinks ?? 0)<span class="sp-badge">{{ $pendingLinks }} pending</span>@endif</summary>
                <div class="family-more-grid">
            <section class="sp-card sp-card-pad family-team">
                <div class="sp-section-heading"><h2>Specialists</h2><a href="{{ $directoryUrl }}">Directory</a></div>
                @forelse ($linkedSpecialists ?? [] as $link)
                    <div class="sp-list-row"><div class="sp-workspace">
                        <span class="sp-avatar" aria-hidden="true">{{ mb_substr($link->specialist->user->full_name, 0, 1) }}</span>
                        <div><strong>{{ $link->specialist->user->full_name }}</strong><p class="sp-muted">{{ $link->specialist->specialization }}</p><span class="sp-badge sp-good">Linked</span></div>
                    </div>
                        <a class="sp-button" href="{{ route('family.messages', ['child' => $selected->id, 'recipient' => $link->specialist->user_id]) }}">Message</a></div>
                @empty
                    <div class="family-card-empty">
                        @include('specialist.icon', ['icon' => 'workspace'])
                        <span>{{ $selected ? 'No specialists linked yet.' : 'Choose a specialist after adding a child.' }}</span>
                    </div>
                    <a class="sp-button sp-primary" href="{{ $directoryUrl }}">Browse Specialists</a>
                @endforelse
                @if ($pendingLinks ?? 0)<p class="sp-muted">{{ $pendingLinks }} {{ \Illuminate\Support\Str::plural('request', $pendingLinks) }} in review</p>@endif
            </section>
        @endif
        @if (in_array($screen, ['dashboard', 'reports'], true))
            <section class="sp-card sp-card-pad family-reports">
                <div class="sp-section-heading"><h2>Published reports</h2>
                    @if ($screen === 'dashboard')<a href="{{ route('family.conversations', ['view' => 'reports'] + $childParam) }}">All reports</a>@endif
                </div>
                @forelse ($reports ?? [] as $report)
                    <div class="sp-list-row"><div><strong>{{ $report->learningPlan->title }}</strong><p class="sp-muted">{{ $report->published_at->format('M j, Y') }} · {{ $report->source === 'ai' ? 'AI-assisted' : 'Specialist' }} · <span class="sp-badge sp-good">Published</span></p></div>
                        <a class="sp-button" href="{{ route('family.progress-reports', ['child' => $selected->id, 'report' => $report->id]) }}">View Report</a></div>
                @empty
                    <p class="family-card-empty">@include('specialist.icon', ['icon' => 'report']) {{ $selected ? 'No published reports yet.' : 'Published reports will appear here after you add a child.' }}</p>
                @endforelse
                @if ($screen === 'reports') @include('specialist.pagination', ['items' => $reports]) @endif
            </section>
        @endif
        @if ($screen === 'dashboard')
                </div>
            </details>
        @endif
    </div>
@endif
@endsection
