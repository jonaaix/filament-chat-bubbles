<?php

namespace Aaix\FilamentChatBubbles\Http;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Models\ChatParticipant;
use Aaix\FilamentChatBubbles\Models\ChatAttachment;
use Aaix\FilamentChatBubbles\Models\ChatReaction;
use Aaix\FilamentChatBubbles\Models\ChatUserPresence;
use Aaix\FilamentChatBubbles\Support\MessageSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatApiController
{
    private function sanitizeBody(string $body): string
    {
        $body = trim($body);
        $body = preg_replace("/\n{3,}/", "\n\n", $body);
        $max = config('filament-chat-bubbles.max_message_length', 5000);

        return mb_substr($body, 0, $max);
    }

    public function conversations(): JsonResponse
    {
        $userId = Auth::id();
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');

        $conversations = ChatConversation::whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->with(['participants.user', 'messages' => fn ($q) => $q->latest('created_at')->limit(1)])
            ->get()
            ->sortByDesc(fn ($c) => $c->messages->first()?->created_at)
            ->values();

        $result = $conversations->map(function ($conv) use ($userId, $nameAttr, $avatarAttr) {
            $lastMsg = $conv->messages->first();
            $isGroup = $conv->isGroup();
            $unread = $this->conversationUnreadCount($conv->id, $userId);

            if ($isGroup) {
                $others = $conv->otherParticipants($userId)->map(fn ($p) => $p->user)->filter();
                $name = $conv->name ?: $others->map(fn ($u) => $u->$nameAttr)->join(', ');
                $memberIds = $others->pluck('id')->values()->toArray();
                $members = $others->take(3)->map(fn ($u) => [
                    'id' => $u->id,
                    'avatar' => $u->$avatarAttr ?? '',
                    'initials' => collect(explode(' ', $u->$nameAttr ?? ''))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join(''),
                ])->values()->toArray();

                return [
                    'id' => $conv->id, 'isGroup' => true, 'name' => $name,
                    'avatar' => '', 'initials' => '', 'members' => $members, 'memberIds' => $memberIds,
                    'memberCount' => $conv->participants->count(),
                    'lastMsg' => $lastMsg ? ($lastMsg->isDeleted() ? __('This message was deleted') : Str::limit($lastMsg->body, 50)) : null,
                    'lastMsgAt' => $lastMsg?->created_at?->diffForHumans(short: true),
                    'unread' => $unread,
                ];
            }

            $other = $conv->otherParticipant($userId)?->user;
            $name = $other?->$nameAttr ?? '';
            $presence = $other ? ChatUserPresence::find($other->id) : null;
            return [
                'id' => $conv->id, 'isGroup' => false, 'name' => $name,
                'otherUserId' => $other?->id,
                'lastSeenAt' => $presence?->last_seen_at?->toIso8601String(),
                'avatar' => $other?->$avatarAttr ?? '',
                'initials' => collect(explode(' ', $name))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join(''),
                'members' => [], 'memberCount' => 2,
                'lastMsg' => $lastMsg ? ($lastMsg->isDeleted() ? __('This message was deleted') : Str::limit($lastMsg->body, 50)) : null,
                'lastMsgAt' => $lastMsg?->created_at?->diffForHumans(short: true),
                'unread' => $unread,
            ];
        });

        return response()->json($result);
    }

    public function messages(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $convId = (int) $request->input('conversation_id');
        $beforeId = (int) $request->input('before_id', 0);

        if (!ChatParticipant::where('conversation_id', $convId)->where('user_id', $userId)->exists()) {
            return response()->json(['messages' => [], 'hasMore' => false]);
        }
        $perPage = config('filament-chat-bubbles.messages_per_page', 50);

        $othersLastRead = ChatParticipant::where('conversation_id', $convId)
            ->where('user_id', '!=', $userId)
            ->pluck('last_read_at')
            ->map(fn ($ts) => $ts ? \Carbon\Carbon::parse($ts) : null)
            ->toArray();

        $query = ChatMessage::where('conversation_id', $convId)
            ->with(['user', 'reactions', 'replyTo.user', 'linkPreviews', 'attachments'])
            ->latest('created_at')
            ->latest('id');

        if ($beforeId) {
            $beforeMsg = ChatMessage::find($beforeId);
            if ($beforeMsg?->created_at) {
                $query->where(function ($q) use ($beforeMsg) {
                    $q->where('created_at', '<', $beforeMsg->created_at)
                        ->orWhere(function ($q2) use ($beforeMsg) {
                            $q2->where('created_at', $beforeMsg->created_at)
                                ->where('id', '<', $beforeMsg->id);
                        });
                });
            }
        }

        $messages = $query->limit($perPage)
            ->get()
            ->map(fn ($msg) => MessageSerializer::withReactions($msg, $userId, $othersLastRead))
            ->values()
            ->toArray();

        MessageSerializer::addShowDates($messages);

        return response()->json([
            'messages' => $messages,
            'hasMore' => count($messages) === $perPage,
        ]);
    }

    public function users(): JsonResponse
    {
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');
        $userModel = config('filament-chat-bubbles.user_model', \App\Models\User::class);
        $orderBy = config('filament-chat-bubbles.user_order_by', 'created_at');
        $orderDir = config('filament-chat-bubbles.user_order_direction', 'desc');
        $scope = config('filament-chat-bubbles.user_list_scope');

        $query = $userModel::where('id', '!=', Auth::id());
        if ($scope && is_callable($scope)) {
            $query = $scope($query);
        }

        $users = $query->orderBy($orderBy, $orderDir)->limit(50)->get()
            ->map(function ($user) use ($nameAttr, $avatarAttr) {
                $name = $user->$nameAttr ?? '';
                return [
                    'id' => $user->id,
                    'name' => $name,
                    'avatar' => $user->$avatarAttr ?? '',
                    'initials' => collect(explode(' ', $name))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join(''),
                ];
            });

        return response()->json($users);
    }

    public function groupMembers(Request $request): JsonResponse
    {
        $convId = (int) $request->input('conversation_id');
        if (!ChatParticipant::where('conversation_id', $convId)->where('user_id', Auth::id())->exists()) {
            return response()->json([]);
        }
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');

        $members = ChatParticipant::where('conversation_id', $convId)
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
            });

        return response()->json($members);
    }

    public function typing(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $convId = (int) $request->input('conversation_id');

        if (!$userId || !$convId || !ChatParticipant::where('conversation_id', $convId)->where('user_id', $userId)->exists()) {
            return response()->json(null);
        }

        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $userName = Auth::user()->$nameAttr ?? '';

        try {
            \Aaix\FilamentChatBubbles\Events\UserTyping::dispatch($convId, $userId, $userName);
        } catch (\Throwable) {
        }

        return response()->json(['ok' => true]);
    }

    public function sendMessage(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $convId = (int) $request->input('conversation_id');
        $body = $this->sanitizeBody($request->input('body') ?? '');
        $replyToId = $request->input('reply_to_id') ? (int) $request->input('reply_to_id') : null;

        $hasAttachments = !empty($request->input('attachment_ids', []));
        if (!$userId || !$convId || ($body === '' && !$hasAttachments)) {
            return response()->json(null);
        }

        if (!ChatParticipant::where('conversation_id', $convId)->where('user_id', $userId)->exists()) {
            return response()->json(null);
        }

        if ($replyToId) {
            $replyExists = ChatMessage::where('id', $replyToId)
                ->where('conversation_id', $convId)
                ->exists();
            if (!$replyExists) {
                $replyToId = null;
            }
        }

        $message = ChatMessage::create([
            'conversation_id' => $convId,
            'user_id' => $userId,
            'body' => $body,
            'reply_to_id' => $replyToId,
            'created_at' => now(),
        ]);

        if ($replyToId) {
            $message->load('replyTo.user');
        }

        try {
            \Aaix\FilamentChatBubbles\Events\ChatMessageSent::dispatch($message);
        } catch (\Throwable) {
        }

        $attachmentIds = $request->input('attachment_ids', []);
        if (!empty($attachmentIds)) {
            $max = config('filament-chat-bubbles.attachments.max_per_message', 5);
            ChatAttachment::whereIn('id', array_slice($attachmentIds, 0, $max))
                ->where('uploaded_by', $userId)
                ->whereNull('message_id')
                ->update(['message_id' => $message->id]);
            $message->load('attachments');
        }

        if (config('filament-chat-bubbles.link_previews.enabled', true)) {
            try {
                \Aaix\FilamentChatBubbles\Jobs\FetchLinkPreviewsJob::dispatchSync($message);
                $message->load('linkPreviews');
            } catch (\Throwable) {
            }
        }

        return response()->json(MessageSerializer::single($message));
    }

    public function editMessage(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $messageId = (int) $request->input('message_id');
        $body = $this->sanitizeBody($request->input('body', ''));

        if (!$userId || !$messageId || $body === '') {
            return response()->json(null, 422);
        }

        $message = ChatMessage::where('id', $messageId)->where('user_id', $userId)->first();

        if (!$message || !$message->isEditable()) {
            return response()->json(null, 403);
        }

        $message->update(['body' => $body, 'edited_at' => now()]);

        if (config('filament-chat-bubbles.link_previews.enabled', true)) {
            $message->linkPreviews()->detach();
            \Aaix\FilamentChatBubbles\Jobs\FetchLinkPreviewsJob::dispatchSync($message);
            $message->load('linkPreviews');
        }

        try {
            \Aaix\FilamentChatBubbles\Events\ChatMessageEdited::dispatch($message);
        } catch (\Throwable) {
        }

        return response()->json(MessageSerializer::single($message));
    }

    public function deleteMessage(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $messageId = (int) $request->input('message_id');

        if (!$userId || !$messageId) {
            return response()->json(null, 422);
        }

        $message = ChatMessage::where('id', $messageId)->where('user_id', $userId)->first();

        if (!$message || !$message->isDeletable()) {
            return response()->json(null, 403);
        }

        $message->update(['body' => '', 'deleted_at' => now()]);

        try {
            \Aaix\FilamentChatBubbles\Events\ChatMessageDeleted::dispatch($message);
        } catch (\Throwable) {
        }

        return response()->json(MessageSerializer::single($message));
    }

    public function markRead(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $message = ChatMessage::where('id', $request->input('message_id'))
            ->where('conversation_id', $request->input('conversation_id'))
            ->first();

        if (!$message) {
            return response()->json(['remaining' => -1]);
        }

        $participant = ChatParticipant::where('conversation_id', $message->conversation_id)
            ->where('user_id', $userId)
            ->first();

        if (!$participant || ($participant->last_read_at && $participant->last_read_at >= $message->created_at)) {
            return response()->json(['remaining' => -1]);
        }

        $participant->update(['last_read_at' => $message->created_at]);
        Cache::forget("fcb_unread_{$userId}");

        try {
            \Aaix\FilamentChatBubbles\Events\ChatMessageRead::dispatch($message->conversation_id, $userId, $participant->last_read_at->toISOString());
        } catch (\Throwable) {
        }

        return response()->json([
            'remaining' => $this->conversationUnreadCount($message->conversation_id, $userId),
        ]);
    }

    public function markReadAll(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $convId = (int) $request->input('conversation_id');

        $latestMessage = ChatMessage::where('conversation_id', $convId)
            ->latest('created_at')
            ->first();

        if (!$latestMessage) {
            return response()->json(['ok' => false]);
        }

        $participant = ChatParticipant::where('conversation_id', $convId)
            ->where('user_id', $userId)
            ->first();

        if ($participant) {
            $participant->update(['last_read_at' => $latestMessage->created_at]);
            Cache::forget("fcb_unread_{$userId}");

            try {
                \Aaix\FilamentChatBubbles\Events\ChatMessageRead::dispatch($convId, $userId, $participant->last_read_at->toISOString());
            } catch (\Throwable) {
            }
        }

        return response()->json(['ok' => true]);
    }

    public function toggleReaction(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $msgId = (int) $request->input('message_id');
        $emoji = $request->input('emoji');

        $message = ChatMessage::find($msgId);
        if (!$message || !ChatParticipant::where('conversation_id', $message->conversation_id)->where('user_id', $userId)->exists()) {
            return response()->json([], 403);
        }

        $existing = ChatReaction::where('message_id', $msgId)
            ->where('user_id', $userId)
            ->where('emoji', ChatReaction::encodeEmoji($emoji))
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            ChatReaction::create([
                'message_id' => $msgId,
                'user_id' => $userId,
                'emoji' => $emoji,
                'created_at' => now(),
            ]);
        }

        return response()->json(
            ChatReaction::where('message_id', $msgId)
                ->get()
                ->groupBy('emoji')
                ->map(fn ($r, $e) => [
                    'emoji' => $e,
                    'count' => $r->count(),
                    'reacted' => $r->contains('user_id', $userId),
                ])->values()
        );
    }

    public function dismissLinkPreview(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $messageId = (int) $request->input('message_id');
        $previewUrl = $request->input('url');

        $message = ChatMessage::where('id', $messageId)->where('user_id', $userId)->first();

        if (!$message || !$previewUrl) {
            return response()->json(null, 422);
        }

        $preview = $message->linkPreviews()->where('url', $previewUrl)->first();
        if ($preview) {
            $message->linkPreviews()->detach($preview->id);
        }

        return response()->json(['ok' => true]);
    }

    public function upload(Request $request): JsonResponse
    {
        $userId = Auth::id();
        if (!$userId) {
            return response()->json(null, 401);
        }

        $maxSize = config('filament-chat-bubbles.attachments.max_size', 10 * 1024 * 1024);
        $allowedMimes = config('filament-chat-bubbles.attachments.allowed_mimes', []);

        $request->validate([
            'file' => ['required', 'file', 'max:' . ($maxSize / 1024)],
            'conversation_id' => ['required', 'integer'],
        ]);

        $file = $request->file('file');

        if (!empty($allowedMimes) && !in_array($file->getMimeType(), $allowedMimes)) {
            return response()->json(['error' => __('File type not allowed')], 422);
        }

        $attachment = (new ChatAttachment())
            ->setUploadedFile($file);
        $attachment->uploaded_by = $userId;
        $attachment->created_at = now();
        $attachment->save();

        return response()->json([
            'id' => $attachment->id,
            'url' => $attachment->url(),
            'thumbnailUrl' => $attachment->thumbnailUrl(),
            'name' => $attachment->original_name,
            'size' => $attachment->humanSize(),
            'mime' => $attachment->mime_type,
            'mediaGroup' => $attachment->media_group,
            'isImage' => $attachment->isImage(),
        ]);
    }

    public function downloadAttachment(int $id)
    {
        $userId = Auth::id();
        $attachment = ChatAttachment::findOrFail($id);

        if (!$attachment->message_id) {
            if ($attachment->uploaded_by !== $userId) {
                abort(403);
            }
        } else {
            $isMember = ChatParticipant::where('conversation_id', $attachment->message->conversation_id)
                ->where('user_id', $userId)
                ->exists();
            if (!$isMember) {
                abort(403);
            }
        }

        return Storage::disk($attachment->disk)->download($attachment->uri(), $attachment->original_name);
    }

    public function createGroup(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $name = trim($request->input('name', ''));
        $memberIds = array_map('intval', $request->input('member_ids', []));

        if (!$userId || $name === '' || count($memberIds) < 1) {
            return response()->json(null, 422);
        }

        $allIds = array_unique(array_merge([$userId], $memberIds));
        $conversation = ChatConversation::createGroup($name, $allIds);

        return response()->json(['id' => $conversation->id]);
    }

    public function updateGroup(Request $request): JsonResponse
    {
        $convId = (int) $request->input('conversation_id');
        $conv = ChatConversation::find($convId);

        if (!$conv?->isGroup() || !ChatParticipant::where('conversation_id', $convId)->where('user_id', Auth::id())->exists()) {
            return response()->json(null, 422);
        }

        $name = trim($request->input('name', ''));
        if ($name !== '') {
            $conv->update(['name' => $name]);
        }

        return response()->json(['ok' => true]);
    }

    public function addGroupMember(Request $request): JsonResponse
    {
        $convId = (int) $request->input('conversation_id');
        $userId = (int) $request->input('user_id');
        $conv = ChatConversation::find($convId);

        if (!$conv?->isGroup() || !$userId || !ChatParticipant::where('conversation_id', $convId)->where('user_id', Auth::id())->exists()) {
            return response()->json(null, 422);
        }

        ChatParticipant::firstOrCreate([
            'conversation_id' => $convId,
            'user_id' => $userId,
        ]);

        return response()->json(['ok' => true]);
    }

    public function removeGroupMember(Request $request): JsonResponse
    {
        $convId = (int) $request->input('conversation_id');
        $userId = (int) $request->input('user_id');
        $conv = ChatConversation::find($convId);

        if (!$conv?->isGroup() || !$userId || $userId === Auth::id() || !ChatParticipant::where('conversation_id', $convId)->where('user_id', Auth::id())->exists()) {
            return response()->json(null, 422);
        }

        ChatParticipant::where('conversation_id', $convId)
            ->where('user_id', $userId)
            ->delete();

        return response()->json(['ok' => true]);
    }

    public function search(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $q = trim($request->input('q', ''));
        $convId = $request->input('conversation_id') ? (int) $request->input('conversation_id') : null;

        if (!$userId || mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');

        $myConvIds = ChatParticipant::where('user_id', $userId)->pluck('conversation_id');

        $query = ChatMessage::whereIn('conversation_id', $myConvIds)
            ->whereNull('deleted_at')
            ->with(['user', 'conversation']);

        if ($convId) {
            $query->where('conversation_id', $convId);
        }

        $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $q);
        $query->where('body', 'LIKE', '%' . $escaped . '%');

        $results = $query->latest('created_at')->limit(50)->get();

        $escaped = htmlspecialchars($q, ENT_QUOTES, 'UTF-8');
        $pattern = '/(' . preg_quote($q, '/') . ')/iu';

        $data = $results->map(function ($msg) use ($userId, $nameAttr, $avatarAttr, $pattern, $escaped) {
            $body = htmlspecialchars($msg->body, ENT_QUOTES, 'UTF-8');
            $highlighted = preg_replace($pattern, '<mark>$1</mark>', $body);

            $conv = $msg->conversation;
            $isGroup = $conv->isGroup();
            $convName = $isGroup
                ? ($conv->name ?: __('Group'))
                : ($conv->otherParticipant($userId)?->user?->$nameAttr ?? '');

            return [
                'messageId' => $msg->id,
                'conversationId' => $msg->conversation_id,
                'conversationName' => $convName,
                'isGroup' => $isGroup,
                'body' => $highlighted,
                'rawBody' => Str::limit($msg->body, 100),
                'userName' => $msg->user?->$nameAttr ?? '',
                'avatar' => $msg->user?->$avatarAttr ?? '',
                'timestamp' => $msg->created_at?->toIso8601String(),
                'isOwn' => $msg->user_id === $userId,
            ];
        });

        return response()->json($data);
    }

    public function startConversation(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $otherUserId = (int) $request->input('user_id');

        if (!$userId || !$otherUserId || $userId === $otherUserId) {
            return response()->json(null, 422);
        }

        $conversation = ChatConversation::findOrCreateBetween($userId, $otherUserId);

        return response()->json(['id' => $conversation->id]);
    }

    public function onlineUsers(): JsonResponse
    {
        $threshold = now()->subMinutes(2);

        $presences = ChatUserPresence::where('last_seen_at', '>=', $threshold)->get();

        $result = [];
        foreach ($presences as $p) {
            $result[$p->user_id] = ['idle' => $p->is_idle];
        }

        return response()->json($result);
    }

    public function heartbeat(): JsonResponse
    {
        if (!Auth::id()) {
            return response()->json(null, 401);
        }

        ChatUserPresence::updateOrCreate(
            ['user_id' => Auth::id()],
            ['last_seen_at' => now(), 'is_idle' => false]
        );

        return response()->json(null, 204);
    }

    public function heartbeatIdle(): JsonResponse
    {
        if (!Auth::id()) {
            return response()->json(null, 401);
        }

        ChatUserPresence::updateOrCreate(
            ['user_id' => Auth::id()],
            ['last_seen_at' => now(), 'is_idle' => true]
        );

        return response()->json(null, 204);
    }

    private function conversationUnreadCount(int $conversationId, int $userId): int
    {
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
}
