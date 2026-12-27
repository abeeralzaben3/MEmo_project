<section id="learning-domains" class="tour-play">
    <div class="memo-shell">
        <h2>Try an activity</h2>
        <p>Choose a skill and play a short round. No account needed.</p>
        <div class="tour-cards">
            @foreach ([
                ['memory','brain','Memory match','Find two pictures that match.'],
                ['math','math','Early math','Count the stars and pick the number.'],
                ['care','worksheet','Daily routines','Put the handwashing steps in order.']
            ] as [$game,$icon,$name,$instruction])
                <article data-game="{{ $game }}">
                    <img src="{{ asset('images/child-fluent/'.$icon.'.png') }}" width="76" height="76" alt="" loading="lazy">
                    <h3>{{ $name }}</h3>
                    <p role="status">{{ $instruction }}</p>
                    <div class="tour-board"><button type="button">Play now →</button></div>
                    <button type="button" class="tour-link" data-auth-open="register" hidden>Create an account</button>
                </article>
            @endforeach
        </div>
    </div>
</section>