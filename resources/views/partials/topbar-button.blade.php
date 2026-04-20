<template x-teleport="#fcb-topbar-trigger">
    <div class="relative">
        <x-filament::icon-button
            color="gray"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight"
            icon-size="lg"
            :label="__('Messages')"
            x-on:click="$dispatch('open-modal', { id: 'fcb-message-center' }); $dispatch('fcb-load-conversations'); $dispatch('fcb-load-users'); fcbRegisterPush()"
        />
        <span
            x-show="$store.fcb.totalUnread > 0"
            x-text="$store.fcb.totalUnread"
            x-cloak
            class="absolute -top-2 -right-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white ring-2 ring-white dark:ring-gray-900 pointer-events-none"
        ></span>
    </div>
</template>