@php
    $local = $item->scheduled_at->copy()->timezone($zone);
    $join = $linked->contains($item->specialist_id) && $item->parentCanJoin();
@endphp
<div @class(['session-line session-entry' => !$featured, 'session-feature' => $featured])>
    @unless($featured)<img src="{{ asset('images/child-fluent/video.png') }}" width="42" height="42" alt="">@endunless
    <div>
        <strong>{{ $item->title ?? 'Session with '.$item->specialist->user->full_name }}</strong>
        @if($item->title)<p>{{ $item->specialist->user->full_name }}</p>@endif
        <p class="meeting-time"><time datetime="{{ $local->toIso8601String() }}">{{ $local->format($featured ? 'D, M j · g:i A' : 'M j, Y · g:i A') }}</time> · {{ $item->duration_minutes }} min</p>
        @unless ($featured)
            <span class="meeting-state state-{{ $item->status }}">{{ $join ? 'Ready to join' : ucfirst($item->status) }}</span>
        @endunless
    </div>
    @if ($join)
        @include('child.join', ['meeting' => $item])
    @elseif ($featured)
        <p class="join-hint">Join from {{ $local->copy()->subMinutes(5)->format('M j, g:i A') }} · Amman</p>
    @elseif ($history && $item->status === 'completed')
        <a class="session-star" aria-label="View evaluation for {{ $local->format('M j, g:i A') }}{{ $item->child_rating ? ', rating '.$item->child_rating.' out of 5' : '' }}" href="{{ route('child.progress', $filters + ['date' => $local->toDateString(), 'session' => $item->id]) }}#evaluation-{{ $item->id }}">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="{{ $item->child_rating ? '#ffbf1c' : 'none' }}"><path d="M12 2 15 8.4 22 9.3 17 14.3 18.2 21.5 12 18 5.8 21.5 7 14.3 2 9.3 9 8.4Z"/></svg>
            {{ $item->child_rating ? $item->child_rating.'/5' : ($familyMode ? 'View' : 'Rate session') }}
        </a>
    @endif
</div>
