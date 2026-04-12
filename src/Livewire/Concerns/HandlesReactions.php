<?php

namespace Aaix\FilamentChatBubbles\Livewire\Concerns;

use Aaix\FilamentChatBubbles\Models\ChatReaction;
use Illuminate\Support\Facades\Auth;

trait HandlesReactions
{
    public function toggleReaction(int $messageId, string $emoji): array
    {
        $userId = Auth::id();
        if (!$userId) {
            return [];
        }

        $existing = ChatReaction::where('message_id', $messageId)
            ->where('user_id', $userId)
            ->where('emoji', ChatReaction::encodeEmoji($emoji))
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            ChatReaction::create([
                'message_id' => $messageId,
                'user_id' => $userId,
                'emoji' => $emoji,
                'created_at' => now(),
            ]);
        }

        return ChatReaction::where('message_id', $messageId)
            ->get()
            ->groupBy('emoji')
            ->map(fn ($r, $e) => [
                'emoji' => $e,
                'count' => $r->count(),
                'reacted' => $r->contains('user_id', $userId),
            ])->values()->toArray();
    }
}
