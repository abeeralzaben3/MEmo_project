@php
    $pages = ['dashboard'=>'Dashboard', 'accounts'=>'Accounts', 'specialists'=>'Specialists', 'children'=>'Children',
        'assignment-review'=>'Activity Requests', 'subscriptions'=>'Subscriptions'];
    $account = auth()->user();
    $current = request()->routeIs('admin.assignment-review.*') ? 'admin.assignment-review' : request()->route()->getName();
    $review = in_array($current, ['admin.assignment-review', 'admin.specialist-profile-requests', 'admin.specialist-link-requests'], true);
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pages[substr($current,6)] ?? ($account ? 'My Profile' : 'Sign in') }} | Memo</title>
    @if($review)
        <link rel="stylesheet" href="{{ asset('css/specialist.css') }}">
        <script defer src="{{ asset('js/specialist.js') }}"></script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-header.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-sizing.css') }}?v={{ filemtime(public_path('css/admin-sizing.css')) }}">
    <script defer src="{{ asset('js/admin.js') }}"></script>
    @if (request()->routeIs('admin.dashboard'))
        @vite('resources/js/admin/DashboardPage.jsx')
    @endif
    <link rel="stylesheet" href="{{ asset('css/card-feedback.css') }}?v={{ filemtime(public_path('css/card-feedback.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-workspace.css') }}?v={{ filemtime(public_path('css/admin-workspace.css')) }}">
</head>
<body data-login="{{ route('admin.login', [], false) }}">
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}"><span class="memo-admin-mark">m.</span> MEMO <small>ADMIN</small></a>
        <div class="memo-admin-person">
            <span class="memo-admin-initial">{{ mb_substr($account->full_name, 0, 1) }}</span>
            <span><strong>{{ $account->full_name }}</strong><small>Platform administrator</small></span>
        </div>
        <nav aria-label="Administration">
            @foreach(['Overview'=>['dashboard'], 'Management'=>['accounts','specialists','children'], 'Operations'=>['assignment-review','subscriptions']] as $group=>$keys)
                <div class="memo-admin-nav-group">
                <span class="memo-admin-nav-label">{{ $group }}</span>
                @foreach($keys as $key)
                    <a class="admin-nav-link" href="{{ route('admin.'.$key) }}" @if($current==='admin.'.$key) aria-current="page" @endif>
                        <span class="memo-admin-nav-icon" aria-hidden="true">{{ ['dashboard'=>'▦','accounts'=>'♙','specialists'=>'◇','children'=>'♧','assignment-review'=>'☑','subscriptions'=>'▤'][$key] }}</span>
                        {{ $pages[$key] }}
                    </a>
                @endforeach
                </div>
            @endforeach
        </nav>
        <form class="memo-admin-logout" data-session="logout" action="{{ route('logout', [], false) }}" method="post" data-next="{{ route('admin.login', [], false) }}">
            @csrf
            <button>Log out</button><span role="alert"></span>
        </form>
    </aside>
    <div class="admin-workspace">
        <header class="admin-header admin-header-content">
            <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}">Administration</a><span aria-hidden="true">/</span>
                <span aria-current="page">{{ $pages[substr($current, 6)] ?? 'My Profile' }}</span>
            </nav>
            <div class="admin-header-actions">
                <details class="admin-notifications" data-notifications="{{ route('api.admin.notifications.index', [], false) }}">
                    <summary class="notification-trigger" aria-label="Notifications">
                        <span class="notification-bell" aria-hidden="true"></span><span class="notification-count" aria-hidden="true" hidden></span>
                    </summary>
                    <section class="notification-panel" aria-label="Notifications">
                        <h2>Notifications</h2><p role="status"></p><ul></ul>
                    </section>
                </details>
            <details id="user-menu">
                <summary><span class="avatar">{{ mb_substr($account->full_name,0,1) }}</span>{{ $account->full_name }} ▾</summary>
                <div class="menu">
                    <a href="{{ route('admin.profile') }}">My Profile</a>
                </div>
            </details>
            </div>
        </header>
        <div class="admin-content">@yield('content')</div>
    </div>
</div>
</body>
</html>
