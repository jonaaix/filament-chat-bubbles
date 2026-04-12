<?php

namespace Aaix\FilamentChatBubbles\Livewire;

use Aaix\FilamentChatBubbles\Livewire\Concerns\HandlesBubbles;
use Aaix\FilamentChatBubbles\Livewire\Concerns\HandlesGroups;
use Aaix\FilamentChatBubbles\Livewire\Concerns\HandlesNotifications;
use Aaix\FilamentChatBubbles\Livewire\Concerns\HandlesReactions;
use Aaix\FilamentChatBubbles\Livewire\Concerns\HandlesSidebar;
use Aaix\FilamentChatBubbles\Livewire\Concerns\QueriesData;
use Aaix\FilamentChatBubbles\Livewire\Concerns\SerializesData;
use Livewire\Component;

class ChatBubbles extends Component
{
    use HandlesBubbles;
    use HandlesGroups;
    use HandlesNotifications;
    use HandlesReactions;
    use HandlesSidebar;
    use QueriesData;
    use SerializesData;

    public array $openBubbles = [];
    public ?int $sidebarConversation = null;
    public string $messageText = '';
    public string $sidebarMessageText = '';
    public int $sidebarPage = 1;
    public bool $sidebarHasMore = true;

    public function render()
    {
        return view('filament-chat-bubbles::livewire.chat-bubbles');
    }
}
