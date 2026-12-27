<aside class="sp-chat-directory" aria-label="Specialist conversations">
    <div class="sp-chat-tools">
        <label class="sp-chat-search">
            <span class="sp-chat-sr">Search by specialist or child name</span>
            @include('specialist.icon', ['icon' => 'search'])
            <input type="search" placeholder="Search specialist or child" data-family-chat-search>
        </label>
    </div>
    <nav class="sp-chat-lists" aria-label="Open a conversation">
        <div data-family-chat-contacts>
            @isset($children, $specialists)
                @foreach ($children as $child)
                    @foreach ($specialists->get($child->id, []) as $link)
                        @php($peer = $link->specialist->user)
                        <a class="sp-chat-contact" data-chat-contact data-child="{{ $child->id }}" data-recipient="{{ $peer->id }}"
                           data-child-name="{{ $child->user->full_name }}" data-child-age="{{ $child->date_of_birth->age }}" data-peer-name="{{ $peer->full_name }}"
                           data-history-url="{{ route('api.family.messages.index', ['child' => $child->id, 'recipient' => $peer->id]) }}"
                           href="{{ route('family.messages', ['child' => $child->id, 'recipient' => $peer->id]) }}#chat">
                            <span class="sp-avatar" aria-hidden="true">{{ mb_substr($peer->full_name, 0, 1) }}</span>
                            <span class="sp-chat-contact-copy"><strong>{{ $peer->full_name }}</strong><small>{{ $child->user->full_name }}</small><small data-chat-preview>Open conversation</small></span>
                            <span class="sp-chat-contact-meta"><time data-chat-last-time hidden></time></span>
                        </a>
                    @endforeach
                @endforeach
                @if ($specialists->isEmpty())<p class="sp-empty">No specialists are linked to your children yet. <a href="{{ route('family.specialists') }}">Browse Specialists</a></p>@endif
            @else
                <a class="sp-button" href="{{ route('family.conversations', ['view' => 'messages']) }}">All Conversations</a>
            @endisset
        </div>
        <p class="sp-empty" role="status" data-family-chat-empty hidden>No specialists or children match your search.</p>
    </nav>
</aside>
