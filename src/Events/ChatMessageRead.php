<?php

namespace Aaix\FilamentChatBubbles\Events;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ChatMessageRead implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $conversationId,
        public int $readerId,
        public string $readAt,
    ) {}

    public function broadcastOn(): array
    {
        return ChatConversation::find($this->conversationId)
            ?->participants()
            ->where('user_id', '!=', $this->readerId)
            ->pluck('user_id')
            ->map(fn ($id) => new PrivateChannel('fcb.user.' . $id))
            ->all() ?? [];
    }

    public function broadcastAs(): string
    {
        return 'ChatMessageRead';
    }

    public function broadcastWith(): array
    {
        return [
            'conversationId' => $this->conversationId,
            'readerId' => $this->readerId,
            'readAt' => $this->readAt,
        ];
    }
}
