<?php

namespace Aaix\FilamentChatBubbles;

use Aaix\FilamentChatBubbles\Filament\Pages\MessagesPage;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

class ChatBubblesPlugin implements Plugin
{
    public function getId(): string
    {
        return 'filament-chat-bubbles';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public function register(Panel $panel): void
    {
        if (config('filament-chat-bubbles.features.messages_page', true)) {
            $panel->pages([MessagesPage::class]);
        }
    }

    public function boot(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::GLOBAL_SEARCH_AFTER,
            fn (): string => Blade::render('<div id="fcb-topbar-trigger" class="flex items-center"></div>'),
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): string => Blade::render('@persist("chat-bubbles") @livewire("chat-bubbles") @endpersist'),
        );
    }
}
