<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Family Space | Memo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@500;600;700;800&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/family-space.css') }}?v={{ filemtime(public_path('css/family-space.css')) }}">
    <script src="{{ asset('js/memo-theme.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/memo-sky.css') }}?v={{ filemtime(public_path('css/memo-sky.css')) }}">
</head>
<body class="memo-workspace family-space">
    @include('memo-sky')
    <header class="family-top">
        <a class="memo-brand" href="{{ route('landing') }}" aria-label="Memo home">Memo<span aria-hidden="true">.</span></a>
        <form method="post" action="{{ route('logout') }}" data-workspace-logout data-redirect="{{ route('landing') }}">
            @csrf
            <button type="submit">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 3v9M6.5 6.5a8.5 8.5 0 1 0 11 0"/>
                </svg>
                Sign out
            </button>
            <p role="status"></p>
        </form>
    </header>
    <main>
        <div class="family-label"><span aria-hidden="true">✦</span> Family Space</div>
        <h1>Welcome, <bdi>{{ $account->full_name }}</bdi>!</h1>
        <p>Choose your space to continue</p>
        <div class="spaces">
            <a class="card" href="{{ route('family.conversations') }}">
                <svg viewBox="813 195 350 350" aria-hidden="true"><image href="{{ asset('images/memo-hero.png') }}" width="1365" height="720"/></svg>
                <h2>Parent Space</h2>
                <p>Follow progress, manage tasks and talk to specialists.</p>
                <span>Open dashboard</span>
            </a>
            <section class="card child">
                <svg viewBox="499 201 350 350" aria-hidden="true"><image href="{{ asset('images/memo-hero.png') }}" width="1365" height="720"/></svg>
                <h2>Child Space</h2>
                <p>{{ $children->isEmpty() ? 'Add a child profile to get started.' : 'Switch to a child account to play and join sessions. Sign in again to return as a parent.' }}</p>
                @if ($children->count() > 1)
                    <button type="button" aria-haspopup="dialog" aria-controls="profiles" id="choose-child">Choose a child</button>
                @elseif ($children->isNotEmpty())
                    <form data-session-handoff method="post" action="{{ route('family.child-access', $children->first()) }}">
                        @csrf
                        <input type="hidden" name="destination" value="home">
                        <button type="submit" name="handoff" value="1">Switch to <bdi>{{ $children->first()->user->full_name }}</bdi></button>
                    </form>
                @else
                    <a href="{{ route('child.home') }}">Set up Child Space</a>
                @endif
            </section>
        </div>
    </main>
    @if ($children->count() > 1)
        <dialog id="profiles" aria-labelledby="picker-title">
            <form method="dialog"><button aria-label="Close">×</button></form>
            <h2 id="picker-title">Choose a child</h2>
            <p>Switching signs you out of Parent Space.</p>
            @foreach ($children as $child)
                <form data-session-handoff method="post" action="{{ route('family.child-access', $child) }}">
                    @csrf
                    <input type="hidden" name="destination" value="home">
                    <button class="profile" type="submit" name="handoff" value="1">
                        <span aria-hidden="true">{{ mb_substr($child->user->full_name, 0, 1) }}</span>
                        <bdi>{{ $child->user->full_name }}</bdi>
                    </button>
                </form>
            @endforeach
        </dialog>
        <script>
            document.getElementById('choose-child').addEventListener('click', () => {
                document.getElementById('profiles').showModal();
            });
        </script>
    @endif
    <script src="{{ asset('js/session-handoff.js') }}?v={{ filemtime(public_path('js/session-handoff.js')) }}" defer></script>
</body>
</html>
