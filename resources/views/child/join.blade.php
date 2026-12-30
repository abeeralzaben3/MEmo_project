@if ($familyMode)
    <form data-session-handoff method="post" action="{{ route('family.child-access', $child) }}">
        @csrf
        <input type="hidden" name="destination" value="room">
        <input type="hidden" name="meeting" value="{{ $meeting->id }}">
        <p>Joining signs you out of Parent Space. Sign in again to return.</p>
        <button class="memo-child-action memo-child-primary" name="handoff" value="1" type="submit">Join as <bdi>{{ $child->user->full_name }}</bdi></button>
    </form>
@else
    <a class="memo-child-action memo-child-primary" href="{{ route('child.session-room', $meeting) }}">Join Session</a>
@endif
