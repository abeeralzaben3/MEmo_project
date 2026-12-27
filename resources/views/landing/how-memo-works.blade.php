@php
    $steps = [
        ['todo', 'Today’s To Do List', 'Start with a small goal.', 'A short daily list shows children what they’ve already finished and what they can try next.', 'A child checks his daily tasks while Memo cheers him on.', 945, 645],
        ['session', 'Specialist Session', 'Follow the plan together.', 'The child and specialist review the plan, practice a chosen activity together, and see what comes next.', 'A girl places a block on the tower with her specialist.', 1054, 670],
        ['report', 'Stars & Parent Report', 'Celebrate progress.', 'Stars mark achievements for the child. The parent report brings recent activity and the next goal into one place.', 'A child points to his progress on a report with his mother.', 1054, 668],
        ['companion', 'Meet Memo AI', 'A little help along the way.', 'In this preview, Memo gives a clue, invites the child to try again, and celebrates each discovery.', 'Memo waves to a girl matching colorful shapes.', 1576, 998],
    ];
@endphp
<section class="how" id="how-memo-works" aria-labelledby="works-title">
    <div class="memo-shell">
        <header class="how__head">
            <h2 id="works-title">How Memo Works</h2>
            <p>From a small daily task to progress the whole family can see.</p>
        </header>
        <ol class="how__list">
            @foreach ($steps as [$scene, $title, $lead, $text, $alt, $width, $height])
                <li class="how__step" @if ($scene === 'companion') id="memo-ai" @endif>
                    <span class="how__number" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div class="how__copy">
                        <h3>{{ $title }}</h3>
                        <p class="how__lead">{{ $lead }}</p>
                        <p>{{ $text }}</p>
                    </div>
                    <figure class="how__art">
                        @include('landing.step-scene')
                    </figure>
                </li>
            @endforeach
        </ol>
    </div>
</section>
