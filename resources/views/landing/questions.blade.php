<section class="memo-faq" id="faq" aria-labelledby="faq-title">
    <div class="memo-shell faq-layout">
        <div class="faq-picture">
            <svg viewBox="0 0 1122 1402" aria-hidden="true">
                <defs>
                    <image id="faq-scene" href="{{ asset('images/memo-faq.png') }}" width="1122" height="1402"/>
                    <linearGradient id="faq-wall" x2="0" y2="1">
                        <stop stop-color="#dfbbeb"/><stop offset="1" stop-color="#fff0ee"/>
                    </linearGradient>
                    <clipPath id="faq-cut">
                        <path d="M487 140L491 107A22 22 0 1 1 512 106L516 121Q556 108 567 125Q641 126 661 185Q681 222 645 241L664 253Q675 233 686 244Q710 257 691 274Q672 301 618 308Q636 386 557 394Q515 394 498 352Q460 354 453 314Q424 304 408 267Q395 220 423 204Q438 158 487 140Z"/>
                    </clipPath>
                </defs>
                <use href="#faq-scene"/>
                <g clip-path="url(#faq-cut)"><rect width="1122" height="397" fill="url(#faq-wall)"/></g>
                <g class="faq-bot"><g clip-path="url(#faq-cut)"><use href="#faq-scene"/></g></g>
                <g class="faq-star" fill="#fff6a9">
                    <path d="M518 420q4 27 24 30-20 3-24 30-4-27-24-30 20-3 24-30M690 415q5 34 30 38-25 4-30 38-5-34-30-38 25-4 30-38"/>
                </g>
            </svg>
        </div>
        <div class="faq-list" id="faq-answers">
        <span class="faq-label"><img src="{{ asset('images/child-fluent/book.png') }}" alt="" width="22" height="22"> FAQs</span>
        <h2 id="faq-title">Everything you need<br>to know about Memo</h2>
        @foreach ([
            'Who is Memo for?' => 'Memo helps children practice learning and daily living skills with support from parents and specialists.',
            'How do I get started?' => 'Create a parent account, add a child profile in your family space and send a connection request to a specialist.',
            'How are goals chosen?' => 'Your specialist chooses activities around your child’s goals. The daily task list shows what to practice at home before the next session.',
            'How do sessions work?' => 'Open My Sessions and join a confirmed appointment from five minutes before it starts. The specialist can share an activity or a whiteboard.',
            'Where can I see progress?' => 'Open your family space for progress reports. Children can see their completed activities and stars in My Progress.',
            'What is Memo AI?' => 'Memo AI is a preview of a learning companion designed to offer small hints and encouragement during practice.',
            'Who sees session notes?' => 'Specialists keep their private notes separate from the feedback and reports they share with families.',
            'How do I become a specialist?' => 'Select Specialist when registering. Add your qualifications and experience. Memo reviews your credentials before approving access.'
        ] as $question => $answer)
            @php($topic = match($question) {
                'How are goals chosen?' => 'goals',
                'How do sessions work?' => 'sessions',
                'Where can I see progress?' => 'progress',
                default => 'question-'.$loop->iteration,
            })
            <details name="memo-questions" id="answer-{{ $topic }}" @if($loop->first) open @endif>
                <summary>{{ $question }}</summary>
                <p>{{ $answer }}</p>
            </details>
        @endforeach
        </div>
    </div>
</section>