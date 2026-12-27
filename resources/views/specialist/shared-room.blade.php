<section class="sp-card sp-card-pad" data-live-room
    @unless ($observeRoom ?? false)
        data-close-url="{{ route('api.memo.room.close', $session) }}"
        data-exit-url="{{ $canControlRoom ? route('specialist.dashboard', ['screen'=>'room','session'=>$session->id]) : route('child.sessions') }}"
    @endunless
    data-attendance-url="{{ route('api.memo.room.attendance', $session) }}"
    data-state-url="{{ route('api.memo.room.state', $session->id) }}"
    data-token-url="{{ route('api.memo.room.token', $session->id) }}"
    @if ($observeRoom ?? false) data-observe-room @endif
    data-control="{{ $canControlRoom ? '1' : '0' }}">
    <div class="call-title"><h2>Learning together</h2><time data-call-clock>00:00</time></div>
    <div class="call-layout">
        <div class="call-feeds">
            <figure><div class="sp-video" data-media-remote><span>Camera off</span></div><figcaption>{{ $canControlRoom ? 'Child' : 'Specialist' }}</figcaption></figure>
            <figure><div class="sp-video" data-media-local><span>Camera off</span></div><figcaption>{{ ($observeRoom ?? false) ? 'Child' : 'You' }}</figcaption></figure>
        </div>
        <div class="call-stage" hidden>
            <div data-screen hidden></div>
            <section data-drawing hidden>
                <div class="sp-actions" @if($observeRoom ?? false) hidden @endif>
                    <select aria-label="Drawing tool" data-tool>
                        @foreach(['pen','line','circle','rectangle','eraser'] as $tool)<option value="{{ $tool }}">{{ ucfirst($tool) }}</option>@endforeach
                    </select>
                    <input type="color" aria-label="Ink color" value="#650dc2" data-ink>
                    <input type="range" aria-label="Brush size" min="1" max="32" value="5" data-size>
                    <button class="sp-button" data-undo>Undo</button>
                    @if ($canControlRoom)<button class="sp-button" data-room-clear>Clear board</button>@endif
                </div>
                <canvas width="1000" height="600" data-room-board aria-label="Shared drawing area"></canvas>
            </section>
            <section data-practice hidden><h2 data-room-activity></h2><p data-instructions></p><div data-room-choice></div></section>
            <span data-cursor hidden></span>
        </div>
    </div>
    <div class="sp-actions call-tools">
        @unless($observeRoom ?? false)
            <button class="sp-button" data-pointer aria-pressed="false">↖ Pointer</button>
            <button class="sp-button" data-share disabled>Share screen</button>
        @endunless
        @if($canControlRoom)
            <button class="sp-button" data-view="board">Whiteboard</button>
            <button class="sp-button" data-view="video">Video</button>
            <button class="sp-button" data-library-toggle aria-expanded="false">Activities</button>
            <select aria-label="Interaction mode" data-mode>
                <option value="together">Together</option><option value="practice">Child practice</option><option value="demo">Demonstration</option>
            </select>
            <button class="sp-button" data-view="stop" hidden>End activity</button>
        @endif
        <output data-mode-label></output>
    </div>
    @if($canControlRoom) @include('specialist.room-library') @endif
    <div class="sp-actions">
        <button type="button" class="sp-button sp-primary" data-media-join>
            @if ($canControlRoom) @include('specialist.icon', ['icon' => 'video']) @endif
            {{ ($observeRoom ?? false) ? 'Join as observer' : 'Join with camera & mic' }}
        </button>
        @unless ($observeRoom ?? false)
            <button type="button" class="sp-button" data-media-muted>Join without camera or mic</button>
        @endunless
        <button type="button" class="sp-button" data-media-mic aria-pressed="false" @if ($observeRoom ?? false) hidden @endif disabled>Microphone</button>
        <button type="button" class="sp-button" data-media-camera aria-pressed="false" @if ($observeRoom ?? false) hidden @endif disabled>Camera</button>
        <button type="button" class="sp-button" data-media-audio hidden>Enable Audio Playback</button>
        <button type="button" class="sp-button" data-media-leave @if ($observeRoom ?? false) disabled @endif>{{ ($observeRoom ?? false) ? 'Leave Call' : 'End for everyone' }}</button>
    </div>
    <p role="status" data-media-status>{{ ($observeRoom ?? false) ? 'Join to watch the session.' : 'Microphone and camera are off.' }}</p>
    <output data-room-stars aria-live="polite"></output>
    <p role="status" data-room-status></p>
</section>
