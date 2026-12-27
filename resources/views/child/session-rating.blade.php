@if ($item->child_rating)
    <p>Session rating · {{ $item->child_rating }}/5 ★</p>
@elseif (!$familyMode)
    <form class="session-rating" method="post" action="{{ route('child.sessions.rate', $item) }}">
        @csrf
        <fieldset>
            <legend>How was your session?</legend>
            <div class="rating-stars">
                @foreach(range(1,5) as $number)
                    <label style="--order:{{ $number }}">
                        <input required type="radio" name="rating" value="{{ $number }}" aria-label="{{ $number }} out of 5">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 2 15 8.4 22 9.3 17 14.3 18.2 21.5 12 18 5.8 21.5 7 14.3 2 9.3 9 8.4Z"/></svg>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <button class="memo-child-action memo-child-primary">Submit Rating</button>
        <output role="status"></output>
    </form>
@endif
