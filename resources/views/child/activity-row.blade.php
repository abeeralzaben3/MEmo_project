@php
    $done = $task['status'] === 'completed';
    $playable = in_array($task['status'], ['assigned', 'in_progress'], true);
    $external = $task['external_activity'];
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
    @elseif ($playable)
        <a class="memo-child-action" href="{{ route('child.learning', array_filter(['child' => request()->integer('child'), 'assignment' => $task['id']])) }}">
            {{ auth()->user()?->role === 'child' && $task['status'] === 'in_progress' ? 'Continue' : 'View activity' }}
        </a>
    @else
        <span>{{ str($task['status'])->headline() }}</span>
    @endif
</li>
