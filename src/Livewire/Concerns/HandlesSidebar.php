<?php

namespace Aaix\FilamentChatBubbles\Livewire\Concerns;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Events\ChatMessageSent;
use Illuminate\Support\Facades\Auth;

trait HandlesSidebar
{
    public function openSidebarConversation(int $conversationId): void
    {
        $this->sidebarConversation = $conversationId;
        $this->sidebarMessageText = '';
        $this->sidebarPage = 1;
        $this->sidebarHasMore = true;
    }

    public function startConversation(int $userId): ?int
    {
        $currentUserId = Auth::id();
        if (!$currentUserId || $userId === $currentUserId) {
            return null;
        }

        $conversation = ChatConversation::findOrCreateBetween($currentUserId, $userId);
        $this->openSidebarConversation($conversation->id);

        return $conversation->id;
    }

    public function sendSidebarMessage(string $body = ''): ?array
    {
        $body = trim($body ?: $this->sidebarMessageText);
        if (!$this->sidebarConversation || empty($body)) {
            return null;
        }

        $message = ChatMessage::create([
            'conversation_id' => $this->sidebarConversation,
            'user_id' => Auth::id(),
            'body' => $body,
            'created_at' => now(),
        ]);

        $this->sidebarMessageText = '';
        ChatMessageSent::dispatch($message);

        return $this->serializeMessage($message);
    }

    public function loadOlderMessages(): void
    {
        if (!$this->sidebarHasMore || !$this->sidebarConversation) {
            return;
        }

        $this->sidebarPage++;
    }

    public function fetchOlderMessages(int $conversationId): array
    {
        $this->sidebarConversation = $conversationId;
        $this->sidebarPage++;

        return $this->fetchMessages($conversationId);
    }
}
