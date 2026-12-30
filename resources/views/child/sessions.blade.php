@extends('child.layout')
@section('title', 'My Sessions')
@section('body-class', 'child-home memo-child-dashboard')
@section('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&amp;family=Nunito:wght@400;600;700;800&amp;display=swap">
    @foreach (['child-home','child-dashboard','child-tasks','child-sessions'] as $style)
        <link rel="stylesheet" href="{{ asset("css/$style.css") }}?v={{ filemtime(public_path("css/$style.css")) }}">
    @endforeach
    <script defer src="{{ asset('js/child-sessions.js') }}?v={{ filemtime(public_path('js/child-sessions.js')) }}"></script>
@endsection
@section('content')
@include('child.navbar')
@php
    $filters = $familyMode && $child ? ['child' => $child->id] : [];
    $zone = App\Models\Session::DISPLAY_TIMEZONE;
@endphp
<main class="memo-dashboard session-page">
    <header class="memo-journal-heading">
        <img src="{{ asset('images/child-fluent/video.png') }}" alt="" width="50" height="50">
        <div><h1>My Sessions</h1><p>Choose a day to see your sessions.</p></div>
        @unless ($familyMode)
            <button class="session-call-toggle" type="button" data-enable-call-sound hidden aria-pressed="false" aria-label="Call sound">
                @include('specialist.icon', ['icon'=>'bell'])
                <span>Call sound off</span>
            </button>
        @endunless
        <a class="history-shortcut" href="#previous"><img src="{{ asset('images/child-fluent/star.png') }}" width="28" height="28" alt="">My ratings</a>
    </header>
    @if (session('roomClosed'))
        <p role="status">This session is no longer open. You’re still signed in as a parent.</p>
    @endif
    @if ($familyMode && $child && !$next?->parentCanJoin())
        <form data-session-handoff class="session-line" action="{{ route('family.child-access', $child) }}" method="post">
            @csrf
            <label><input required type="checkbox" name="handoff" value="1"> Sign me out and let {{ $child->user->full_name }} participate and rate sessions. I’ll sign in again to return.</label>
            <button class="memo-child-action">Switch to child</button>
        </form>
    @endif

    <div class="session-pair">
    <section class="memo-glass-card session-schedule" id="schedule"
            @if ($next)
                data-refresh-at="{{ ($next->parentCanJoin() ? $next->scheduled_at->copy()->addMinutes($next->duration_minutes) : $next->scheduled_at->copy()->subMinutes(5))->getTimestamp() }}"
                data-server-time="{{ now()->getTimestamp() }}"
            @endif>
        <div class="session-line"><h2><img src="{{ asset('images/child-fluent/clipboard.png') }}" alt="">My Schedule</h2>
            <a class="memo-child-action" href="{{ route('child.sessions', $filters) }}#schedule">Today</a>
        </div>
        @include('child.week-calendar', ['calendarRoute' => 'child.sessions', 'calendarLabel' => 'Session calendar',
            'calendarEvents' => $byDay->map(fn ($items) => ['sessions' => $items->whereIn('status', ['confirmed', 'completed'])->count()])])
        <h3>{{ $date->format('l, F j, Y') }} · Amman</h3>
        <p role="status" data-calendar-status></p>
        @forelse ($byDay->get($date->toDateString(), collect()) as $item)
            @include('child.session-info', ['featured' => false, 'history' => false])
        @empty
            <p class="session-empty">No sessions on this day. Choose a day with a video camera.</p>
        @endforelse
    </section>
    <section class="memo-glass-card session-history" id="previous">
        <h2><img src="{{ asset('images/child-fluent/medal.png') }}" alt="">Previous Sessions</h2>
        @forelse ($previous as $item)
            @include('child.session-info', ['featured' => false, 'history' => true])
        @empty
            <p class="session-empty">After a session, come back here to rate it and see your specialist’s feedback.</p>
        @endforelse
        <div class="session-line">
            @if ($previous->previousPageUrl())<a href="{{ $previous->previousPageUrl() }}#previous">Newer sessions</a>@endif
            @if ($previous->nextPageUrl())<a href="{{ $previous->nextPageUrl() }}#previous">Older sessions</a>@endif
        </div>
    </section>
    </div>
</main>
@endsection
