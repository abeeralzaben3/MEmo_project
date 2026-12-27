@php
    $metrics = [
        ['clipboard', 'Due today', $dueToday ?? 0, ['view' => 'tasks'] + $childParam],
        ['star', 'Stars earned', $stars ?? 0, ['view' => 'tasks'] + $childParam],
        ['video', 'Upcoming sessions', $upcomingCount ?? 0, ['view' => 'sessions'] + $childParam],
        ['users', 'My children', $children->count(), ['view' => 'children']],
    ];
@endphp
<div class="family-dashboard-metrics" aria-label="Family summary">
    @foreach ($metrics as [$icon, $label, $value, $params])
        <a @class(['sp-card family-kpi', 'family-kpi-stars' => $icon === 'star']) href="{{ route('family.conversations', $params) }}">
            <div><span class="sp-metric-icon" aria-hidden="true">@include('specialist.icon', ['icon' => $icon])</span><span>{{ $label }}</span></div>
            <strong>{{ $value }}</strong>
        </a>
    @endforeach
</div>
