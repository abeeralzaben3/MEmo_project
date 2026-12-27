<button type="button" class="sp-button sp-primary" data-library-assign
    @if ($auto ?? false) hidden data-auto-assign @endif
    data-id="{{ $activity->id }}" data-title="{{ $activity->title }}"
    data-source="{{ $saved ? 'external' : 'library' }}"
    data-instructions="{{ $saved ? ($activity->details['instructions'] ?? '') : $activity->description }}"
    data-levels="{{ $saved ? '{}' : json_encode($activity->levels->pluck('difficulty','id')) }}">Assign</button>
