<nav class="memo-journal-calendar memo-glass-card" aria-label="{{ $calendarLabel }}">
    <a class="memo-child-action" href="{{ route($calendarRoute, $filters + ['date' => $date->subWeek()->toDateString()]) }}" aria-label="Previous week">‹</a>
    <div class="memo-week">
        @foreach ($week as $day)
            @php
                $events = isset($calendarEvents) ? $calendarEvents->get($day->toDateString(), []) : [];
                $description = collect($events)->filter()->map(fn ($count, $type) => $count.' '.$type)->implode(', ');
            @endphp
            <a href="{{ route($calendarRoute, $filters + ['date' => $day->toDateString()]) }}" @if ($day->isSameDay($date)) aria-current="date" @endif aria-label="{{ $day->format('l, F j') }}{{ $description ? ', '.$description : '' }}">
                <span>{{ $day->format('D') }}</span><strong>{{ $day->day }}</strong>
                @if ($events)
                    <span class="progress-day-markers" aria-hidden="true">
                        @foreach (array_filter($events) as $type => $count)
                            <i class="progress-dot progress-dot-{{ $type }}"></i>
                        @endforeach
                    </span>
                @endif
            </a>
        @endforeach
    </div>
    <a class="memo-child-action" href="{{ route($calendarRoute, $filters + ['date' => $date->addWeek()->toDateString()]) }}" aria-label="Next week">›</a>
</nav>
