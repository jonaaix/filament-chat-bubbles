@if(config('filament-chat-bubbles.features.reactions', true))
<template x-if="!msg.deletedAt">
    <button x-on:click.stop="showEmojis = !showEmojis; showMenu = false" type="button" class="flex h-6 w-6 items-center justify-center rounded-full bg-gray-100 text-xs hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 transition">&#9786;</button>
</template>
@endif
