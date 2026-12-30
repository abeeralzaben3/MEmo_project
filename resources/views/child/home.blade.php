@extends('child.layout')

@section('title', 'Child Home')
@section('body-class', 'child-home memo-child-dashboard child-overview')

@section('head')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&amp;family=Cairo:wght@800&amp;family=Nunito:wght@400;600;700;800&amp;family=Plus+Jakarta+Sans:wght@500;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/child-home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-dashboard.css') }}?v={{ filemtime(public_path('css/child-dashboard.css')) }}">
    
    <script defer src="{{ asset('js/child-dashboard.js') }}?v={{ filemtime(public_path('js/child-dashboard.js')) }}"></script>
@endsection

@section('content')
@php
    $firstName = $child ? str($child->user->full_name)->trim()->explode(' ')->first() : 'explorer';
    $progress = $daily ? round(100 * $scheduledCompleted / $daily) : 0;
    $context = $familyMode && $child ? ['child' => $child->id] : [];
    $nextTask = $planner['activities']->first(fn ($task) => $task['status'] === 'in_progress' && empty($task['child_finished_at']))
        ?? $planner['activities']->first(fn ($task) => $task['status'] === 'assigned' && empty($task['child_finished_at']));
    $joinableSession = $liveSession ?? ($nextSession?->parentCanJoin() ? $nextSession : null);
    $achievement = $achievements->first();
    $hour = now(App\Models\Session::DISPLAY_TIMEZONE)->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $finished = $daily && $scheduledCompleted >= $daily;
    $nextTitle = $nextTask['external_activity']['title'] ?? $nextTask['activity']['title'] ?? null;
    $resume = ($nextTask['status'] ?? null) === 'in_progress';
    $learningLabel = $resume ? 'Continue activity' : 'Start activity';
@endphp
    <a class="child-skip" href="#child-main">Skip to content</a>
    @include('child.navbar')
    <main class="memo-dashboard" id="child-main" tabindex="-1">
        <section class="memo-welcome">
            <div>
                <h1>{{ $greeting }}, <bdi class="memo-child-name">{{ $firstName }}</bdi>!</h1>
                <p>{{ $today->format('l, F j') }}</p>
            </div>
            <div class="overview-totals">
                <a href="{{ route('child.tasks', $context + ['completed_today' => 1]) }}"><img src="{{ asset('images/child-fluent/check.png') }}" width="30" height="30" alt="">{{ $completed }} done today</a>
                <a id="child-rewards" href="#child-achievement"><img src="{{ asset('images/child-fluent/star.png') }}" width="30" height="30" alt="">{{ $stars }} {{ str('star')->plural($stars) }}</a>
            </div>
        </section>
        <section class="memo-glass-card memo-adventure-card" id="child-progress" aria-labelledby="memo-adventure-title">
            <div class="memo-adventure-content">
                <p class="overview-kicker">{{ $joinableSession ? 'Your session is ready' : 'Daily progress' }}</p>
                <h2 id="memo-adventure-title" dir="auto">{{ $joinableSession ? 'Meet '. $joinableSession->specialist->user->full_name : ($finished ? 'You did it!' : 'My learning journey') }}</h2>
                @if ($daily)
                    <div class="day-summary {{ $finished ? 'day-complete' : '' }}">
                        <span>{{ $scheduledCompleted }} of {{ $daily }} activities complete</span>
                        <strong>{{ $progress }}%</strong>
                    </div>
                    <progress max="{{ $daily }}" value="{{ $scheduledCompleted }}" aria-label="Daily activities completed"></progress>
                @elseif (!$joinableSession)
                    <p>{{ $child ? 'No activities today. Pick another day to see your plan.' : 'Add a child profile to get started.' }}</p>
                @endif
                @if ($joinableSession)
                    @include('child.join', ['meeting' => $joinableSession])
                @elseif (!$child)
                    <a class="memo-child-action memo-child-primary" href="{{ route('family.conversations', ['view' => 'children']) }}">Go to My Children</a>
                @elseif ($child)
                    <a class="memo-child-action memo-child-primary" href="{{ route('child.progress', $context) }}">See my progress</a>
                @else
                    <a class="memo-child-action memo-child-primary" href="#child-activities">Explore my week</a>
                @endif
            </div>
            @php
                $heroArt = $joinableSession ? 'images/child-fluent/video.png'
                    : ($finished ? 'images/child-fluent/medal.png' : 'images/child-fluent/star.png');
            @endphp
            <div class="memo-adventure-character" aria-hidden="true">
                <img src="{{ asset($heroArt) }}" width="200" height="200" alt="">
            </div>
        </section>
        <div class="memo-dashboard-grid">
            <div class="memo-dashboard-column">
                <section class="memo-glass-card memo-planner" id="child-activities" data-planner="{{ route('child.planner', $context) }}">
                    <h2><img class="memo-3d-icon" src="{{ asset('images/child-fluent/clipboard.png') }}" alt="" width="40" height="40"> My Activities</h2>
                    <div class="memo-week" role="group" aria-label="Activity dates">
                        @foreach ($week as $day)
                            <button type="button" data-planner-date="{{ $day->toDateString() }}" aria-pressed="{{ $day->isSameDay($today) ? 'true' : 'false' }}" aria-label="{{ $day->format('l, F j') }}">
                                <span>{{ $day->format('D') }}</span><strong>{{ $day->format('j') }}</strong>
                            </button>
                        @endforeach
                    </div>
                    <p class="memo-inline-status" data-planner-status role="status"></p>
                    <div data-planner-results>@include('child.daily-activities', $planner)</div>
                </section>
            </div>
            <div class="memo-dashboard-column">
                <section class="memo-glass-card memo-session-card" id="child-session">
                    <h2><img class="memo-3d-icon" src="{{ asset('images/child-fluent/video.png') }}" alt="" width="40" height="40"> {{ $joinableSession ? 'Before you join' : 'Next Session' }}</h2>
                    @if ($joinableSession)
                        <p>Find a quiet spot and check your camera and microphone.</p>
                    @elseif ($nextSession)
                        <p><strong>{{ $nextSession->specialist->user->full_name }}</strong></p>
                        <p>{{ $nextSession->scheduled_at->copy()->timezone(App\Models\Session::DISPLAY_TIMEZONE)->format('D, M j · g:i A') }}</p>
                        <details>
                            <summary class="memo-child-action" aria-label="View session details">View</summary>
                            <p>Confirmed · {{ $nextSession->duration_minutes }} minutes</p>
                        </details>
                    @else
                        <p>No upcoming session yet.</p>
                    @endif
                </section>

                <section class="memo-glass-card memo-achievement-card" id="child-achievement">
                    <h2><img class="memo-3d-icon" src="{{ asset('images/child-fluent/medal.png') }}" alt="" width="40" height="40"> Latest Achievement</h2>
                    @if ($achievement)
                        <p><strong>{{ $achievement->title }}</strong></p>
                        <p>Earned {{ $achievement->awarded_at->copy()->timezone(App\Models\Session::DISPLAY_TIMEZONE)->format('M j, Y') }}.</p>
                        <details>
                            <summary class="memo-child-action">My achievements</summary>
                            <ul>
                                @foreach ($achievements as $reward)
                                    <li>{{ $reward->title }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @else
                        <p>Your achievements will appear here as you learn.</p>
                    @endif
                </section>
            </div>
        </div>
    </main>
@endsection
