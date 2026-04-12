@props(['avatarSize' => 28])

<template x-if="$store.fcb.chatIsGroup">
    @include('filament-chat-bubbles::components.alpine-group-avatar', ['membersExpr' => '$store.fcb.conversations.find(c => c.id === $store.fcb.chatId)?.members', 'size' => $avatarSize])
</template>
<template x-if="!$store.fcb.chatIsGroup">
    @include('filament-chat-bubbles::components.alpine-avatar', [
        'avatarExpr' => '$store.fcb.chatAvatar',
        'nameExpr' => '$store.fcb.chatName',
        'initialsExpr' => '$store.fcb.chatInitials',
        'userIdExpr' => '$store.fcb.conversations.find(c => c.id === $store.fcb.chatId)?.otherUserId',
        'size' => $avatarSize,
        'showPresence' => true,
    ])
</template>
<div class="min-w-0">
    <span class="block text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="$store.fcb.chatName"></span>
    <template x-if="!$store.fcb.chatIsGroup && $store.fcb.chatId">
        <span class="block text-[11px] text-gray-400 dark:text-gray-500 truncate" x-text="(() => { const c = $store.fcb.conversations.find(c => c.id === $store.fcb.chatId); const p = $store.fcb.presenceStatus(c?.otherUserId); return p === 'online' ? '{{ __('online') }}' : p === 'idle' ? '{{ __('away') }}' : fcbLastSeen(c?.lastSeenAt); })()"></span>
    </template>
    <template x-if="$store.fcb.chatIsGroup && $store.fcb.chatId">
        <span class="block text-[11px] text-gray-400 dark:text-gray-500 truncate" x-text="(() => { const c = $store.fcb.conversations.find(c => c.id === $store.fcb.chatId); const ids = c?.memberIds || []; const on = ids.filter(id => $store.fcb.presenceStatus(id) === 'online').length; return c?.memberCount + ' {{ __('members') }}' + (on ? ', ' + on + ' {{ __('online') }}' : ''); })()"></span>
    </template>
</div>
