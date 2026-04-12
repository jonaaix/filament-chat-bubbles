<?php

namespace Aaix\FilamentChatBubbles\Concerns;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Aaix\FilamentChatBubbles\Models\ChatParticipant;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasChatBubbles
{
    public function chatParticipations(): HasMany
    {
        return $this->hasMany(ChatParticipant::class, 'user_id');
    }

    public function chatConversations()
    {
        return ChatConversation::whereHas('participants', fn ($q) => $q->where('user_id', $this->id));
    }
}
