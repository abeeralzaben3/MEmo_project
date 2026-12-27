@extends('child.layout')

@section('title', 'My Task Journal')
@section('body-class', 'child-home memo-child-dashboard')

@section('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&amp;family=Nunito:wght@400;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/child-home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-tasks.css') }}?v={{ filemtime(public_path('css/child-tasks.css')) }}">
    <script src="{{ asset('js/child-task-journal.js') }}" defer></script>
    @unless ($familyMode)
        <script src="{{ asset('js/child-incoming-call.js') }}" defer></script>
    @endunless
@endsection

@section('content')
@include('child.navbar')
@php
    $context = $familyMode && $child ? ['child' => $child->id] : [];
    $filters = $context + ($completedToday ? ['completed_today' => 1] : []);
    $columns = ['assigned' => 'Not started', 'in_progress' => 'In progress', 'completed' => 'Done'];
    $groups = $activities->whereIn('status', array_keys($columns))->groupBy('status');
    $count = $groups->sum->count();
    $done = $groups->get('completed', collect())->count();
@endphp
<main class="memo-dashboard memo-task-journal">
    <header class="memo-journal-heading">
        <div>
            <h1>{{ $completedToday ? 'Completed Activities' : 'My Task Journal' }}</h1>
            <p>Small steps, big achievements!</p>
        </div>
        <p class="memo-journal-stars"><img src="{{ asset('images/child-fluent/star.png') }}" alt="" width="27" height="27"> {{ $stars }} {{ Str::plural('star', $stars) }}</p>
    </header>

    @unless ($familyMode)
        <button class="memo-child-action" type="button" data-enable-call-sound hidden>Enable Call Sound</button>
        @if (session('sessionInviteExpired')) <p role="status">This call is no longer available.</p> @endif
        <section class="memo-glass-card" hidden data-incoming-call="{{ route('child.sessions.incoming') }}" aria-labelledby="incoming-call-title">
            <h2 id="incoming-call-title">Incoming Video Call</h2>
            <p role="status" data-call-caller></p>
            <form method="post">
                @csrf
                <button type="submit" class="memo-child-action memo-child-primary" disabled>Accept Call</button>
            </form>
        </section>
    @endunless

    @include('child.week-calendar', ['calendarRoute' => 'child.tasks', 'calendarLabel' => 'Task calendar'])
    <p class="memo-journal-date"><strong>{{ $date->format('l, M j') }}</strong> · {{ $count }} {{ Str::plural('activity', $count) }}
        @if ($completedToday)<a href="{{ route('child.tasks', $context + ['date' => $date->toDateString()]) }}">Show all tasks</a>@endif
    </p>

    <div class="memo-journal-grid">
        @foreach ($columns as $state => $label)
            @php
                $items = $groups->get($state, collect());
            @endphp
            <section class="memo-glass-card memo-journal-column memo-journal-{{ $state }}" aria-labelledby="journal-{{ $state }}" @if ($items->count() > 1) data-task-notebook @endif>
                <h2 id="journal-{{ $state }}"><span class="memo-journal-status" aria-hidden="true">{{ match ($state) { 'assigned' => '○', 'in_progress' => '▸', default => '✓' } }}</span>{{ $label }} <span>({{ $items->count() }})</span></h2>
                <div class="memo-notebook-pages" id="journal-pages-{{ $state }}">
                @if ($items->isNotEmpty())
                    <div class="memo-notebook-rings" aria-hidden="true">@for ($ring = 0; $ring < 6; $ring++)<span></span>@endfor</div>
                @endif
                @forelse ($items as $task)
                    @php
                        $external = $task['external_activity'];
                        $title = $external['title'] ?? $task['activity']['title'];
                        $domain = $task['activity']['domain'] ?? null;
                        $duration = $task['level']['settings_json']['estimated_minutes'] ?? $task['activity']['content_json']['estimated_minutes'] ?? null;
                    @endphp
                    <article class="memo-glass-card memo-notebook" data-notebook-page>
                        @include('child.activity-symbol')
                        <h3>{{ $title }}</h3>
                        @if (is_numeric($duration) && $duration > 0)<p>{{ $duration }} {{ Str::plural('minute', $duration) }}</p>@endif
                        @if ($task['goal'])<p><strong>{{ $task['goal']['title'] }}</strong>@if ($task['goal']['description'])<br>{{ $task['goal']['description'] }}@endif</p>@endif
                        @if ($state === 'completed')
                            <span class="memo-notebook-completed">✓ Completed</span>
                        @else
                            <a class="memo-child-action" data-notebook-link href="{{ route('child.learning', $context + ['assignment' => $task['id']]) }}" aria-label="{{ $familyMode ? 'View' : ($state === 'assigned' ? 'Start' : 'Continue') }} {{ $title }}">{{ $familyMode ? 'View activity' : ($state === 'assigned' ? 'Start' : 'Continue') }}</a>
                        @endif
                    </article>
                @empty
                    <p class="memo-journal-empty">No activities here for this date.</p>
                @endforelse
                </div>
                @if ($items->count() > 1)
                    <div class="memo-notebook-pagination" data-notebook-controls hidden role="group" aria-label="{{ $label }} notebook navigation">
                        <button type="button" class="memo-child-action" data-notebook-step="-1" aria-label="Previous task" aria-controls="journal-pages-{{ $state }}">‹</button>
                        <span role="status" aria-atomic="true" data-notebook-position></span>
                        <button type="button" class="memo-child-action" data-notebook-step="1" aria-label="Next task" aria-controls="journal-pages-{{ $state }}">›</button>
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</main>
@endsection
