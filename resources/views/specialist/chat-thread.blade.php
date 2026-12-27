@php($splitChat = $splitChat ?? isset($readUrl))
<div data-chat data-history-url="{{ $historyUrl }}" data-channel="{{ $channel }}" @if ($splitChat) data-split-chat @endif
     @isset($readUrl) data-chat-read-url="{{ $readUrl }}" @endisset
     @if (config('broadcasting.default') === 'reverb')
         data-reverb-key="{{ config('broadcasting.connections.reverb.key') }}"
         data-reverb-host="{{ config('broadcasting.connections.reverb.options.host') }}"
         data-reverb-port="{{ config('broadcasting.connections.reverb.options.port') }}"
         data-reverb-scheme="{{ config('broadcasting.connections.reverb.options.scheme') }}"
     @endif
     data-actor="{{ $account->id }}" data-peer="{{ $peerName }}" data-newest-page="{{ $messages->currentPage() === 1 ? '1' : '0' }}">
    @include('specialist.pagination', ['items' => $messages])
    <div class="sp-thread" data-chat-history aria-live="polite">
        @if ($splitChat)
            <div class="sp-chat-first-message" data-chat-first-message @if ($messages->isNotEmpty()) hidden @endif>
                <h3>Start the conversation</h3>
                <span class="sp-muted">Send a first message to start this thread.</span>
            </div>
        @endif
        @foreach ($messages->getCollection()->reverse() as $message)
            <p @class(['sp-sent' => $message->sender_id === $account->id]) data-message-id="{{ $message->id }}"><strong>{{ $message->sender_id === $account->id ? 'You' : $peerName }}</strong><br>{{ $message->message_content }}<br><time datetime="{{ $message->sent_at->toIso8601String() }}">{{ $message->sent_at->format('M j · g:i A') }}</time></p>
        @endforeach
    </div>
    <form method="post" action="{{ $sendUrl }}" data-chat-form>
        @csrf
        @if ($splitChat)
            <label><span class="sp-chat-sr">Message</span><textarea name="message" rows="2" required maxlength="2000" placeholder="Type a message… Press Enter to send" aria-describedby="sp-chat-keyboard"></textarea></label>
            <span class="sp-chat-sr" id="sp-chat-keyboard">Press Shift and Enter for a new line.</span>
        @else
            <label>Message<textarea name="message" rows="3" required maxlength="2000"></textarea></label>
        @endif
        <p role="status" data-chat-status></p>
        <button type="submit" class="sp-button sp-primary">
            @if ($showSendIcon ?? false) @include('specialist.icon', ['icon' => 'send']) @endif
            Send Message
        </button>
    </form>
</div>
