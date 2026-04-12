<?php

namespace Aaix\FilamentChatBubbles\Events;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LinkPreviewsReady implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public ChatMessage $message,
        public array $previews,
    ) {}

    public function broadcastOn(): array
    {
        $userIds = $this->message->conversation
            ->participants()
            ->pluck('user_id');

        return $userIds->map(fn ($id) => new PrivateChannel('fcb.user.' . $id))->toArray();
    }

    public function broadcastAs(): string
    {
        return 'LinkPreviewsReady';
    }

    public function broadcastWith(): array
    {
        return [
            'conversationId' => $this->message->conversation_id,
            'messageId' => $this->message->id,
            'previews' => $this->previews,
        ];
    }
}
