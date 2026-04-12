<?php

namespace Aaix\FilamentChatBubbles\Livewire\Concerns;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Models\ChatParticipant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

trait QueriesData
{
    public function getConversationUnreadCount(int $conversationId): int
    {
        $userId = Auth::id();
        if (!$userId) {
            return 0;
        }

        $participant = ChatParticipant::where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->first();

        if (!$participant) {
            return 0;
        }

        $query = ChatMessage::where('conversation_id', $conversationId)
            ->where('user_id', '!=', $userId);

        if ($participant->last_read_at) {
            $query->where('created_at', '>', $participant->last_read_at);
        }

        return $query->count();
    }

    public function getConversations(): Collection
    {
        $userId = Auth::id();

        return ChatConversation::whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->with(['participants.user', 'messages' => fn ($q) => $q->latest('created_at')->limit(1)])
            ->get()
            ->sortByDesc(fn ($c) => $c->messages->first()?->created_at)
            ->values();
    }

    public function getChatMessages(int $conversationId): Collection
    {
        $perPage = config('filament-chat-bubbles.messages_per_page', 50);
        $total = $this->sidebarConversation === $conversationId ? $this->sidebarPage * $perPage : $perPage;

        $messages = ChatMessage::where('conversation_id', $conversationId)
            ->with(['user', 'reactions', 'replyTo.user', 'linkPreviews', 'attachments'])
            ->latest('created_at')
            ->limit($total)
            ->get();

        if ($this->sidebarConversation === $conversationId) {
            $this->sidebarHasMore = $messages->count() >= $total;
        }

        return $messages;
    }

    public function getAllUsers(): Collection
    {
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $userModel = config('filament-chat-bubbles.user_model', \App\Models\User::class);
        $orderBy = config('filament-chat-bubbles.user_order_by', 'created_at');
        $orderDir = config('filament-chat-bubbles.user_order_direction', 'desc');
        $scope = config('filament-chat-bubbles.user_list_scope');

        $query = $userModel::where('id', '!=', Auth::id());

        if ($scope && is_callable($scope)) {
            $query = $scope($query);
        }

        return $query->orderBy($orderBy, $orderDir)->limit(50)->get();
    }

    public function getUnreadCount(): int
    {
        $userId = Auth::id();
        if (!$userId) {
            return 0;
        }

        return Cache::remember(
            "fcb_unread_{$userId}",
            30,
            function () use ($userId) {
                $participants = ChatParticipant::where('user_id', $userId)->get(['conversation_id', 'last_read_at']);

                if ($participants->isEmpty()) {
                    return 0;
                }

                $total = 0;
                foreach ($participants as $participant) {
                    $query = ChatMessage::where('conversation_id', $participant->conversation_id)
                        ->where('user_id', '!=', $userId);

                    if ($participant->last_read_at) {
                        $query->where('created_at', '>', $participant->last_read_at);
                    }

                    $total += $query->count();
                }

                return $total;
            }
        );
    }

    public function markMessagesAsReadUpTo(int $conversationId, int $messageId): int
    {
        $userId = Auth::id();
        $message = ChatMessage::where('id', $messageId)
            ->where('conversation_id', $conversationId)
            ->first();

        if (!$message) {
            return $this->getConversationUnreadCount($conversationId);
        }

        $participant = ChatParticipant::where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->first();

        if (!$participant || ($participant->last_read_at && $participant->last_read_at >= $message->created_at)) {
            return $this->getConversationUnreadCount($conversationId);
        }

        $participant->update(['last_read_at' => $message->created_at]);
        Cache::forget("fcb_unread_{$userId}");

        return $this->getConversationUnreadCount($conversationId);
    }

    private function markAsRead(int $conversationId): void
    {
        ChatParticipant::where('conversation_id', $conversationId)
            ->where('user_id', Auth::id())
            ->update(['last_read_at' => now()]);
    }
}
