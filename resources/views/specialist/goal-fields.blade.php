@php($retry = old('editing') == ($goal?->id ?? 'new'))
<label>Goal title <input name="title" maxlength="150" value="{{ $retry ? old('title') : $goal?->title }}" required></label>
<label>Goal description <textarea name="description" maxlength="4000">{{ $retry ? old('description') : $goal?->description }}</textarea></label>
<label>Target score <input type="number" name="target_score" min="0.01" max="999999.99" step="0.01" value="{{ $retry ? old('target_score') : $goal?->target_score }}" required></label>
<button class="sp-button sp-primary" type="submit">Save Goal</button>
