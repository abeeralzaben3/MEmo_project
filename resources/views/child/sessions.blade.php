@extends('child.layout')
@section('title', 'My Sessions')
@section('body-class', 'child-home memo-child-dashboard')
@section('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&amp;family=Nunito:wght@400;600;700;800&amp;display=swap">
    @foreach (['child-home','child-dashboard','child-tasks','child-sessions'] as $style)
        <link rel="stylesheet" href="{{ asset("css/$style.css") }}">
    @endforeach
    <script defer src="{{ asset('js/child-sessions.js') }}"></script>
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
        <div><h1>My Sessions</h1><p>Let's learn something new together!</p></div>
    </header>
    @if (session('roomClosed'))
        <p role="status">This session is no longer open. You’re still signed in as a parent.</p>
    @endif
    @if ($familyMode && $child && !$next?->parentCanJoin())
        <form class="session-line" action="{{ route('family.child-access', $child) }}" method="post">
            @csrf
            <label><input required type="checkbox" name="handoff" value="1"> Sign me out and let {{ $child->user->full_name }} participate and rate sessions. I’ll sign in again to return.</label>
            <button class="memo-child-action">Switch to child</button>
        </form>
    @endif
    <div class="session-pair">
        <section class="memo-glass-card session-next">
            <h2>Next Session</h2>
            <img class="session-art" src="{{ asset('images/how-session.png') }}" alt="">
            @if ($next)
                @include('child.session-info', ['item' => $next, 'featured' => true])
            @else
                <h3>No upcoming sessions</h3><p>Your next confirmed session will appear here.</p>
            @endif
        </section>
    </div>
    <section class="memo-glass-card session-schedule" id="schedule">
        <div class="session-line"><h2>My Schedule</h2>
            <a class="memo-child-action" href="{{ route('child.sessions', $filters) }}#schedule">Today</a>
        </div>
        @include('child.week-calendar', ['calendarRoute' => 'child.sessions', 'calendarLabel' => 'Session calendar',
            'calendarEvents' => $byDay->map(fn ($items) => ['sessions' => $items->count()])])
        <h3>{{ $date->format('l, F j, Y') }} · Amman</h3>
        <p role="status" data-calendar-status></p>
        @forelse ($byDay->get($date->toDateString(), collect()) as $item)
            @include('child.session-info', ['featured' => false, 'history' => false])
        @empty
            <p>No sessions on this day.</p>
        @endforelse
    </section>
    <section class="memo-glass-card session-history" id="previous">
        <h2>Previous Sessions</h2>
        @forelse ($previous as $item)
            @include('child.session-info', ['featured' => false, 'history' => true])
        @empty
            <p>Your past sessions will appear here.</p>
        @endforelse
        <div class="session-line">
            @if ($previous->previousPageUrl())<a href="{{ $previous->previousPageUrl() }}#previous">Newer sessions</a>@endif
            @if ($previous->nextPageUrl())<a href="{{ $previous->nextPageUrl() }}#previous">Older sessions</a>@endif
        </div>
    </section>
</main>
@endsection
