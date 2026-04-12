@props(['messagesExpr', 'isGroupExpr' => 'false', 'convIdExpr' => '$store.fcb.chatId'])

<template x-for="msg in ({{ $messagesExpr }})" :key="msg.id">
    <div>
    <div class="fcb-msg group flex" :class="msg.isOwn ? 'justify-end' : 'justify-start'" :data-msg-id="msg.id" :data-msg-own="msg.isOwn ? 'true' : 'false'" x-data="{ showEmojis: false, showMenu: false, confirmDelete: false, swipeX: 0, swiping: false }" :style="(showMenu || showEmojis || confirmDelete) ? 'z-index: 99; position: relative;' : ''"
        x-on:touchstart.passive="if (msg.deletedAt) return; const t = $event.touches[0]; swipeX = 0; swiping = false; $el._swipeStartX = t.clientX; $el._swipeStartY = t.clientY; $el._swipeLocked = false;"
        x-on:touchmove.passive="if (msg.deletedAt || $el._swipeLocked === undefined) return; const t = $event.touches[0]; const dx = t.clientX - $el._swipeStartX; const dy = t.clientY - $el._swipeStartY; if (!$el._swipeLocked && Math.abs(dy) > Math.abs(dx) && Math.abs(dy) > 8) { $el._swipeLocked = true; return; } if (!$el._swipeLocked && Math.abs(dx) > 8) swiping = true; if (swiping) swipeX = Math.max(0, Math.min(60, dx));"
        x-on:touchend="if (swiping && swipeX >= 40 && !msg.deletedAt) $store.fcb.setReply(msg, {{ $convIdExpr }}); swipeX = 0; swiping = false;"
    >
        <div x-show="swiping && swipeX > 8" class="fcb-swipe-indicator flex items-center self-center mr-1 transition-opacity" :style="'opacity:' + Math.min(1, swipeX / 40)">
            <div class="flex h-7 w-7 items-center justify-center rounded-full bg-primary-100 text-primary-500 dark:bg-primary-900/40 dark:text-primary-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft" class="h-3.5 w-3.5" />
            </div>
        </div>
        <div class="relative max-w-[80%]" :style="swiping ? 'transform: translateX(' + swipeX + 'px); transition: none;' : 'transform: translateX(0); transition: transform 0.2s ease;'">
            <template x-if="!msg.isOwn && {{ $isGroupExpr }}">
                <div class="flex items-center gap-1.5 mb-0.5">
                    <template x-if="msg.avatar">
                        <img :src="msg.avatar" :alt="msg.name" class="rounded-full object-cover" style="width:20px;height:20px;" />
                    </template>
                    <template x-if="!msg.avatar && msg.name">
                        <span class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width:20px;height:20px;font-size:8px;" x-text="msg.name.split(' ').map(w => w[0]?.toUpperCase()).slice(0,2).join('')"></span>
                    </template>
                    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400" x-text="msg.name"></span>
                </div>
            </template>
            <div :class="msg.isOwn ? 'left-0 -translate-x-full' : 'right-0 translate-x-full flex-row-reverse'" class="fcb-msg-actions absolute top-1/2 -translate-y-1/2 px-1 opacity-0 group-hover:opacity-100 transition-opacity flex items-center gap-0.5">
                @include('filament-chat-bubbles::components.msg-menu', ['convIdExpr' => $convIdExpr])
                @include('filament-chat-bubbles::components.emoji-picker')
            </div>
            <div x-show="showEmojis" x-on:click.away="showEmojis = false" x-transition :class="msg.isOwn ? 'right-0' : 'left-0'" class="fcb-emoji-picker absolute bottom-full mb-1 z-10 flex items-center gap-0.5 rounded-full bg-white px-1.5 py-1 shadow-lg ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                <template x-for="emoji in ['👍','❤️','😂','😮','😢','🙏','✅']">
                    <button x-on:click="fcbToggleReaction(msg, emoji)" type="button" class="flex h-7 w-7 items-center justify-center rounded-full text-base hover:bg-gray-100 dark:hover:bg-gray-700 transition" x-text="emoji"></button>
                </template>
            </div>
            <div class="fcb-msg-bubble rounded-2xl px-3 py-1.5 text-sm transition-all duration-500"
                :class="[
                    msg.deletedAt ? 'bg-gray-50 dark:bg-gray-800/50' : (msg.isOwn ? 'bg-primary-50 text-primary-900 dark:bg-primary-500/15 dark:text-primary-100 rounded-br-sm' : 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100 rounded-bl-sm'),
                    msg.fresh ? 'ring-2 ring-primary-300 dark:ring-primary-500/40' : ''
                ]"
            >
                <template x-if="msg.replyTo">
                    <button x-on:click="fcbScrollToMessage({{ $convIdExpr }}, msg.replyTo.id, $el.closest('.fcb-message-list'))" type="button" class="fcb-reply-quote flex w-full text-left mb-1 rounded-lg border-l-4 border-primary-400 dark:border-primary-500 px-2 py-1 cursor-pointer transition" :class="msg.isOwn ? 'bg-primary-100/60 dark:bg-primary-500/10 hover:bg-primary-100 dark:hover:bg-primary-500/20' : 'bg-gray-200/60 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700'">
                        <div class="min-w-0">
                            <span class="block text-[11px] font-semibold text-primary-600 dark:text-primary-400 truncate" x-text="msg.replyTo.name"></span>
                            <span class="block text-[12px] text-gray-500 dark:text-gray-400 truncate" x-text="msg.replyTo.body"></span>
                        </div>
                    </button>
                </template>
                <div class="flex items-end gap-2">
                    <template x-if="msg.deletedAt">
                        <p class="whitespace-pre-wrap flex-1 italic text-gray-400 dark:text-gray-500">{{ __('This message was deleted') }}</p>
                    </template>
                    <template x-if="!msg.deletedAt">
                        <div class="fcb-md flex-1" style="overflow-wrap: break-word; word-break: break-word;" x-html="fcbMarkdown(msg.body)"></div>
                    </template>
                    <span class="text-[10px] shrink-0 self-end flex items-center gap-0.5" :class="msg.isOwn ? 'text-primary-400 dark:text-primary-400/60' : 'text-gray-400 dark:text-gray-500'">
                        <template x-if="msg.editedAt && !msg.deletedAt"><span class="italic">{{ __('edited') }}</span></template>
                        <span x-text="msg.time"></span>
                        <template x-if="msg.isOwn && !msg.deletedAt && fcbCanEditOrDelete(msg)">
                            <span class="inline-flex -space-x-2" :class="msg.readByAll ? 'text-blue-500' : ''">
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" class="h-3 w-3" />
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" class="h-3 w-3" />
                            </span>
                        </template>
                    </span>
                </div>
                @include('filament-chat-bubbles::components.link-preview')
                @include('filament-chat-bubbles::components.attachment-preview')
            </div>
            <div x-show="confirmDelete" x-on:click.away="confirmDelete = false" class="fcb-delete-confirm flex items-center gap-2 mt-1 text-xs" :class="msg.isOwn ? 'justify-end' : 'justify-start'">
                <span class="text-gray-400 dark:text-gray-500">{{ __('Delete?') }}</span>
                <button x-on:click.stop="confirmDelete = false; fcbDeleteMessage({{ $convIdExpr }}, msg.id)" type="button" class="text-red-500 hover:text-red-600 dark:text-red-400 font-medium transition">{{ __('Yes') }}</button>
                <button x-on:click.stop="confirmDelete = false" type="button" class="text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 font-medium transition">{{ __('No') }}</button>
            </div>
            @include('filament-chat-bubbles::components.reaction-badges')
        </div>
    </div>
    <div x-show="msg.showDate" class="fcb-date-separator flex items-center gap-3 py-2">
        <div class="flex-1 border-t border-gray-200 dark:border-gray-700"></div>
        <span class="text-[11px] font-medium text-gray-400 dark:text-gray-500 whitespace-nowrap" x-text="msg.date"></span>
        <div class="flex-1 border-t border-gray-200 dark:border-gray-700"></div>
    </div>
    </div>
</template>
