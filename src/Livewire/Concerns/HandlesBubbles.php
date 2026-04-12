<?php

namespace Aaix\FilamentChatBubbles\Livewire\Concerns;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Events\ChatMessageSent;
use Illuminate\Support\Facades\Auth;

trait HandlesBubbles
{
    public function mount(): void
    {
        $raw = $_COOKIE['fcb_open_bubbles'] ?? null;
        if ($raw) {
            $ids = json_decode(urldecode($raw), true);
            if (is_array($ids)) {
                $this->openBubbles = array_map('intval', $ids);
            }
        }
    }

    public function restoreBubbles(array $ids): void
    {
        $this->openBubbles = array_map('intval', $ids);
    }

    private function persistBubbles(): void
    {
        $this->dispatch('fcb-persist-bubbles', ids: $this->openBubbles);
    }

    public function popOutConversation(int $conversationId, int $maxBubbles = 5, array $openChatIds = []): void
    {
        if (!in_array($conversationId, $this->openBubbles)) {
            $this->evictIfNeeded($maxBubbles, $openChatIds);
            $this->openBubbles[] = $conversationId;
        }
        $this->sidebarConversation = null;
        $this->dispatch('close-modal', id: 'fcb-message-center');
        $this->persistBubbles();
    }

    public function popBubbleIfNeeded(int $conversationId, int $maxBubbles = 5, array $openChatIds = []): void
    {
        if (in_array($conversationId, $this->openBubbles)) {
            return;
        }

        $this->evictIfNeeded($maxBubbles, $openChatIds);
        $this->openBubbles[] = $conversationId;
        $this->persistBubbles();
    }

    private function evictIfNeeded(int $max, array $openChatIds): void
    {
        if (count($this->openBubbles) < $max) {
            return;
        }

        $safeFrom = 0;
        foreach ($openChatIds as $chatId) {
            $idx = array_search($chatId, $this->openBubbles);
            if ($idx !== false && $idx >= $safeFrom) {
                $safeFrom = $idx + 1;
            }
        }

        for ($i = $safeFrom; $i < count($this->openBubbles); $i++) {
            $convId = $this->openBubbles[$i];
            if (in_array($convId, $openChatIds)) {
                continue;
            }
            if ($this->getConversationUnreadCount($convId) > 0) {
                continue;
            }
            $this->openBubbles = array_values(array_diff($this->openBubbles, [$convId]));
            return;
        }
    }

    public function closeBubble(int $conversationId): void
    {
        $this->openBubbles = array_values(array_diff($this->openBubbles, [$conversationId]));
        $this->persistBubbles();
    }

    public function sendBubbleMessage(int $conversationId): ?array
    {
        if (empty(trim($this->messageText))) {
            return null;
        }

        $message = ChatMessage::create([
            'conversation_id' => $conversationId,
            'user_id' => Auth::id(),
            'body' => trim($this->messageText),
            'created_at' => now(),
        ]);

        $this->messageText = '';
        ChatMessageSent::dispatch($message);
        $this->dispatch('fcb-scroll-bottom');

        return $this->serializeMessage($message);
    }
}
