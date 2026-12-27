@php
    $roleLabel = 'Specialist';
    $homeUrl = route('specialist.dashboard');
    $workspaceNav = [];
    $navigation = array_slice($navigation, 0, -1, true) + ['reports' => ['Reports', 'report']] + array_slice($navigation, -1, null, true);
    foreach ($navigation as $key => [$label, $symbol]) {
        $workspaceNav[$key] = [$label, $symbol, route('specialist.dashboard', ['screen' => $key]), match ($key) {
            'children' => $childBadgeCount,
            'link-requests' => \Illuminate\Support\Facades\Schema::hasTable('specialist_link_requests')
                ? (\App\Models\SpecialistLinkRequest::where('specialist_id',$scope->id)->where('status','pending')->count() ?: null)
                : null,
            'sessions' => $liveSession ? 'LIVE' : ($todaySessions->count() ?: null),
            'reports' => $aiDraftCounts?->get('draft'),
            default => null,
        }];
    }
@endphp
@extends('workspace')

@push('workspace-assets')
    <link rel="stylesheet" href="{{ asset('css/specialist-workspace.css') }}">
    @if (in_array($activeScreen, ['messages', 'sessions'], true))
        @vite('resources/js/memo-realtime.js')
    @endif
    <script src="{{ asset('js/specialist.js') }}?v={{ filemtime(public_path('js/specialist.js')) }}" defer></script>
@endpush
