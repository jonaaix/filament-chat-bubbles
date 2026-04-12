<?php

namespace Aaix\FilamentChatBubbles\Livewire\Concerns;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Aaix\FilamentChatBubbles\Models\ChatParticipant;
use Illuminate\Support\Facades\Auth;

trait HandlesGroups
{
    public function createGroup(string $name, array $userIds): ?int
    {
        $currentUserId = Auth::id();
        if (!$currentUserId || empty($name) || count($userIds) < 1) {
            return null;
        }

        $allUserIds = array_unique(array_merge([$currentUserId], array_map('intval', $userIds)));
        $conversation = ChatConversation::createGroup(trim($name), $allUserIds);
        $this->openSidebarConversation($conversation->id);

        return $conversation->id;
    }

    public function updateGroupName(int $conversationId, string $name): void
    {
        $conv = ChatConversation::find($conversationId);
        if ($conv?->isGroup()) {
            $conv->update(['name' => trim($name)]);
        }
    }

    public function addGroupMember(int $conversationId, int $userId): void
    {
        $conv = ChatConversation::find($conversationId);
        if (!$conv?->isGroup()) {
            return;
        }

        ChatParticipant::firstOrCreate([
            'conversation_id' => $conversationId,
            'user_id' => $userId,
        ]);
    }

    public function removeGroupMember(int $conversationId, int $userId): void
    {
        $conv = ChatConversation::find($conversationId);
        if (!$conv?->isGroup() || $userId === Auth::id()) {
            return;
        }

        ChatParticipant::where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->delete();
    }

    public function fetchGroupMembers(int $conversationId): array
    {
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');

        return ChatParticipant::where('conversation_id', $conversationId)
            ->with('user')
            ->get()
            ->map(function ($p) use ($nameAttr, $avatarAttr) {
                $name = $p->user?->$nameAttr ?? '';
                return [
                    'id' => $p->user_id,
                    'name' => $name,
                    'avatar' => $p->user?->$avatarAttr ?? '',
                    'initials' => collect(explode(' ', $name))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join(''),
                ];
            })->values()->toArray();
    }
}
