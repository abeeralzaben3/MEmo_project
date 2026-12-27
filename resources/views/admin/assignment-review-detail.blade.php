@extends('admin.layout')

@section('content')
@vite('resources/js/learning-cards.js')
<div class="memo-specialist">
    <main class="sp-main">
        <a class="sp-button" href="{{ route('admin.assignment-review') }}">Back to Activity Requests</a>
        <h1>Activity Request</h1>

        <article class="sp-card sp-card-pad">
            <p><strong>Child:</strong> {{ $assignment['child']['name'] }}</p>
            <p><strong>Requested by:</strong> {{ $assignment['specialist']['name'] }}</p>
            @if ($assignment['due_date'])
                <p><strong>Due date:</strong> {{ $assignment['due_date'] }}</p>
            @endif
            <div data-learning-grid>
                <x-learning.card card-id="admin-activity-preview" :activity="\App\Support\LearningCard::make($assignment['external_activity']['title'] ?? $assignment['activity']['title'] ?? 'Activity', $assignment['external_activity']['type'] ?? 'activity', $assignment['level']['difficulty'] ?? null, $assignment['external_activity']['description'] ?? $assignment['activity']['description'] ?? null, $assignment['goal'], $assignment['instructions'], cover: $assignment['external_activity']['cover'] ?? null)">
                    @if (\App\Support\ActivityDestination::isAllowed($assignment['external_activity']['url'] ?? null))
                        <a class="sp-button" href="{{ $assignment['external_activity']['url'] }}" target="_blank" rel="noopener noreferrer">Open Activity ↗</a>
                    @endif
                </x-learning.card>
            </div>

            @if (session('assignment_published'))
                <p role="status">{{ session('assignment_published') }}</p>
            @endif
            @error('publish')
                <p role="alert">{{ $message }}</p>
            @enderror

            @if ($assignment['status'] === 'pending_review')
                <form method="post" action="{{ route('admin.assignment-review.publish', $assignment['id']) }}">
                    @csrf
                    <button class="sp-button sp-primary" type="submit">Approve &amp; Publish</button>
                </form>
            @elseif ($assignment['published_at'] && !session('assignment_published'))
                <p>Published to the child’s tasks.</p>
            @endif
        </article>
    </main>
</div>
@endsection
