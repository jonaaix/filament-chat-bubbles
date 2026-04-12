<template x-if="!msg.deletedAt && msg.reactions?.length">
    <div :class="msg.isOwn ? 'mr-2 flex justify-end' : 'ml-2 flex justify-start'" class="fcb-reactions -mt-2">
        <div class="flex items-center gap-0.5 flex-wrap">
            <template x-for="r in msg.reactions" :key="r.emoji">
                <button x-on:click="fcbToggleReaction(msg, r.emoji)" type="button" class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 shadow-sm transition" :class="r.reacted ? 'bg-primary-50 dark:bg-primary-900/40' : 'bg-white dark:bg-gray-700'">
                    <span class="text-lg leading-none" x-text="r.emoji"></span>
                    <span x-show="r.count > 1" class="text-[11px] font-medium text-gray-500 dark:text-gray-400" x-text="r.count"></span>
                </button>
            </template>
        </div>
    </div>
</template>
