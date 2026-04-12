@props(['convIdExpr' => '$store.fcb.chatId'])

<template x-if="!msg.deletedAt">
    <div class="relative">
        <button x-on:click.stop="showMenu = !showMenu; showEmojis = false" type="button" class="flex h-6 w-6 items-center justify-center rounded-full bg-gray-100 text-xs hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::EllipsisVertical" class="h-3 w-3" />
        </button>
        <div x-show="showMenu" x-on:click.away="showMenu = false" x-transition :class="msg.isOwn ? 'left-0' : 'right-0'" class="fcb-msg-menu absolute min-w-32 rounded-lg bg-white py-1 shadow-lg ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700" style="bottom: 100%; margin-bottom: 4px;">
            @if(config('filament-chat-bubbles.features.replies', true))
            <button x-on:click.stop="showMenu = false; $store.fcb.setReply(msg, {{ $convIdExpr }})" type="button" class="flex w-full items-center gap-2 px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/50">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft" class="h-3 w-3" />
                {{ __('Reply') }}
            </button>
            @endif
            @if(config('filament-chat-bubbles.features.editing', true))
            <template x-if="msg.isOwn && msg.isEditable">
                <button x-on:click.stop="showMenu = false; $store.fcb.startEditing(msg, {{ $convIdExpr }})" type="button" class="flex w-full items-center gap-2 px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare" class="h-3 w-3" />
                    {{ __('Edit') }}
                </button>
            </template>
            @endif
            @if(config('filament-chat-bubbles.features.deleting', true))
            <template x-if="msg.isOwn && msg.isDeletable">
                <button x-on:click.stop="showMenu = false; confirmDelete = true" type="button" class="flex w-full items-center gap-2 px-3 py-1.5 text-xs text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedTrash" class="h-3 w-3" />
                    {{ __('Delete') }}
                </button>
            </template>
            @endif
        </div>
    </div>
</template>
