@extends('admin.layout')
@section('content')
<div class="memo-specialist">
<main class="sp-main">
    <h1>Activity Requests</h1>
    <p>Publish activities requested by specialists to the selected child's tasks.</p>
    @forelse ($assignments as $assignment)
        <article class="sp-card sp-card-pad">
            <h2>{{ $assignment['external_activity']['title'] ?? $assignment['activity']['title'] ?? 'Activity' }}</h2>
            <p><strong>Child:</strong> {{ $assignment['child']['name'] }}</p>
            <p><strong>Requested by:</strong> {{ $assignment['specialist']['name'] }}</p>
            <a class="sp-button" href="{{ route('admin.assignment-review.show', $assignment['id']) }}">Review Request</a>
        </article>
    @empty <p class="sp-empty">No assignments are waiting for review.</p>@endforelse
    @include('specialist.pagination', ['items' => $assignments])
</main>
</div>
@endsection
