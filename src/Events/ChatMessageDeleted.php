<?php

namespace Aaix\FilamentChatBubbles\Events;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Support\MessageSerializer;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public ChatMessage $message,
    ) {}

    public function broadcastOn(): array
    {
        return $this->message->conversation
            ->participants()
            ->where('user_id', '!=', $this->message->user_id)
            ->pluck('user_id')
            ->map(fn ($id) => new PrivateChannel('fcb.user.' . $id))
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'ChatMessageDeleted';
    }

    public function broadcastWith(): array
    {
        return [
            'conversationId' => $this->message->conversation_id,
            'message' => MessageSerializer::single($this->message, viewerId: 0),
        ];
    }
}
