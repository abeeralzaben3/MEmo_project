@php
    $account = auth()->user();
    $roleLabel = 'Parent';
    $childParam = isset($selected) ? ['child' => $selected->id] : [];
    $homeUrl = route('family.conversations', $childParam);
    $childCount = isset($children)
        ? ($children instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $children->total() : $children->count())
        : null;
    $workspaceNav = [
        'dashboard' => ['Parent Dashboard', 'grid', $homeUrl, null],
        'children' => ['My Children', 'users', route('family.conversations', ['view' => 'children']), $childCount],
        'specialists' => ['Specialists', 'workspace', route('family.specialists', $childParam), null],
        'tasks' => ['Tasks & Progress', 'clipboard', route('family.conversations', ['view' => 'tasks'] + $childParam), null],
        'reports' => ['Progress Reports', 'report', route('family.conversations', ['view' => 'reports'] + $childParam), null],
        'sessions' => ['Sessions', 'video', route('family.conversations', ['view' => 'sessions'] + $childParam), null],
        'messages' => ['Messages', 'message', route('family.conversations', ['view' => 'messages']), null],
        'profile' => ['My Profile', 'user', route('family.conversations', ['view' => 'profile']), null],
    ];
    $familyNotifications = $account->memoNotifications()->latest()->orderByDesc('id');
    $familyUnread = (clone $familyNotifications)->where('is_read', false)->count();
    $familyNotices = $familyNotifications->limit(10)->get();
@endphp
@extends('workspace')

@push('workspace-assets')
    <link rel="stylesheet" href="{{ asset('css/family-workspace.css') }}">
    <script defer src="{{ asset('js/family-workspace.js') }}"></script>
@endpush
