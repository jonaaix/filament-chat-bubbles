<?php

namespace Aaix\FilamentChatBubbles\Models;

use Aaix\FilamentChatBubbles\Database\Factories\ChatConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'name'];

    protected static function newFactory(): ChatConversationFactory
    {
        return ChatConversationFactory::new();
    }

    protected $casts = [
        'type' => 'string',
    ];

    public function getTable(): string
    {
        return config('filament-chat-bubbles.table_prefix', 'fcb_') . 'conversations';
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ChatParticipant::class, 'conversation_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function isGroup(): bool
    {
        return $this->type === 'group';
    }

    public function latestMessage(): ?ChatMessage
    {
        return $this->messages()->latest('created_at')->first();
    }

    public function otherParticipant(int $userId): ?ChatParticipant
    {
        return $this->participants()->where('user_id', '!=', $userId)->first();
    }

    public function otherParticipants(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return $this->participants()->where('user_id', '!=', $userId)->get();
    }

    public static function findOrCreateBetween(int $userA, int $userB): self
    {
        $conversation = self::where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userA))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userB))
            ->first();

        if ($conversation) {
            return $conversation;
        }

        $conversation = self::create(['type' => 'direct']);
        ChatParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $userA]);
        ChatParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $userB]);

        return $conversation;
    }

    public static function createGroup(string $name, array $userIds): self
    {
        $conversation = self::create([
            'type' => 'group',
            'name' => $name,
        ]);

        foreach ($userIds as $userId) {
            ChatParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
            ]);
        }

        return $conversation;
    }
}
