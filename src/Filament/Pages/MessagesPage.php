<?php

namespace Aaix\FilamentChatBubbles\Filament\Pages;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Models\ChatParticipant;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class MessagesPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'messages';

    protected ?string $heading = '';

    protected string $view = 'filament-chat-bubbles::pages.messages';

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    public static function getNavigationLabel(): string
    {
        return __('Messages');
    }

    public function getTitle(): string
    {
        return __('Messages');
    }

    public static function getNavigationBadge(): ?string
    {
        $userId = Auth::id();
        if (!$userId) {
            return null;
        }

        $participants = ChatParticipant::where('user_id', $userId)->get(['conversation_id', 'last_read_at']);
        $total = 0;
        foreach ($participants as $p) {
            $query = ChatMessage::where('conversation_id', $p->conversation_id)
                ->where('user_id', '!=', $userId);
            if ($p->last_read_at) {
                $query->where('created_at', '>', $p->last_read_at);
            }
            $total += $query->count();
        }

        return $total > 0 ? (string) $total : null;
    }
}
