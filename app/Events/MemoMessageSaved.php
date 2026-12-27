<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MemoMessageSaved implements ShouldBroadcastNow
{
    public function __construct(private string $channel, private int $id)
    {
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel($this->channel);
    }

    public function broadcastAs(): string
    {
        return 'memo.message.saved';
    }

    public function broadcastWith(): array
    {
        return ['id' => $this->id];
    }
}
