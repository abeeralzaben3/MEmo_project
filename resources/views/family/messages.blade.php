@php
    $activeScreen = 'messages';
    $title = 'Messages';
@endphp
@extends('family.layout')
@push('workspace-assets')
    @vite('resources/js/memo-realtime.js')
@endpush

@section('content')
    <div class="sp-page-heading"><div><h1>Messages</h1><p>Conversations with specialists linked to your children.</p></div></div>
    <div class="sp-chat-workspace" data-message-workspace data-family-messages
         data-directory-url="{{ route('family.conversations', ['view' => 'messages']) }}" data-current-child="{{ $childId }}" data-current-recipient="{{ $recipient }}">
        @include('family.message-sidebar')
        <section class="sp-chat-pane" id="chat" aria-label="Conversation">
            <header class="sp-chat-header">
                <span class="sp-avatar" aria-hidden="true" data-family-peer-avatar>S</span>
                <div><h2 data-family-peer-name>Specialist</h2><p class="sp-muted" data-family-child-context>Child conversation</p></div>
                <a class="sp-button" href="{{ route('family.conversations', ['view' => 'tasks', 'child' => $childId]) }}">View Child</a>
            </header>
            @include('specialist.chat-thread', [
                'historyUrl' => route('api.family.messages.index', ['child' => $childId, 'recipient' => $recipient]),
                'sendUrl' => route('api.family.messages.store', ['child' => $childId, 'recipient' => $recipient]),
                'channel' => \App\Support\ConversationAccess::name($childId, $account->id, $recipient),
                'peerName' => 'Specialist',
                'splitChat' => true,
                'showSendIcon' => true,
            ])
        </section>
    </div>
@endsection
