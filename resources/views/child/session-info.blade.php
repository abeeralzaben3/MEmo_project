@php
    $local = $item->scheduled_at->copy()->timezone($zone);
    $join = $linked->contains($item->specialist_id) && $item->parentCanJoin();
@endphp
<div @class(['session-line session-entry' => !$featured, 'session-feature' => $featured])>
    @unless($featured)<img src="{{ asset('images/child-fluent/video.png') }}" width="42" height="42" alt="">@endunless
    <div>
        <strong>{{ $item->title ?? 'Session with '.$item->specialist->user->full_name }}</strong>
        @if($item->title)<p>{{ $item->specialist->user->full_name }}</p>@endif
        <p>{{ $local->format('M j, Y · g:i A') }} · {{ $item->duration_minutes }} min · {{ $item->attended_at && $item->status === 'confirmed' && $join ? 'In progress' : ucfirst($item->status) }}</p>
    </div>
    @if ($join)
        @include('child.join', ['meeting' => $item])
    @elseif ($featured)
        <p>Join from {{ $local->copy()->subMinutes(5)->format('M j, g:i A') }} · Amman</p>
    @elseif ($history && $item->status === 'completed')
        <a class="session-star" href="{{ route('child.progress', $filters + ['date' => $local->toDateString(), 'session' => $item->id]) }}#evaluation-{{ $item->id }}">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="{{ $item->child_rating ? '#ffbf1c' : 'none' }}"><path d="M12 2 15 8.4 22 9.3 17 14.3 18.2 21.5 12 18 5.8 21.5 7 14.3 2 9.3 9 8.4Z"/></svg>
            {{ $item->child_rating ? $item->child_rating.'/5' : ($familyMode ? 'View' : 'Rate session') }}
        </a>
    @endif
</div>
