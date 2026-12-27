<button type="button" id="memo-guide" lang="ar" aria-label="احكي مع ميمو" aria-pressed="false"
        data-page="{{ request()->route()->getName() }}" data-state="idle"
        data-chat="{{ route('child.memo.chat', ($familyMode ?? false) && isset($child) ? ['child' => $child->id] : []) }}"
        data-sounds="{{ asset('media/memo') }}">
    <canvas width="320" height="320" aria-hidden="true"></canvas>
    <span role="status" aria-live="polite"></span>
</button>
<script defer src="{{ asset('js/memo-guide.js') }}?v={{ filemtime(public_path('js/memo-guide.js')) }}"></script>
<script defer src="{{ asset('js/memo-buddy.js') }}?v={{ filemtime(public_path('js/memo-buddy.js')) }}"></script>
