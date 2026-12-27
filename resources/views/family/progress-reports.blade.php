@php
    $activeScreen = 'reports';
    $title = 'Progress Reports';
@endphp
@extends('family.layout')

@section('content')
    <a href="{{ route('family.conversations', ['view' => 'reports', 'child' => $childId]) }}">← All Reports</a>
    <h1>Progress Reports</h1>
    @forelse ($reports as $report)
        <article class="sp-card sp-card-pad"><span class="sp-badge sp-good">Published</span> <span class="sp-badge">{{ $report->source === 'ai' ? 'AI-assisted' : 'Specialist' }}</span>
            <h2>{{ $report->period_start->format('M j, Y') }} – {{ $report->period_end->format('M j, Y') }}</h2>
            <dl class="sp-details">@foreach ($report->content as $field => $value)<div><dt>{{ str($field)->headline() }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
            @foreach ($report->evidence ?? [] as $metric)
                @php($attempt = $attempts->get($metric['result_id'] ?? null))
                @if ($attempt?->assistance && $attempt->planActivity?->goal?->learning_plan_id == $report->learning_plan_id)
                    <p>{{ $attempt->activity?->title ?? $attempt->planActivity->external_title }} · {{ $attempt->score }}/{{ $attempt->max_score }} · {{ str($attempt->assistance)->headline() }}</p>
                @endif
            @endforeach
        </article>
    @empty
        <p class="sp-empty">No progress reports have been published for this child.</p>
    @endforelse
    @include('specialist.pagination', ['items' => $reports])



@endsection
