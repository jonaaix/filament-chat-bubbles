<?php

namespace Aaix\FilamentChatBubbles\Livewire\Concerns;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Support\MessageSerializer;
use Illuminate\Support\Facades\Auth;

trait SerializesData
{
    public function fetchConversations(): array
    {
        $userId = Auth::id();
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');

        return $this->getConversations()->map(function ($conv) use ($userId, $nameAttr, $avatarAttr) {
            $lastMsg = $conv->messages->first();
            $isGroup = $conv->isGroup();

            if ($isGroup) {
                $others = $conv->otherParticipants($userId)->map(fn ($p) => $p->user)->filter();
                $name = $conv->name ?: $others->map(fn ($u) => $u->$nameAttr)->join(', ');
                $members = $others->take(3)->map(fn ($u) => [
                    'avatar' => $u->$avatarAttr ?? '',
                    'initials' => collect(explode(' ', $u->$nameAttr ?? ''))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join(''),
                ])->values()->toArray();
                return [
                    'id' => $conv->id,
                    'isGroup' => true,
                    'name' => $name,
                    'avatar' => '',
                    'initials' => '',
                    'members' => $members,
                    'memberCount' => $conv->participants->count(),
                    'lastMsg' => $lastMsg ? \Illuminate\Support\Str::limit($lastMsg->body, 50) : null,
                    'lastMsgAt' => $lastMsg?->created_at?->diffForHumans(short: true),
                    'unread' => $this->getConversationUnreadCount($conv->id),
                ];
            }

            $other = $conv->otherParticipant($userId)?->user;
            $name = $other?->$nameAttr ?? '';
            $presence = $other ? \Aaix\FilamentChatBubbles\Models\ChatUserPresence::find($other->id) : null;
            return [
                'id' => $conv->id,
                'isGroup' => false,
                'name' => $name,
                'otherUserId' => $other?->id,
                'lastSeenAt' => $presence?->last_seen_at?->toIso8601String(),
                'avatar' => $other?->$avatarAttr ?? '',
                'initials' => collect(explode(' ', $name))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join(''),
                'members' => [],
                'memberCount' => 2,
                'lastMsg' => $lastMsg ? \Illuminate\Support\Str::limit($lastMsg->body, 50) : null,
                'lastMsgAt' => $lastMsg?->created_at?->diffForHumans(short: true),
                'unread' => $this->getConversationUnreadCount($conv->id),
            ];
        })->values()->toArray();
    }

    public function fetchMessages(int $conversationId): array
    {
        $messages = $this->getChatMessages($conversationId)
            ->map(fn ($msg) => MessageSerializer::withReactions($msg))
            ->values()
            ->toArray();

        MessageSerializer::addShowDates($messages);

        return $messages;
    }

    public function fetchUsers(): array
    {
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');

        return $this->getAllUsers()->map(function ($user) use ($nameAttr, $avatarAttr) {
            $name = $user->$nameAttr ?? '';
            return [
                'id' => $user->id,
                'name' => $name,
                'avatar' => $user->$avatarAttr ?? '',
                'initials' => collect(explode(' ', $name))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join(''),
            ];
        })->values()->toArray();
    }

    protected function serializeMessage(ChatMessage $message): array
    {
        return MessageSerializer::single($message);
    }
}
