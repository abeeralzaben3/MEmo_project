<dialog class="sp-dialog" id="sp-start-session" aria-labelledby="sp-start-session-title" @if ($errors->startSession->any()) data-open-on-load @endif>
    <form method="post" action="{{ route('specialist.sessions.start') }}">
        @csrf
        <div class="sp-section-heading">
            <h2 id="sp-start-session-title">Start a Video Session</h2>
            <button type="button" class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon', ['icon' => 'close'])</button>
        </div>
        @if ($sessionChildren->isEmpty())
            <p class="sp-empty">Link an active child account before starting a video session.</p>
            <a class="sp-button" href="{{ route('specialist.dashboard', ['screen' => 'children']) }}">View My Children</a>
        @else
            <p class="sp-muted">Choose who to call. The child sees an incoming call in My Tasks while the invitation is active.</p>
            <label>Child<select name="child_id" required>
                <option value="">Select a linked child</option>
                @foreach ($sessionChildren as $child)
                    <option value="{{ $child->id }}" @selected((string) $child->id === old('child_id'))>{{ $child->user->full_name }}</option>
                @endforeach
            </select></label>
            @error('child_id', 'startSession')<p role="alert">{{ $message }}</p>@enderror
            <button type="submit" class="sp-button sp-primary">@include('specialist.icon', ['icon' => 'video']) Call and Open Session</button>
        @endif
    </form>
</dialog>
