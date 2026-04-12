<?php

namespace Aaix\FilamentChatBubbles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatUserPresence extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'user_id';

    protected $fillable = ['user_id', 'last_seen_at', 'is_idle'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'is_idle' => 'boolean',
    ];

    public function getTable(): string
    {
        return config('filament-chat-bubbles.table_prefix', 'fcb_') . 'user_presence';
    }

    public function user(): BelongsTo
    {
        $userModel = config('filament-chat-bubbles.user_model', \App\Models\User::class);

        return $this->belongsTo($userModel, 'user_id');
    }
}
