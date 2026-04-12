<?php

namespace Aaix\FilamentChatBubbles\Notifications;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewChatMessageNotification extends Notification
{
    public function __construct(
        public ChatMessage $message,
    ) {}

    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
        $senderName = $this->message->user?->$nameAttr ?? __('Someone');
        $conv = $this->message->conversation;
        $title = $conv?->isGroup()
            ? ($conv->name ?: $senderName)
            : $senderName;

        return (new WebPushMessage)
            ->title($title)
            ->icon('/favicon.ico')
            ->body(\Illuminate\Support\Str::limit($this->message->body, 100))
            ->action(__('Open'), 'open_chat')
            ->data([
                'url' => '/admin',
                'conversationId' => $this->message->conversation_id,
                'type' => 'fcb_message',
            ])
            ->options(['TTL' => 86400]);
    }
}
