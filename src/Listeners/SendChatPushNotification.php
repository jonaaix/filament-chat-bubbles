<?php

namespace Aaix\FilamentChatBubbles\Listeners;

use Aaix\FilamentChatBubbles\Events\ChatMessageSent;
use Aaix\FilamentChatBubbles\Notifications\NewChatMessageNotification;

class SendChatPushNotification
{
    public function handle(ChatMessageSent $event): void
    {
        $message = $event->message;
        $recipients = $message->conversation
            ->participants()
            ->where('user_id', '!=', $message->user_id)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter();

        foreach ($recipients as $user) {
            if ($user->pushSubscriptions()->exists()) {
                $user->notify(new NewChatMessageNotification($message));
            }
        }
    }
}
