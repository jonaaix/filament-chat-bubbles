<?php

namespace Aaix\FilamentChatBubbles;

use Aaix\FilamentChatBubbles\Events\ChatMessageSent;
use Aaix\FilamentChatBubbles\Http\ChatApiController;
use Aaix\FilamentChatBubbles\Listeners\SendChatPushNotification;
use Aaix\FilamentChatBubbles\Livewire\ChatBubbles;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ChatBubblesServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-chat-bubbles';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasMigrations([
                'create_fcb_conversations_table',
                'create_fcb_participants_table',
                'create_fcb_messages_table',
                'create_fcb_reactions_table',
                'add_group_fields_to_fcb_conversations_table',
                'add_edit_delete_to_fcb_messages_table',
            ]);
    }

    public function packageBooted(): void
    {
        Livewire::component('chat-bubbles', ChatBubbles::class);

        FilamentAsset::register([
            Js::make('fcb-emoji-picker', 'https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js')->module(),
        ], 'aaix/filament-chat-bubbles');

        Broadcast::channel('fcb.user.{id}', fn ($user, $id) => (int) $user->id === (int) $id);

        Broadcast::channel('fcb.presence', fn ($user) => [
            'id' => $user->id,
            'name' => $user->{config('filament-chat-bubbles.user_name_attribute', 'name')},
        ]);

        Event::listen(ChatMessageSent::class, SendChatPushNotification::class);

        Route::middleware(['web', 'throttle:120,1'])->prefix('fcb')->group(function () {
            Route::get('conversations', [ChatApiController::class, 'conversations']);
            Route::get('messages', [ChatApiController::class, 'messages']);
            Route::get('users', [ChatApiController::class, 'users']);
            Route::get('group-members', [ChatApiController::class, 'groupMembers']);
            Route::post('typing', [ChatApiController::class, 'typing']);
            Route::post('send-message', [ChatApiController::class, 'sendMessage']);
            Route::patch('edit-message', [ChatApiController::class, 'editMessage']);
            Route::patch('delete-message', [ChatApiController::class, 'deleteMessage']);
            Route::post('mark-read', [ChatApiController::class, 'markRead']);
            Route::post('mark-read-all', [ChatApiController::class, 'markReadAll']);
            Route::post('toggle-reaction', [ChatApiController::class, 'toggleReaction']);
            Route::post('dismiss-link-preview', [ChatApiController::class, 'dismissLinkPreview']);
            Route::post('upload', [ChatApiController::class, 'upload']);
            Route::get('attachment/{id}', [ChatApiController::class, 'downloadAttachment']);
            Route::post('start-conversation', [ChatApiController::class, 'startConversation']);
            Route::post('create-group', [ChatApiController::class, 'createGroup']);
            Route::patch('update-group', [ChatApiController::class, 'updateGroup']);
            Route::post('add-group-member', [ChatApiController::class, 'addGroupMember']);
            Route::post('remove-group-member', [ChatApiController::class, 'removeGroupMember']);
            Route::get('search', [ChatApiController::class, 'search']);
            Route::get('online-users', [ChatApiController::class, 'onlineUsers']);
            Route::post('heartbeat', [ChatApiController::class, 'heartbeat']);
            Route::post('heartbeat-idle', [ChatApiController::class, 'heartbeatIdle']);
        });

        $this->publishes([
            __DIR__ . '/../resources/assets' => public_path('vendor/filament-chat-bubbles'),
        ], 'filament-chat-bubbles-assets');

        $assetsPath = __DIR__ . '/../resources/assets';
        $publicPath = public_path('vendor/filament-chat-bubbles');
        if (!is_dir($publicPath) && is_dir($assetsPath)) {
            @mkdir($publicPath, 0755, true);
            foreach (glob($assetsPath . '/*') as $file) {
                @copy($file, $publicPath . '/' . basename($file));
            }
        }

        $distPath = __DIR__ . '/../resources/dist/chat-bubbles.css';
        if (file_exists($distPath)) {
            FilamentAsset::register([
                Css::make('chat-bubbles', $distPath),
            ], package: 'aaix/filament-chat-bubbles');
        }
    }
}
