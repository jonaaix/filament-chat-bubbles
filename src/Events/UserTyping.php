<?php

namespace Aaix\FilamentChatBubbles\Events;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class UserTyping implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $conversationId,
        public int $userId,
        public string $userName,
    ) {}

    public function broadcastOn(): array
    {
        $otherUserIds = ChatConversation::find($this->conversationId)
            ?->participants()
            ->where('user_id', '!=', $this->userId)
            ->pluck('user_id') ?? collect();

        return $otherUserIds->map(fn ($id) => new PrivateChannel('fcb.user.' . $id))->all();
    }

    public function broadcastAs(): string
    {
        return 'UserTyping';
    }

    public function broadcastWith(): array
    {
        return [
            'conversationId' => $this->conversationId,
            'userId' => $this->userId,
            'userName' => $this->userName,
        ];
    }
}
