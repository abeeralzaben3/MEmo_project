@props(['activity', 'cardId'])
@php($art = isset($activity['cover']) ? asset($activity['cover']) : asset(\App\Support\LearningCard::iconPath($activity['icon'])))
<div class="learning-slot" data-learning-slot id="{{ $cardId }}">
    <article class="learning-tile learning-{{ $activity['tone'] }}">
        <button class="learning-header" type="button" aria-haspopup="dialog" aria-controls="{{ $cardId }}-details">
            <span class="learning-cover @if ($activity['cover'] ?? null) learning-cover-photo @endif">
                <img src="{{ $art }}" alt="" width="160" height="160">
            </span>
            <strong dir="auto">{{ $activity['title'] }}</strong>
        </button>
        <dialog class="learning-details" id="{{ $cardId }}-details" aria-labelledby="{{ $cardId }}-title">
            <button type="button" class="learning-close" aria-label="Close">×</button>
            <div class="learning-dialog-heading">
                <img src="{{ $art }}" width="76" height="76" alt="">
                <h2 dir="auto" id="{{ $cardId }}-title">{{ $activity['title'] }}</h2>
            </div>
            <div class="learning-details-inner">
                <dl>
                    @foreach (['About this activity' => $activity['description'], 'Level' => $activity['level'], 'Activity type' => $activity['type'], 'Learning goal' => $activity['goal'], 'How to play' => $activity['instructions']] as $label => $value)
                        @if (filled($value))
                            <div><dt>{{ $label }}</dt><dd dir="auto">{{ $value }}</dd></div>
                        @endif
                    @endforeach
                </dl>
                {{ $slot }}
            </div>
        </dialog>
    </article>
</div>
