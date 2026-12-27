@extends('child.layout')

@section('title', 'Child Home')
@section('body-class', 'child-home memo-child-dashboard')

@section('head')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&amp;family=Cairo:wght@800&amp;family=Nunito:wght@400;600;700;800&amp;family=Plus+Jakarta+Sans:wght@500;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/child-home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-dashboard.css') }}?v={{ filemtime(public_path('css/child-dashboard.css')) }}">
    
    <script defer src="{{ asset('js/child-home.js') }}"></script>
    <script defer src="{{ asset('js/child-dashboard.js') }}?v={{ filemtime(public_path('js/child-dashboard.js')) }}"></script>
@endsection

@section('content')
@php
    $firstName = $child ? str($child->user->full_name)->trim()->explode(' ')->first() : 'explorer';
    $progress = $daily ? round(100 * $scheduledCompleted / $daily) : 0;
    $context = $familyMode && $child ? ['child' => $child->id] : [];
    $nextTask = $planner['activities']->first(fn ($task) => in_array($task['status'], ['assigned', 'in_progress'], true));
    $nextLaunch = $nextTask['external_activity']['url'] ?? $nextTask['activity']['content_json']['launch_url'] ?? null;
    $joinableSession = $liveSession ?? ($nextSession?->parentCanJoin() ? $nextSession : null);
    $achievement = $achievements->first();
    $hour = now(App\Models\Session::DISPLAY_TIMEZONE)->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $finished = $daily && $scheduledCompleted >= $daily;
    $sessionTime = $nextSession?->scheduled_at?->copy()->timezone(App\Models\Session::DISPLAY_TIMEZONE);
    $learningLabel = ($nextTask['status'] ?? null) === 'in_progress' || $scheduledCompleted ? 'Continue Learning' : 'Start Learning';
@endphp
    <a class="child-skip" href="#child-main">Skip to content</a>
    @include('child.navbar')
    <main class="memo-dashboard" id="child-main" tabindex="-1">
        <section class="memo-welcome">
            <div>
                <h1>{{ $greeting }}, <bdi class="memo-child-name">{{ $firstName }}</bdi>!</h1>
                <p>Ready for today’s adventure?</p>
            </div>
        </section>
        <section class="memo-glass-card memo-adventure-card" id="child-progress" aria-labelledby="memo-adventure-title">
            <div class="memo-adventure-content">
                <h2 id="memo-adventure-title">{{ $finished ? 'You did it!' : ($scheduledCompleted ? 'Let’s keep learning!' : 'Let’s explore!') }}</h2>
                @if ($daily)
                    <div class="day-summary {{ $finished ? 'day-complete' : '' }}">
                        <span>{{ $scheduledCompleted }} of {{ $daily }} activities complete</span>
                        <strong>{{ $progress }}%</strong>
                    </div>
                    <progress max="{{ $daily }}" value="{{ $scheduledCompleted }}" aria-label="Daily activities completed"></progress>
                @else
                    <p>{{ $child ? 'No tasks today. Explore your learning space at your own pace.' : 'Add a child profile to get started.' }}</p>
                @endif
                @if (!$child)
                    <a class="memo-child-action memo-child-primary" href="{{ route('family.conversations', ['view' => 'children']) }}">Go to My Children</a>
                @elseif ($nextLaunch && !$familyMode)
                    <a class="memo-child-action memo-child-primary" href="{{ route('child.learning', $context + ['assignment' => $nextTask['id']]) }}">{{ $learningLabel }}</a>
                @elseif ($nextTask)
                    <a class="memo-child-action memo-child-primary" href="{{ $nextLaunch ? route('child.tasks', $context) : route('child.sessions', $context) }}">{{ $nextLaunch ? 'View My Tasks' : 'View Sessions' }}</a>
                @else
                    <a class="memo-child-action memo-child-primary" href="{{ route('child.learning', $context) }}">Explore Learning</a>
                @endif
            </div>
            <div class="memo-adventure-character">@include('hero-scene')</div>
        </section>
        <div class="day-stats">
            @foreach ([
                ['clipboard', 'Today’s Tasks', $daily, '#child-activities'],
                ['check', 'Completed', $completed, route('child.tasks', $context + ['completed_today' => 1])],
                ['star', 'My Stars', $stars, '#child-achievement'],
                ['video', 'Next Session', $joinableSession ? 'Join now' : ($sessionTime?->format('D · g:i A') ?? 'Not scheduled'), '#child-session'],
            ] as [$icon, $label, $value, $destination])
                <a class="memo-glass-card day-stat" href="{{ $destination }}" @if ($icon === 'star') id="child-rewards" @endif>
                    <img src="{{ asset('images/child-fluent/'.$icon.'.png') }}" alt="" width="48" height="48">
                    <div><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
                </a>
            @endforeach
        </div>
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
                <section class="memo-glass-card memo-session-card" id="child-session"
                    @if (!$familyMode) data-child-incoming-url="{{ route('child.sessions.incoming') }}" @endif>
                    <h2><img class="memo-3d-icon" src="{{ asset('images/child-fluent/video.png') }}" alt="" width="40" height="40"> Next Session</h2>
                    @if ($joinableSession)
                        <p><strong>{{ $joinableSession->specialist->user->full_name }}</strong></p>
                        @include('child.join', ['meeting' => $joinableSession])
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
                    @unless ($familyMode)
                        <div data-child-call-pill hidden>
                            <strong data-child-call-title></strong>
                            <button class="memo-child-action" type="submit" form="child-accept-call" data-child-join disabled>Join Session</button>
                        </div>
                        <p data-child-session-status role="status">{{ session('sessionInviteExpired') ? 'This call is no longer available.' : '' }}</p>
                        <form id="child-accept-call" method="post" hidden data-child-accept>
                            @csrf
                            <button class="memo-child-action memo-child-primary" type="submit" disabled>Accept &amp; Join</button>
                            <button class="memo-child-action" type="button" data-child-decline>Decline</button>
                        </form>
                    @endunless
                </section>

                @if ($child)
                    <section class="memo-glass-card memo-child-profile" id="daily-check-in">
                        <details>
                            <summary>How did you do today?</summary>
                            <form data-child-rating data-child="{{ $child->id }}" data-today="{{ $today->toDateString() }}">
                                <fieldset class="child-ratings">
                                    <legend class="child-sr">Choose a rating</legend>
                                    @foreach (['awesome' => 'Awesome', 'good' => 'Good', 'practice' => 'Needs Practice'] as $value => $label)
                                        <label><input type="radio" name="rating" value="{{ $value }}" required><span>{{ $label }}</span></label>
                                    @endforeach
                                </fieldset>
                                <button class="memo-child-action" type="submit" disabled>Save Check-in</button>
                                <p class="child-rating-status" role="status"></p>
                            </form>
                        </details>
                    </section>
                @endif
            </div>
            <div class="memo-dashboard-column">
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
