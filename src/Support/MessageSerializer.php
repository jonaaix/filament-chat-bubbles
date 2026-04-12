<?php

namespace Aaix\FilamentChatBubbles\Support;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MessageSerializer
{
    public static function single(ChatMessage $message, ?int $viewerId = null, ?array $othersLastRead = null): array
    {
        $viewerId ??= Auth::id();
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');
        $isOwn = $message->user_id === $viewerId;

        $readByAll = false;
        if ($isOwn && $othersLastRead !== null && !empty($othersLastRead) && $message->created_at) {
            $readByAll = collect($othersLastRead)->every(fn ($ts) => $ts !== null && $ts >= $message->created_at);
        }

        return [
            'id' => $message->id,
            'userId' => $message->user_id,
            'body' => $message->isDeleted() ? '' : $message->body,
            'timestamp' => $message->created_at?->toIso8601String(),
            'isOwn' => $isOwn,
            'name' => $message->user?->$nameAttr ?? '',
            'avatar' => $message->user?->$avatarAttr ?? '',
            'reactions' => [],
            'editedAt' => $message->edited_at?->format('H:i'),
            'deletedAt' => $message->deleted_at?->format('H:i'),
            'isEditable' => $isOwn && $message->isEditable(),
            'isDeletable' => $isOwn && $message->isDeletable(),
            'readByAll' => $readByAll,
            'replyTo' => static::serializeReplyTo($message, $nameAttr),
            'linkPreviews' => static::serializeLinkPreviews($message),
            'attachments' => static::serializeAttachments($message),
        ];
    }

    public static function withReactions(ChatMessage $message, ?int $viewerId = null, ?array $othersLastRead = null): array
    {
        $viewerId ??= Auth::id();
        $data = static::single($message, $viewerId, $othersLastRead);
        if (!$message->isDeleted()) {
            $data['reactions'] = $message->reactions->groupBy('emoji')->map(fn ($r, $emoji) => [
                'emoji' => $emoji,
                'count' => $r->count(),
                'reacted' => $r->contains('user_id', $viewerId),
            ])->values()->toArray();
        }

        return $data;
    }

    protected static function serializeReplyTo(ChatMessage $message, string $nameAttr): ?array
    {
        $reply = $message->replyTo;
        if (!$reply) {
            return null;
        }

        return [
            'id' => $reply->id,
            'userId' => $reply->user_id,
            'name' => $reply->user?->$nameAttr ?? '',
            'body' => $reply->isDeleted()
                ? __('This message was deleted')
                : Str::limit($reply->body, 80),
        ];
    }

    protected static function serializeLinkPreviews(ChatMessage $message): array
    {
        if ($message->isDeleted() || !$message->relationLoaded('linkPreviews')) {
            return [];
        }

        return $message->linkPreviews->map(fn ($lp) => [
            'url' => $lp->url,
            'title' => $lp->title,
            'description' => $lp->description,
            'image' => $lp->image_url,
            'siteName' => $lp->site_name,
            'favicon' => $lp->favicon_url,
            'domain' => $lp->domain(),
        ])->toArray();
    }

    protected static function serializeAttachments(ChatMessage $message): array
    {
        if ($message->isDeleted() || !$message->relationLoaded('attachments')) {
            return [];
        }

        return $message->attachments->map(fn ($a) => [
            'id' => $a->id,
            'url' => $a->url(),
            'thumbnailUrl' => $a->thumbnailUrl(),
            'name' => $a->original_name,
            'size' => $a->humanSize(),
            'mime' => $a->mime_type,
            'mediaGroup' => $a->media_group,
            'isImage' => $a->isImage(),
        ])->toArray();
    }

    public static function addShowDates(array &$messages): void
    {
        for ($i = 0; $i < count($messages); $i++) {
            $dateA = substr($messages[$i]['timestamp'] ?? '', 0, 10);
            $dateB = isset($messages[$i + 1]) ? substr($messages[$i + 1]['timestamp'] ?? '', 0, 10) : null;
            $messages[$i]['showDate'] = $dateB !== null && $dateA !== $dateB;
        }
    }
}
