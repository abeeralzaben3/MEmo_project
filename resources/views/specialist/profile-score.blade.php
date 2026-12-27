<dialog class="sp-dialog" id="score-{{ $assignment->id }}" aria-labelledby="score-title-{{ $assignment->id }}"
    @if ($errors->score->any() && old('task') == $assignment->id) data-open-on-load @endif>
    <form class="sp-form" method="post" action="{{ route('specialist.assignments.score', [$child->id,$assignment->id]) }}">
        @csrf
        <input type="hidden" name="task" value="{{ $assignment->id }}">
        <div class="sp-section-heading">
            <h2 id="score-title-{{ $assignment->id }}">Record result · {{ $title }}</h2>
            <button type="button" data-close class="sp-icon-button" aria-label="Close">@include('specialist.icon',['icon'=>'close'])</button>
        </div>
        <p>Use the observed score and play time. Saving marks the activity complete and makes it available for reports.</p>
        @if (old('task') == $assignment->id && $errors->score->any())<p role="alert">{{ $errors->score->first() }}</p>@endif
        @foreach (['score'=>'Score','max_score'=>'Out of','attempts'=>'Attempts','duration_seconds'=>'Duration (seconds)'] as $field=>$label)
            <label>{{ $label }}<input name="{{ $field }}" type="number" min="{{ ['attempts'=>1,'max_score'=>0.01][$field] ?? 0 }}" step="{{ in_array($field,['score','max_score']) ? '0.01' : '1' }}" required value="{{ old('task') == $assignment->id ? old($field) : '' }}"></label>
        @endforeach
        <label>Support<select name="assistance" required>
            <option value="">Choose support level</option>
            <option value="independent">Independent</option><option value="verbal_support">Verbal support</option><option value="direct_support">Direct support</option>
        </select></label>
        <label>Private notes<textarea name="notes" maxlength="1500">{{ old('task') == $assignment->id ? old('notes') : '' }}</textarea></label>
        <button class="sp-button sp-primary">Save result</button>
    </form>
</dialog>
