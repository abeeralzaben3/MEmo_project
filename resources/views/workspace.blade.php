@php
    $isSpecialist = $roleLabel === 'Specialist';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Memo</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-header.css') }}">
    <link rel="stylesheet" href="{{ asset('css/specialist.css') }}">
    <link rel="stylesheet" href="{{ asset('css/memo-theme.css') }}">
    <script src="{{ asset('js/memo-theme.js') }}?v={{ filemtime(public_path('js/memo-theme.js')) }}" defer></script>
    @stack('workspace-assets')
    <link rel="stylesheet" href="{{ asset('css/workspace-admin-parity.css') }}">
    <link rel="stylesheet" href="{{ asset('css/card-feedback.css') }}?v={{ filemtime(public_path('css/card-feedback.css')) }}">
    @if ($activeScreen === 'dashboard')
        <link rel="stylesheet" href="{{ asset('css/memo-scene.css') }}">
        <link rel="stylesheet" href="{{ asset('css/overview.css') }}?v={{ filemtime(public_path('css/overview.css')) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/specialist-shell.css') }}?v={{ filemtime(public_path('css/specialist-shell.css')) }}">
</head>
<body id="{{ $isSpecialist ? 'specialist-shell' : 'family-shell' }}" class="memo-specialist memo-workspace admin-reference {{ $isSpecialist ? 'memo-specialist-space' : 'memo-family-space' }}{{ $activeScreen === 'dashboard' ? ' memo-dashboard-page' : '' }}">
    <a class="sp-skip" href="#sp-main">Skip to content</a>
    <div class="admin-layout">
    @include('specialist.sidebar')
    <div class="sp-work-area admin-workspace">
        <header class="sp-topbar admin-header admin-header-content">
            <button type="button" class="specialist-toggle" data-nav-toggle aria-controls="sp-sidebar" aria-expanded="false" aria-label="Toggle navigation">@include('specialist.icon', ['icon'=>'menu'])</button>
            @if ($isSpecialist)
                <nav class="memo-page-title sp-breadcrumb admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ $homeUrl }}">Specialist Workspace</a><span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span>
                </nav>
                <div class="sp-workspace-search" data-specialist-search>
                    <label class="sp-search-field">
                        @include('specialist.icon', ['icon' => 'search', 'iconClass' => 'sp-search-icon'])
                        <input type="search" aria-label="Search Specialist pages" aria-controls="sp-search-results" aria-keyshortcuts="Meta+K Control+K" data-specialist-search-input placeholder="Search" autocomplete="off">
                        <kbd aria-hidden="true">Ctrl K</kbd>
                    </label>
                    <div class="sp-menu-panel" id="sp-search-results" hidden>
                        @foreach ($workspaceNav as [$label, $symbol, $url])
                            <a href="{{ $url }}">{{ $label }}</a>
                        @endforeach
                        <p data-specialist-search-empty hidden>No matching pages.</p>
                    </div>
                </div>
            @else
            <nav class="memo-page-title sp-breadcrumb admin-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('family.space') }}">Family Space</a><span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span>
            </nav>
            <div class="family-global-search sp-workspace-search" data-family-global-search>
                <label class="family-search-field sp-search-field">
                    @include('specialist.icon', ['icon' => 'search'])
                    <input type="search" aria-label="Search family workspace" aria-controls="family-search-results" aria-keyshortcuts="Control+K Meta+K" data-family-search-input placeholder="Search" autocomplete="off">
                    <kbd aria-hidden="true">Ctrl K</kbd>
                </label>
                <div class="sp-menu-panel" id="family-search-results" hidden>
                    @foreach ($workspaceNav as [$label, $symbol, $url])
                        <a href="{{ $url }}" data-search-result>{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('family.specialists', $childParam ?? []) }}" data-search-specialists hidden>Search the specialist directory</a>
                </div>
            </div>
            @if (isset($children) && $children->isNotEmpty())
                <details class="sp-menu family-context" data-menu>
                    <summary class="sp-button" aria-label="Choose active child">
                        @include('specialist.icon', ['icon' => 'user']) <span>{{ $selected?->user->full_name ?? 'Choose child' }}</span>
                    </summary>
                    <div class="sp-menu-panel">
                        @foreach ($children as $contextChild)
                            @php
                                $contextParams = $activeScreen === 'specialists'
                                    ? request()->only('q', 'specialty')
                                    : ['view' => $activeScreen];
                            @endphp
                            <a href="{{ route($activeScreen === 'specialists' ? 'family.specialists' : 'family.conversations', $contextParams + ['child' => $contextChild->id]) }}" @if ($selected?->id === $contextChild->id) aria-current="true" @endif>
                                {{ $contextChild->user->full_name }} · Age {{ $contextChild->date_of_birth->age }}
                            </a>
                        @endforeach
                    </div>
                </details>
            @endif
            @endif
            <div class="sp-top-actions admin-header-actions">
                @if ($isSpecialist)
                    <details class="sp-menu" data-menu>
                        <summary class="notification-trigger" aria-label="Notifications" data-notification-button>
                            @include('specialist.icon', ['icon' => 'bell'])<span class="sp-count" data-unread hidden>0</span>
                        </summary>
                        <div class="sp-menu-panel">
                            <h2>Notifications</h2>
                            <div data-notifications data-endpoint="{{ route('api.specialist.notifications.index') }}" aria-live="polite"></div>
                        </div>
                    </details>
                @else
                    <details class="sp-menu" data-menu>
                        <summary class="notification-trigger" aria-label="Notifications, {{ $familyUnread }} unread">
                            @include('specialist.icon', ['icon' => 'bell'])
                            @if ($familyUnread)<span class="sp-count">{{ $familyUnread }}</span>@endif
                        </summary>
                        <div class="sp-menu-panel">
                            <h2>Notifications</h2>
                            @forelse ($familyNotices as $notice)
                                <div class="sp-list-row">
                                    <div><strong>{{ $notice->title }}</strong><p>{{ $notice->message }}</p></div>
                                    @if (preg_match('/^report\.published:(\d+)$/', $notice->type, $reportNotice))
                                        <a href="{{ route('family.progress-reports', ['child' => $reportNotice[1]]) }}">View Reports</a>
                                    @elseif (preg_match('/^task\.published:(\d+)$/', $notice->type, $taskNotice))
                                        <a href="{{ route('family.conversations', ['view' => 'tasks', 'child' => $taskNotice[1]]) }}">View Tasks</a>
                                    @elseif (preg_match('/^specialist\.link\.reviewed:(\d+)$/', $notice->type, $linkNotice))
                                        <a href="{{ route('family.specialists', ['child' => $linkNotice[1]]) }}">View Specialists</a>
                                    @elseif (preg_match('/^session\.booking\.reviewed:(\d+)$/', $notice->type, $sessionNotice))
                                        <a href="{{ route('family.conversations', ['view' => 'sessions', 'child' => $sessionNotice[1]]) }}">View Sessions</a>
                                    @endif
                                </div>
                            @empty
                                <p>No notifications yet.</p>
                            @endforelse
                        </div>
                    </details>
                @endif
                <details class="sp-menu" data-menu>
                        <summary aria-label="Display settings">@include('specialist.icon', ['icon'=>'settings'])</summary>
                        <div class="sp-menu-panel"><strong>Display settings</strong>
                            <label><input type="checkbox" data-compact-nav> Compact navigation</label>
                        </div>
                    </details>
                <details class="sp-menu" data-menu>
                    <summary class="workspace-account-trigger" aria-label="{{ $account->full_name }} account menu">
                        <span class="avatar" aria-hidden="true">{{ mb_substr($account->full_name, 0, 1) }}</span>
                        <span class="workspace-account-name">{{ $account->full_name }}</span><span aria-hidden="true">▾</span>
                    </summary>
                    <div class="sp-menu-panel">
                        <strong>{{ $account->full_name }}</strong>
                        <a href="{{ $isSpecialist ? route('specialist.dashboard', ['screen' => 'profile']) : route('family.conversations', ['view' => 'profile']) }}">My Profile</a>
                    </div>
                </details>
            </div>
        </header>
        <div class="admin-content">
            <main id="sp-main" class="sp-main" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>
    </div>
</body>
</html>
