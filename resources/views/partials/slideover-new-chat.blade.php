<div x-show="$store.fcb.view === 'new'" x-cloak
    x-transition:enter="transition ease-out duration-120"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-75"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
>
    <div class="mb-3">
        <input type="text" x-model="$store.fcb.newQ" placeholder="{{ __('Search users...') }}"
            class="fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
    </div>
    <div class="space-y-0.5 overflow-y-auto" style="max-height: calc(100vh - 180px);">
        <template x-for="user in $store.fcb.users.filter(u => !$store.fcb.newQ || u.name.toLowerCase().includes($store.fcb.newQ.toLowerCase()))" :key="user.id">
            <button
                x-on:click="$store.fcb.chatName = user.name; $store.fcb.chatAvatar = user.avatar; $store.fcb.chatInitials = user.initials; $store.fcb.chatId = null; $store.fcb.view = 'chat'; $wire.startConversation(user.id).then(id => { if (id) { $store.fcb.chatId = id; fcbLoad.messages(id); } })"
                type="button"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
            >
                <template x-if="user.avatar">
                    <img :src="user.avatar" :alt="user.name" class="rounded-full object-cover shrink-0" style="width: 36px; height: 36px;" />
                </template>
                <template x-if="!user.avatar">
                    <span class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold shrink-0 dark:bg-primary-900 dark:text-primary-400" style="width: 36px; height: 36px; font-size: 13px;" x-text="user.initials"></span>
                </template>
                <span class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="user.name"></span>
            </button>
        </template>
    </div>
</div>
