<?php

namespace Aaix\FilamentChatBubbles\Models;

use Aaix\FilamentChatBubbles\Database\Factories\ChatReactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatReaction extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['message_id', 'user_id', 'emoji', 'created_at'];

    public static function encodeEmoji(string $emoji): string
    {
        return bin2hex($emoji);
    }

    public static function decodeEmoji(string $value): string
    {
        $decoded = @hex2bin($value);

        return ($decoded !== false && mb_check_encoding($decoded, 'UTF-8')) ? $decoded : $value;
    }

    public function getEmojiAttribute(string $value): string
    {
        return static::decodeEmoji($value);
    }

    public function setEmojiAttribute(string $value): void
    {
        $this->attributes['emoji'] = ctype_xdigit($value) && @hex2bin($value) !== false
            ? $value
            : static::encodeEmoji($value);
    }

    protected static function newFactory(): ChatReactionFactory
    {
        return ChatReactionFactory::new();
    }

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('filament-chat-bubbles.table_prefix', 'fcb_') . 'reactions';
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }

    public function user(): BelongsTo
    {
        $userModel = config('filament-chat-bubbles.user_model', \App\Models\User::class);

        return $this->belongsTo($userModel, 'user_id');
    }
}
