<div class="memo-motion">
    @foreach ($clips as $clip => $description)
        <video muted loop playsinline preload="none" aria-label="{{ $description }}"
               poster="{{ asset('media/landing/'.$clip.'.jpg') }}"
               src="{{ asset('media/landing/'.$clip.'.mp4') }}" @if (!$loop->first) hidden @endif></video>
    @endforeach
    <button type="button" hidden aria-label="Play animation">▶</button>
</div>
