<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | Memo</title>
    <link rel="stylesheet" href="{{ asset('css/memo-theme.css') }}">
    @yield('head')
    @include('child.navbar-assets')
    <link rel="stylesheet" href="{{ asset('css/child-portal.css') }}?v={{ filemtime(public_path('css/child-portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/card-feedback.css') }}?v={{ filemtime(public_path('css/card-feedback.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-scene.css') }}?v={{ filemtime(public_path('css/memo-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-guide.css') }}?v={{ filemtime(public_path('css/memo-guide.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-sky.css') }}?v={{ filemtime(public_path('css/memo-sky.css')) }}">
</head>
<body class="memo-child-portal @yield('body-class')">
    @include('memo-sky')
    @if (auth()->user()?->role === 'child' && !request()->routeIs('child.session-room'))
        @if (session('sessionInviteExpired'))
            <p role="status">This call is no longer available.</p>
        @endif
        <dialog class="child-call" data-incoming-call="{{ route('child.sessions.incoming') }}"
                data-account="{{ auth()->id() }}" aria-labelledby="call-heading" aria-describedby="call-name">
            <img src="{{ asset('images/child-fluent/video.png') }}" width="76" height="76" alt="">
            <h2 id="call-heading">Incoming video call</h2>
            <p id="call-name" data-call-caller></p>
            <form method="post">
                @csrf
                <button type="button" data-dismiss-call>Dismiss</button>
                <button type="submit" disabled>Accept &amp; join</button>
            </form>
        </dialog>
        <script src="{{ asset('js/child-incoming-call.js') }}?v={{ filemtime(public_path('js/child-incoming-call.js')) }}" defer></script>
    @endif
    @yield('content')
    @include('child.guide')
    <script src="{{ asset('js/session-handoff.js') }}?v={{ filemtime(public_path('js/session-handoff.js')) }}" defer></script>
</body>
</html>
