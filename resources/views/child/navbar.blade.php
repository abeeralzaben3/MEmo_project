@php
    $childContext = $familyMode && $child ? ['child' => $child->id] : [];
    $homeUrl = route('child.home', $childContext);
    $tabs = [
        ['home', 'Dashboard', $homeUrl, request()->routeIs('child.home')],
        ['clipboard', 'My Tasks', route('child.tasks', $childContext), request()->routeIs('child.tasks', 'child.tasks.*')],
        ['book', 'Learning', route('child.learning', $childContext), request()->routeIs('child.learning')],
        ['chart', 'Progress', route('child.progress', $childContext), request()->routeIs('child.progress')],
        ['video', 'Sessions', route('child.sessions', $childContext), request()->routeIs('child.sessions', 'child.session-room')],
    ];
@endphp
<header class="memo-navbar child-navbar" data-navbar>
    <a class="child-navbar-brand" href="{{ $homeUrl }}" aria-label="Memo home">memo<span aria-hidden="true">.</span></a>
    <button class="memo-nav-pill memo-nav-toggle" type="button" data-nav-toggle aria-controls="child-navbar-links" aria-expanded="false" hidden>Menu</button>
    <nav id="child-navbar-links" class="memo-navbar-links" aria-label="Child Space">
        <ul>
            @foreach ($tabs as [$icon, $label, $url, $active])
                <li>
                    <a class="memo-nav-pill" data-memo-place="{{ $icon }}" href="{{ $url }}" @if ($active) aria-current="page" @endif>
                        @include('child.nav-icon', ['symbol' => $icon])
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    <div class="child-navbar-account">
        <details class="child-navbar-dropdown" data-child-notifications="{{ route('child.notifications', $childContext) }}"
                 data-notification-read="{{ route('child.notifications.read', ['notification' => 0] + $childContext) }}" data-csrf="{{ csrf_token() }}">
            <summary class="memo-nav-pill child-navbar-alert" aria-label="Notifications" data-session-alert>
                @include('child.nav-icon', ['symbol' => 'bell'])
                <span class="child-navbar-alert-dot" data-session-alert-dot aria-hidden="true" @if (empty($liveSession)) hidden @endif></span>
                <span class="child-navbar-count" data-notification-count aria-hidden="true" hidden></span>
            </summary>
            <div class="child-navbar-panel">
                <strong>Notifications</strong>
                <a href="{{ $homeUrl }}#child-session" data-session-alert-link>Session alerts</a>
                <p data-notifications-status role="status"></p>
                <ul data-notifications-list></ul>
            </div>
        </details>
        @if ($child)
            <details class="child-navbar-dropdown child-account">
                <summary class="memo-nav-pill child-navbar-identity" aria-label="{{ $child->user->full_name }} profile">
                    @include('child.portrait')
                    @include('child.nav-icon', ['symbol' => 'caret'])
                </summary>
                <div class="child-navbar-panel profile-popup" id="child-profile">
                    <div class="profile-heading">
                        @include('child.portrait')
                        <div><small>My profile</small><strong><bdi>{{ $child->user->full_name }}</bdi></strong></div>
                    </div>
                    <dl>
                        @if ($child->date_of_birth)
                            <div><dt>Age</dt><dd>{{ $child->date_of_birth->age }}</dd></div>
                        @endif
                        <div><dt>Stars collected</dt><dd>{{ $stars ?? App\Models\Reward::where('child_id', $child->id)->where('type', 'star')->count() }}</dd></div>
                    </dl>
                    @if ($familyMode)
                        <a href="{{ route('family.conversations', $childContext) }}">Back to Parent</a>
                        <a href="{{ route('family.space') }}">Family Space</a>
                    @endif
                    <form method="post" action="{{ route('logout') }}" data-child-logout data-redirect="{{ route('landing') }}">
                        @csrf
                        <button type="submit">@include('child.nav-icon', ['symbol' => 'power']) Sign out</button>
                        <p role="status"></p>
                    </form>
                </div>
            </details>
        @endif
    </div>
</header>
