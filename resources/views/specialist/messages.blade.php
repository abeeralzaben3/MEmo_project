<div class="sp-page-heading">
    <div><h1>Messages</h1><p>Talk with parents of the children in your care.</p></div>
</div>
<div class="sp-chat-workspace" data-message-workspace>
    <aside id="conversations" class="sp-chat-directory" aria-label="Parent conversations">
        <div class="sp-chat-tools">
            <label class="sp-chat-search">
                <span class="sp-chat-sr">Search by parent or child name</span>
                @include('specialist.icon', ['icon' => 'search'])
                <input type="search" placeholder="Search parent or child" data-chat-search>
            </label>
            @if ($linkedParents->isNotEmpty())
                <button class="sp-icon-button" type="button" aria-label="Start a conversation" title="Start a conversation" data-new-chat>
                    @include('specialist.icon', ['icon' => 'edit'])
                </button>
            @endif
        </div>
        <nav class="sp-chat-lists" aria-label="Open a conversation">
            @foreach (['Recent Conversations' => $recentConversations, 'Start a Conversation' => $linkedParents] as $heading => $items)
                <section data-chat-group="{{ $loop->first ? 'recent' : 'linked' }}" @if ($items->isEmpty()) hidden @endif>
                    <h2>{{ $heading }}</h2>
                    @foreach ($items as $item)
                        @php($active = $conversation && $conversation['child_id'] === $item['child_id'] && $conversation['parent_id'] === $item['parent_id'])
                        <a class="sp-chat-contact" data-chat-contact data-contact-name="{{ $item['parent'] }} {{ $item['child'] }}"
                           href="{{ route('specialist.dashboard', ['screen' => 'messages', 'child' => $item['child_id'], 'parent' => $item['parent_id']]) }}#chat"
                           @if ($active) aria-current="page" @endif>
                            <span class="sp-avatar" aria-hidden="true">{{ mb_substr($item['parent'], 0, 1) }}</span>
                            <span class="sp-chat-contact-copy">
                                <strong><bdi>{{ $item['parent'] }}</bdi></strong>
                                <small>Parent of <bdi>{{ $item['child'] }}</bdi></small>
                                <small data-chat-preview @unless ($item['last_message']) hidden @endunless>{{ $item['last_message'] ? str($item['last_message']->message_content)->squish() : '' }}</small>
                            </span>
                            <span class="sp-chat-contact-meta">
                                <time data-chat-last-time @if ($item['last_message']) datetime="{{ $item['last_message']->sent_at->toIso8601String() }}" @else hidden @endif>{{ $item['last_message']?->sent_at->diffForHumans() }}</time>
                                <span class="sp-chat-unread" data-chat-unread @unless ($item['unread']) hidden @endunless aria-label="{{ $item['unread'] }} unread messages">{{ $item['unread'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </section>
            @endforeach
            @if ($recentConversations->isEmpty() && $linkedParents->isEmpty())
                <p class="sp-empty">No active parent accounts are linked to your children yet.</p>
                <a class="sp-button" href="{{ route('specialist.dashboard', ['screen' => 'children']) }}">View My Children</a>
            @endif
            <p class="sp-empty" role="status" data-chat-no-matches hidden>No parents or children match your search.</p>
        </nav>
    </aside>
    <section class="sp-chat-pane" id="chat" aria-label="Conversation">
        @if ($conversation)
            <header class="sp-chat-header">
                <a class="sp-chat-back sp-icon-button" href="#conversations" aria-label="Back to conversations">@include('specialist.icon', ['icon'=>'back'])</a>
                <span class="sp-avatar" aria-hidden="true">{{ mb_substr($conversation['parent'], 0, 1) }}</span>
                <div>
                    <h2>{{ $conversation['parent'] }}</h2>
                    <p class="sp-muted">Parent of <bdi>{{ $conversation['child'] }}</bdi></p>
                </div>
                <span class="sp-chat-active">Active account</span>
            </header>
            @include('specialist.chat-thread', [
                'historyUrl' => route('api.specialist.messages.index', ['child' => $conversation['child_id'], 'recipient' => $conversation['parent_id']]),
                'sendUrl' => route('api.specialist.messages.store', ['child' => $conversation['child_id'], 'recipient' => $conversation['parent_id']]),
                'readUrl' => route('api.specialist.messages.read', ['child' => $conversation['child_id'], 'recipient' => $conversation['parent_id']]),
                'channel' => \App\Support\ConversationAccess::name($conversation['child_id'], $conversation['parent_id'], $account->id),
                'peerName' => $conversation['parent'],
                'showSendIcon' => true,
            ])
        @else
            <div class="sp-chat-idle">
                @include('specialist.icon', ['icon' => 'message'])
                <h2>{{ $linkedParents->isEmpty() && $recentConversations->isEmpty() ? 'No conversations yet' : 'Choose a parent to message' }}</h2>
                <p class="sp-muted">{{ $linkedParents->isEmpty() && $recentConversations->isEmpty() ? 'Messages will appear here when a parent is linked.' : 'Select a parent to read or send messages.' }}</p>
            </div>
        @endif
    </section>
</div>
