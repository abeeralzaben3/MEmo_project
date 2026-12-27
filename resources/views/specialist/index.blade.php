@php
    $scope = new \App\Support\SpecialistScope($account);
    $now = now();
    $todaySessions = $scope->sessions()->where('status', 'confirmed')
        ->whereBetween('scheduled_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
        ->with('child.user:id,full_name')->orderBy('scheduled_at')->get();
    $liveSession = $todaySessions->first(fn ($item) => $item->scheduled_at->lte($now)
        && $item->scheduled_at->copy()->addMinutes($item->duration_minutes)->gt($now));
    $childBadgeCount = $linkedCount ?? $scope->children()->count();
    $aiDraftCounts = \Illuminate\Support\Facades\Schema::hasTable('progress_reports')
        ? $scope->reports()
            ->where('source', 'ai')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
        : null;
    $navigation = [
        'dashboard' => ['Dashboard', 'grid'],
        'children' => ['My Children', 'users'],
        'link-requests' => ['Link Requests', 'workspace'],
        'library' => ['Activity Library', 'book'],
        'sessions' => ['Sessions', 'video'],
        'messages' => ['Messages', 'message'],
        'profile' => ['My Profile', 'user'],
    ];
    $activeScreen = match ($screen) {
        'child' => request()->query('tab') === 'progress' ? 'reports' : 'children',
        'room' => 'sessions',
        default => $screen,
    };
    $title = match ($screen) {
        'child' => $child->user->full_name,
        'reports' => 'Reports',
        'room' => 'Session Room',
        default => $navigation[$screen][0],
    };
@endphp

@extends('specialist.layout')

@section('content')
    @include('specialist.' . $screen)
@endsection
