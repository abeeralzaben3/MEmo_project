<aside class="room-library" hidden data-library>
    <h3>Activity Library</h3>
    @forelse ($roomLibrary->sortBy(fn ($task) => ['in_progress'=>0,'assigned'=>1,'completed'=>2][$task->status])->groupBy('status') as $status => $tasks)
        <h4>{{ ['in_progress'=>'In progress','assigned'=>'Not started','completed'=>'Done'][$status] }}</h4>
        @foreach ($tasks as $task)
            @php
                $result = $task->results->first();
                $title = $task->activity?->title ?? $task->external_title;
                $card = App\Support\LearningCard::make($title, $task->activity?->type ?? $task->external_type ?? 'activity');
                $url = $task->externalActivity()['url'] ?? $task->activity?->content_json['launch_url'] ?? null;
            @endphp
            <article data-library-entry="{{ $task->id }}">
                <img width="52" height="52" src="{{ asset(\App\Support\LearningCard::iconPath($card['icon'])) }}" alt="">
                <div>
                    <strong>{{ $task->activity?->title ?? $task->external_title }}</strong>
                    <p>{{ $task->activity?->type ?? $task->external_type }} · {{ $task->activityLevel?->difficulty ?? $task->activity?->difficulty }} · Assigned {{ $task->published_at->format('M j') }}</p>
                    <p>{{ $task->activity?->learningObjective?->title }} {{ $task->goal->title }}</p>
                    <p>{{ $task->instructions }}</p>
                    @if($result)<p>Last score {{ $result->score }}/{{ $result->max_score }} · {{ $result->attempts }} attempts</p>@endif
                </div>
                @if ($status !== 'completed')
                    @if ($task->sharedChoice())
                        <button class="sp-button sp-primary" data-launch="{{ $task->id }}">Start Activity Together</button>
                    @else
                        <div>
                            @if(is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://'))
                                <a class="sp-button" href="{{ $url }}" target="_blank" rel="noopener noreferrer">Open activity ↗</a>
                            @endif
                            <button class="sp-button" data-share-activity>Share activity screen</button>
                            <small>View only · No remote control</small>
                        </div>
                    @endif
                @endif
            </article>
        @endforeach
    @empty
        <p>No published activities for this child.</p>
    @endforelse
</aside>
