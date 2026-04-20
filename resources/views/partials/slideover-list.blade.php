<div x-show="$store.fcb.view === 'list'"
    x-transition:enter="transition ease-out duration-120"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-75"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
>
    <div class="mb-3">
        <input type="text" x-model="$store.fcb.filterQ" placeholder="{{ __('Filter...') }}"
            class="fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
    </div>

    {{-- Users Presence Bar --}}
    <div class="mb-3 -mx-1">
        <div class="flex gap-2 overflow-x-auto pb-1 px-1 slim-scrollbar">
            <template x-for="user in $store.fcb.users.slice().sort((a, b) => {
                const order = { online: 0, idle: 1, offline: 2 };
                return order[$store.fcb.presenceStatus(a.id)] - order[$store.fcb.presenceStatus(b.id)];
            })" :key="user.id">
                <button
                    x-on:click="$wire.startConversation(user.id).then(id => { if (id) { $store.fcb.chatId = id; $store.fcb.chatName = user.name; $store.fcb.chatAvatar = user.avatar; $store.fcb.chatInitials = user.initials; $store.fcb.chatIsGroup = false; $store.fcb.view = 'chat'; fcbLoad.messages(id); } })"
                    type="button"
                    class="flex flex-col items-center gap-1 shrink-0 w-14"
                    :title="user.name + ' — ' + $store.fcb.presenceStatus(user.id)"
                >
                    <span class="relative inline-flex shrink-0" style="width:40px;height:40px;">
                        <template x-if="user.avatar">
                            <img :src="user.avatar" :alt="user.name" class="rounded-full object-cover" style="width:40px;height:40px;" />
                        </template>
                        <template x-if="!user.avatar">
                            <span class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width:40px;height:40px;font-size:14px;" x-text="user.initials"></span>
                        </template>
                        <span
                            :class="{
                                'bg-green-500': $store.fcb.presenceStatus(user.id) === 'online',
                                'bg-amber-400': $store.fcb.presenceStatus(user.id) === 'idle',
                                'bg-gray-400': $store.fcb.presenceStatus(user.id) === 'offline',
                            }"
                            class="absolute -bottom-0.5 -right-0.5 block rounded-full ring-2 ring-white dark:ring-gray-900"
                            style="width:10px;height:10px;"
                        ></span>
                    </span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400 truncate w-full text-center" x-text="user.name.split(' ')[0]"></span>
                </button>
            </template>
            <div x-show="$store.fcb.users.length === 0" class="text-xs text-gray-400 px-2 py-2 w-full text-center">
                {{ __('No users') }}
            </div>
        </div>
    </div>

    <div x-show="$store.fcb.totalUnread > 0" class="mb-2 flex justify-end">
        <button x-on:click="
            const convIds = Object.keys($store.fcb.unread).filter(id => $store.fcb.unread[id] > 0);
            convIds.forEach(id => fcbApiPost('mark-read-all', { conversation_id: id }));
            $store.fcb.conversations.forEach(c => { $store.fcb.unread[c.id] = 0; });
            $store.fcb.totalUnread = 0;
        " type="button" class="text-xs text-primary-500 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300 transition">
            {{ __('Mark all as read') }}
        </button>
    </div>
    <div class="fcb-conversation-list space-y-0.5 overflow-y-auto slim-scrollbar" style="max-height: calc(100vh - 18rem);">
        <template x-for="conv in $store.fcb.conversations.filter(c => !$store.fcb.filterQ || c.name.toLowerCase().includes($store.fcb.filterQ.toLowerCase()))" :key="conv.id">
            <button
                x-on:click="fcbOpenConversation(conv); $store.fcb.view = 'chat'; $wire.openSidebarConversation(conv.id)"
                type="button"
                class="fcb-conversation-item flex w-full items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
            >
                {{-- Avatar: Group (stacked) --}}
                <template x-if="conv.isGroup && conv.members?.length">
                    <div class="relative shrink-0" style="width: 36px; height: 36px;">
                        <template x-for="(m, mi) in conv.members.slice(0, 2)" :key="mi">
                            <span class="absolute rounded-full ring-2 ring-white dark:ring-gray-900" :class="mi === 0 ? 'top-0 left-0' : 'bottom-0 right-0'" :style="'width:24px;height:24px;z-index:' + (2-mi)">
                                <template x-if="m.avatar">
                                    <img :src="m.avatar" class="rounded-full object-cover" style="width:24px;height:24px;" />
                                </template>
                                <template x-if="!m.avatar">
                                    <span class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width:24px;height:24px;font-size:9px;" x-text="m.initials"></span>
                                </template>
                            </span>
                        </template>
                    </div>
                </template>
                {{-- Avatar: Direct --}}
                <template x-if="!conv.isGroup">
                    @include('filament-chat-bubbles::components.alpine-avatar', [
                        'avatarExpr' => 'conv.avatar',
                        'nameExpr' => 'conv.name',
                        'initialsExpr' => 'conv.initials',
                        'userIdExpr' => 'conv.otherUserId',
                        'size' => 36,
                        'showPresence' => true,
                    ])
                </template>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="conv.name"></p>
                    <p x-show="($store.fcb.typing[conv.id] || []).length" class="text-xs text-primary-500 dark:text-primary-400 truncate">
                        <span x-text="($store.fcb.typing[conv.id] || []).map(t => t.name.split(' ')[0]).join(', ')"></span> {{ __('typing') }}<span class="fcb-typing-dot">.</span><span class="fcb-typing-dot">.</span><span class="fcb-typing-dot">.</span>
                    </p>
                    <p x-show="!($store.fcb.typing[conv.id] || []).length && $store.fcb.drafts[conv.id]" class="text-xs text-primary-500 dark:text-primary-400 truncate italic"><span class="font-medium not-italic">{{ __('Draft:') }}</span> <span x-text="$store.fcb.drafts[conv.id]"></span></p>
                    <p x-show="!($store.fcb.typing[conv.id] || []).length && !$store.fcb.drafts[conv.id] && conv.lastMsg" class="text-xs text-gray-500 dark:text-gray-400 truncate" x-text="conv.lastMsg"></p>
                </div>
                <div class="flex flex-col items-end gap-1 shrink-0">
                    <span x-show="conv.lastMsgAt" class="text-[10px] text-gray-400 dark:text-gray-500" x-text="conv.lastMsgAt"></span>
                    <span x-show="($store.fcb.unread[conv.id] || 0) > 0" x-on:click.stop="
                        fcbApiPost('mark-read-all', { conversation_id: conv.id }).then(data => {
                            if (data) {
                                const prev = $store.fcb.unread[conv.id] || 0;
                                $store.fcb.unread[conv.id] = 0;
                                $store.fcb.totalUnread = Math.max(0, $store.fcb.totalUnread - prev);
                            }
                        })
                    " role="button" class="fcb-unread-badge flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white cursor-pointer hover:bg-red-600 active:scale-90 transition" x-text="$store.fcb.unread[conv.id] || 0"></span>
                </div>
            </button>
        </template>
        <div x-show="!$store.fcb.loading.conversations && !$store.fcb.conversations.length" class="flex flex-col items-center justify-center py-12 text-gray-400">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight" class="h-12 w-12" />
            <p class="mt-3 text-sm">{{ __('No conversations yet') }}</p>
        </div>
    </div>
</div>
