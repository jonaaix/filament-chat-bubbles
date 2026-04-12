<?php

namespace Aaix\FilamentChatBubbles\Models;

use Aaix\FilamentChatBubbles\Database\Factories\ChatMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatMessage extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['conversation_id', 'user_id', 'body', 'reply_to_id', 'edited_at', 'deleted_at', 'created_at'];

    protected static function newFactory(): ChatMessageFactory
    {
        return ChatMessageFactory::new();
    }

    protected $casts = [
        'created_at' => 'datetime',
        'edited_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function isEditable(): bool
    {
        return $this->deleted_at === null
            && $this->created_at !== null
            && $this->created_at->diffInMinutes(now()) <= 10;
    }

    public function isDeletable(): bool
    {
        return $this->deleted_at === null
            && $this->created_at !== null
            && $this->created_at->diffInMinutes(now()) <= 10;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    public function getTable(): string
    {
        return config('filament-chat-bubbles.table_prefix', 'fcb_') . 'messages';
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

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ChatAttachment::class, 'message_id');
    }

    public function linkPreviews(): BelongsToMany
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        return $this->belongsToMany(ChatLinkPreview::class, $prefix . 'message_link_preview', 'message_id', 'link_preview_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(ChatReaction::class, 'message_id');
    }
}
