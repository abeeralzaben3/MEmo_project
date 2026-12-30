<section id="learning-domains" class="tour-play">
    <div class="memo-shell">
        <h2>Try an activity</h2>
        <p>Flip a card to see how to play, then log in to get started.</p>
        <div class="tour-cards">
            @foreach ([
                ['memory', 'Memory match', 'Turn over two cards at a time. Remember where each picture is and find all the matching pairs.'],
                ['math', 'Early math', 'Count the stars one by one. Then choose the number that matches your count.'],
                ['book', 'Daily routines', 'What comes first, soap or rinsing? Arrange the pictures to show how you wash your hands.']
            ] as [$icon, $name, $instruction])
                <button type="button" class="activity-flip" data-auth-open="login"
                        aria-haspopup="dialog" aria-controls="memo-auth-dialog"
                        aria-label="Log in to play {{ $name }}" aria-describedby="how-{{ $icon }}">
                    <span class="activity-flip__inner">
                        <span class="activity-flip__face">
                            <img src="{{ asset('images/learning/'.$icon.'.png') }}" width="160" height="160" alt="" loading="lazy">
                            <strong>{{ $name }}</strong>
                            <span class="activity-flip__hint">How to play ↻</span>
                        </span>
                        <span class="activity-flip__face activity-flip__back">
                            <strong>{{ $name }}</strong>
                            <span id="how-{{ $icon }}">{{ $instruction }}</span>
                            <span class="activity-flip__hint">Log in to play →</span>
                        </span>
                    </span>
                </button>
            @endforeach
        </div>
    </div>
</section>
