@php
    $done = $task['status'] === 'completed';
    $playable = in_array($task['status'], ['assigned', 'in_progress'], true);
    $external = $task['external_activity'];
    $launch = $external['url'] ?? $task['activity']['content_json']['launch_url'] ?? null;
    $title = $external['title'] ?? $task['activity']['title'];
    $domain = $task['activity']['domain'] ?? null;
@endphp
<li class="memo-checklist-row">
    <span @class(['memo-completion', 'memo-done' => $done]) aria-hidden="true">@if ($done)<i class="ph-duotone ph-check"></i>@endif</span>
    @include('child.activity-symbol')
    <div>
        <strong>{{ $title }}</strong>
        <small>{{ $domain ?? ($external ? ucfirst($external['type']) : 'Learning activity') }}</small>
    </div>
    @if ($done)
        <span class="memo-done-label"><i class="ph-duotone ph-check" aria-hidden="true"></i> Done</span>
    @elseif ($playable && $launch && auth()->user()?->role === 'child')
        <a class="memo-child-action" href="{{ route('child.learning', ['assignment' => $task['id']]) }}">{{ $task['status'] === 'in_progress' ? 'Continue' : 'Play' }}</a>
    @elseif ($playable)
        <a class="memo-child-action" href="{{ $launch ? route('child.tasks', array_filter(['child' => request()->integer('child'), 'date' => $task['due_date']])) : route('child.sessions', array_filter(['child' => request()->integer('child')])) }}">
            {{ $launch ? 'View task' : 'View session' }}
        </a>
    @else
        <span>{{ str($task['status'])->headline() }}</span>
    @endif
</li>
