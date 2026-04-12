<?php

namespace Aaix\FilamentChatBubbles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ChatLinkPreview extends Model
{
    public $timestamps = false;

    protected $fillable = ['url', 'title', 'description', 'image_url', 'site_name', 'favicon_url', 'fetched_at', 'created_at'];

    protected $casts = [
        'fetched_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('filament-chat-bubbles.table_prefix', 'fcb_') . 'link_previews';
    }

    public function messages(): BelongsToMany
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        return $this->belongsToMany(ChatMessage::class, $prefix . 'message_link_preview', 'link_preview_id', 'message_id');
    }

    public function domain(): string
    {
        return parse_url($this->url, PHP_URL_HOST) ?? '';
    }
}
