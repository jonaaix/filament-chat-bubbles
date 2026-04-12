<?php

namespace Aaix\FilamentChatBubbles\Models;

use Aaix\FilamentChatBubbles\Database\Factories\ChatParticipantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatParticipant extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['conversation_id', 'user_id', 'last_read_at'];

    protected static function newFactory(): ChatParticipantFactory
    {
        return ChatParticipantFactory::new();
    }

    protected $casts = [
        'last_read_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('filament-chat-bubbles.table_prefix', 'fcb_') . 'participants';
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function user(): BelongsTo
    {
        $userModel = config('filament-chat-bubbles.user_model', \App\Models\User::class);

        return $this->belongsTo($userModel, 'user_id');
    }
}
