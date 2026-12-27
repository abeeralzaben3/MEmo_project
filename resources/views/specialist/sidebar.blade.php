@php
    $groups = [
        'Overview' => ['dashboard'],
        'Management' => ['children', $isSpecialist ? 'link-requests' : 'specialists'],
        'Learning' => [$isSpecialist ? 'library' : 'tasks', 'reports'],
        'Communication' => ['sessions', 'messages'],
        'Account' => ['profile'],
    ];
@endphp
<aside class="admin-sidebar" id="sp-sidebar">
    <div class="admin-sidebar-body">
        <a class="admin-brand" href="{{ $homeUrl }}" aria-label="Memo workspace">
            <span class="memo-mark">m<span>.</span></span> MEMO <small>{{ strtoupper($roleLabel) }}</small>
        </a>
        <div class="admin-identity">
            <span class="admin-initial">{{ mb_strtoupper(mb_substr($account->full_name, 0, 1)) }}</span>
            <div><strong>{{ $account->full_name }}</strong><small>{{ $roleLabel }}</small></div>
        </div>
        <nav aria-label="{{ $roleLabel }} navigation">
            @foreach ($groups as $heading => $keys)
                <section>
                    <h2>{{ $heading }}</h2>
                    @foreach ($keys as $key)
                        @php([$label, $symbol, $url, $count] = $workspaceNav[$key])
                        <a class="admin-nav-link" href="{{ $url }}" @if ($activeScreen === $key) aria-current="page" @endif>
                            @include('specialist.icon', ['icon' => $symbol])
                            {{ $label }}
                            @if ($count !== null)
                                <span class="sp-badge memo-nav-count{{ $count === 'LIVE' ? ' sp-live-badge' : '' }}">{{ $count }}</span>
                            @endif
                        </a>
                    @endforeach
                </section>
            @endforeach
        </nav>
        <form class="admin-sidebar-footer" method="post" action="{{ route('logout') }}" data-workspace-logout data-redirect="{{ route('landing') }}">
            @csrf
            <button class="admin-nav-link admin-logout" type="submit">@include('specialist.icon', ['icon'=>'logout']) Logout</button>
            <p role="status"></p>
        </form>
    </div>
</aside>
<button type="button" class="specialist-backdrop" tabindex="-1" aria-label="Close navigation"></button>
