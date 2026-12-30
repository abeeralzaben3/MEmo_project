@extends('child.layout')

@section('title', 'My Learning')
@section('body-class', 'child-home memo-child-dashboard learning-page')

@section('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&amp;family=Nunito:wght@400;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/child-home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-tasks.css') }}?v={{ filemtime(public_path('css/child-tasks.css')) }}">
    @vite('resources/js/learning-cards.js')
@endsection

@section('content')
@include('child.navbar')
<main class="memo-dashboard child-learning">
    <header class="learning-heading">
        <img src="{{ asset('images/learning/book.png') }}" width="68" height="68" alt="">
        <div><h1>My Learning</h1><p>Explore, practice, and grow!</p></div>
    </header>
    <div class="learning-workspace">
        <section class="learning-panel" aria-label="Learning activities">
            <div class="learning-calendar">
                @include('child.week-calendar', [
                'calendarRoute' => 'child.learning',
                'calendarLabel' => 'Learning calendar',
                'filters' => $familyMode && $child ? ['child' => $child->id] : [],
            ])
            </div>
            <div data-learning-grid @if ($focus) data-learning-focus="learning-task-{{ (int) $focus }}" @endif>
                @foreach ($activities as $task)
                    @php
                        $activity = \App\Support\LearningCard::fromTask($task);
                    @endphp
                    <x-learning.card :activity="$activity" :card-id="'learning-task-'.$task['id']">
                        @if (!$familyMode && \App\Support\ActivityDestination::isAllowed($activity['url']) && in_array($task['status'], ['assigned', 'in_progress'], true))
                            <form @if ($readerAllowed) data-game-launch target="_blank" rel="noopener noreferrer" @else data-launch @endif method="post" action="{{ route('child.tasks.start', $task['id']) }}">
                                @csrf
                                <button class="learning-action" type="submit"><span aria-hidden="true">▶</span> {{ match ($activity['type']) { 'Video' => 'Watch Video', 'Worksheet' => 'Open Worksheet', default => 'Play Game' } }}</button>
                            </form>
                            @if ($readerAllowed)
                                <section class="score-reader" data-reader data-assets="{{ asset('score-reader') }}"
                                    data-check="{{ route('child.reader.status',$task['id']) }}" data-save="{{ route('child.reader.score',$task['id']) }}">
                                    <strong>Automatic score</strong>
                                    <p data-reader-status role="status">Open the game, return here and share only its tab. Memo reads the score on this device. No sound or screenshots are sent.</p>
                                    <button type="button" data-share-game disabled>Share game tab</button>
                                    <button type="button" data-stop-reader hidden>Stop sharing</button>
                                </section>
                            @endif
                            @if ($task['child_finished_at'])
                                <p role="status">You marked this activity as finished. Your specialist will review it.</p>
                            @else
                                <form method="post" data-finish-task action="{{ route('child.tasks.finish', $task['id']) }}" @if (!$task['first_opened_at']) hidden @endif>
                                    @csrf
                                    <button class="learning-action" type="submit">✓ I finished</button>
                                </form>
                            @endif
                        @elseif ($task['status'] === 'completed')
                            <p class="learning-done">✓ Activity completed</p>
                        @elseif (!$activity['url'] && filled($task['activity']['content_json']['question'] ?? null))
                            @php($exercise = $task['activity']['content_json'])
                            <fieldset class="learning-question">
                                <legend dir="auto">{{ $exercise['question'] }}</legend>
                                @foreach (($exercise['options'] ?? []) as $option)
                                    @if (is_scalar($option))
                                        <label><input type="radio" name="choice-{{ $task['id'] }}" @disabled($familyMode)> <bdi>{{ $option }}</bdi></label>
                                    @endif
                                @endforeach
                            </fieldset>
                        @endif
                    </x-learning.card>
                @endforeach
            </div>
            @if ($activities->isEmpty())
                <p class="learning-empty">No learning activities scheduled for this date.</p>
            @endif
        </section>
    </div>
</main>
@endsection
