<label>Title<input name="title" value="{{ old('title') }}" maxlength="150" required></label>
<label>Type<select name="type" required>
    @foreach (['game', 'video', 'worksheet'] as $type)
        <option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>
    @endforeach
</select></label>
<label>HTTPS URL<input name="url" value="{{ old('url') }}" type="url" pattern="https://.+" maxlength="2048" required></label>
<label>Difficulty<select name="difficulty">
    @foreach (['easy', 'medium', 'hard'] as $difficulty)
        <option value="{{ $difficulty }}">{{ ucfirst($difficulty) }}</option>
    @endforeach
</select></label>
<button type="button" class="sp-button" data-generate-draft>Generate with AI · Qwen</button>
<button type="button" class="sp-button" data-check-link>Open Activity</button>
<p role="status" data-draft-status></p>
<input type="hidden" name="cover_token">
<div data-draft-fields hidden>
    <img src="{{ asset('images/child-fluent/book.png') }}" width="160" height="100" alt="" data-draft-cover>
    <label>Description<textarea name="description" data-draft-field="description"></textarea></label>
    <label>Suggested learning goal<textarea name="learning_goal" data-draft-field="learning_goal"></textarea></label>
    <p class="sp-muted">Check the details and instructions before saving.</p>
</div>
<label>Instructions<textarea name="instructions" maxlength="1000" placeholder="Optional steps to reuse with this activity" data-draft-field="instructions"></textarea></label>
