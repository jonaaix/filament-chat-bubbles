<x-filament-panels::page>
    <style>
        /* Cross/Plus Pattern */
        .fcb-dot-bg { background-color: var(--gray-50, #f9fafb); background-image: url("data:image/svg+xml,%3Csvg width='20' height='20' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M10 6v8M6 10h8' stroke='%239ca3af' stroke-width='0.5' opacity='0.3'/%3E%3C/svg%3E"); background-size: 20px 20px; }
        .dark .fcb-dot-bg { background-color: var(--gray-950, #030712); background-image: url("data:image/svg+xml,%3Csvg width='20' height='20' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M10 6v8M6 10h8' stroke='%23374151' stroke-width='0.5' opacity='0.4'/%3E%3C/svg%3E"); }
    </style>
    <div x-data="{ sidebarView: 'list', newQ: '', groupQ: '' }" class="fcb-messages-page flex gap-0 -mx-8 -mt-8 -mb-8 overflow-hidden" style="height: calc(100dvh - 4rem);"
        x-init="fcbLoad.conversations(); fcbLoad.users();"
    >
        {{-- Sidebar --}}
        <div class="fcb-messages-sidebar w-96 shrink-0 border-r border-gray-200 dark:border-gray-700 flex flex-col bg-white dark:bg-gray-900 overflow-hidden">
            {{-- Sidebar Header: List --}}
            <div x-show="sidebarView === 'list'" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('Messages') }}</h2>
                    <button x-on:click="sidebarView = 'new'; newQ = ''; fcbLoad.users()" type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 active:scale-95 transition">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare" class="h-3.5 w-3.5" />
                        {{ __('New') }}
                    </button>
                </div>
                <input type="text" x-model="$store.fcb.filterQ" placeholder="{{ __('Search conversations...') }}" class="fi-input mt-3 w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
            </div>
            {{-- Sidebar Header: New Chat --}}
            <div x-show="sidebarView === 'new'" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <button x-on:click="sidebarView = 'list'" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 active:scale-90 transition">
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
                        </button>
                        <span class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('New Chat') }}</span>
                    </div>
                    <button x-on:click="$store.fcb.groupName = ''; $store.fcb.groupSelected = []; groupQ = ''; sidebarView = 'group'" type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 active:scale-95 transition">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUserGroup" class="h-3.5 w-3.5" />
                        {{ __('New Group') }}
                    </button>
                </div>
                <input type="text" x-model="newQ" placeholder="{{ __('Search users...') }}" class="fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
            </div>
            {{-- Sidebar Header: New Group --}}
            <div x-show="sidebarView === 'group'" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <button x-on:click="sidebarView = 'new'" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 active:scale-90 transition">
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
                        </button>
                        <span class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('New Group') }}</span>
                    </div>
                    <button
                        x-on:click="
                            if (!$store.fcb.groupName.trim() || $store.fcb.groupSelected.length < 2) return;
                            fcbApiPost('create-group', { name: $store.fcb.groupName.trim(), member_ids: $store.fcb.groupSelected }).then(r => {
                                if (r?.id) {
                                    $store.fcb.chatId = r.id;
                                    $store.fcb.chatIsGroup = true;
                                    $store.fcb.chatName = $store.fcb.groupName.trim();
                                    $store.fcb.chatAvatar = '';
                                    $store.fcb.chatInitials = '';
                                    sidebarView = 'list';
                                    fcbLoad.messages(r.id);
                                    fcbLoad.conversations();
                                }
                            });
                        "
                        :disabled="!$store.fcb.groupName.trim() || $store.fcb.groupSelected.length < 2"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-primary-500 px-2.5 py-1 text-xs font-medium text-white hover:bg-primary-600 active:scale-95 transition disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" class="h-3.5 w-3.5" />
                        {{ __('Create') }} (<span x-text="$store.fcb.groupSelected.length"></span>)
                    </button>
                </div>
                <input type="text" x-model="$store.fcb.groupName" placeholder="{{ __('Group name...') }}" class="fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 mb-2" />
                <div x-show="$store.fcb.groupSelected.length" class="flex flex-wrap gap-1.5 mb-2">
                    <template x-for="uid in $store.fcb.groupSelected" :key="uid">
                        <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 dark:bg-primary-500/15 dark:text-primary-300">
                            <span x-text="$store.fcb.users.find(u => u.id === uid)?.name || uid"></span>
                            <button x-on:click="$store.fcb.groupSelected = $store.fcb.groupSelected.filter(id => id !== uid)" type="button" class="text-primary-400 hover:text-primary-600">&times;</button>
                        </span>
                    </template>
                </div>
                <input type="text" x-model="groupQ" placeholder="{{ __('Search users...') }}" class="fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
            </div>

            <div class="flex-1 overflow-y-auto slim-scrollbar">

                {{-- Conversation List --}}
                <div x-show="sidebarView === 'list'" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-2 space-y-0.5">
                    
                    {{-- Users Presence Bar --}}
                    <div class="mb-3 -mx-1">
                        <div class="flex gap-2 overflow-x-auto pb-1 px-1 slim-scrollbar">
                            <template x-for="user in $store.fcb.users.slice().sort((a, b) => {
                                const order = { online: 0, idle: 1, offline: 2 };
                                return order[$store.fcb.presenceStatus(a.id)] - order[$store.fcb.presenceStatus(b.id)];
                            })" :key="user.id">
                                <button
                                    x-on:click="$store.fcb.chatName = user.name; $store.fcb.chatAvatar = user.avatar; $store.fcb.chatInitials = user.initials; $store.fcb.chatId = null; $store.fcb.chatIsGroup = false; fcbApiPost('start-conversation', { user_id: user.id }).then(r => { if (r?.id) { $store.fcb.chatId = r.id; fcbLoad.messages(r.id); fcbLoad.conversations(); } })"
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
                    
                    <div x-show="$store.fcb.totalUnread > 0" class="flex justify-end px-2 pb-1">
                        <button x-on:click="
                            const convIds = Object.keys($store.fcb.unread).filter(id => $store.fcb.unread[id] > 0);
                            convIds.forEach(id => fcbApiPost('mark-read-all', { conversation_id: id }));
                            $store.fcb.conversations.forEach(c => { $store.fcb.unread[c.id] = 0; });
                            $store.fcb.totalUnread = 0;
                        " type="button" class="text-xs text-primary-500 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300 transition">
                            {{ __('Mark all as read') }}
                        </button>
                    </div>
                    <template x-for="conv in $store.fcb.conversations.filter(c => !$store.fcb.filterQ || c.name.toLowerCase().includes($store.fcb.filterQ.toLowerCase()))" :key="conv.id">
                        <button
                            x-on:click="fcbOpenConversation(conv)"
                            type="button"
                            class="fcb-conversation-item flex w-full items-center gap-3 rounded-lg px-3 py-2.5 transition text-left"
                            :class="$store.fcb.chatId === conv.id ? 'bg-primary-50 dark:bg-primary-500/10' : 'hover:bg-gray-50 dark:hover:bg-gray-800/50'"
                        >
                            <template x-if="conv.isGroup && conv.members?.length">
                                @include('filament-chat-bubbles::components.alpine-group-avatar', ['membersExpr' => 'conv.members', 'size' => 40])
                            </template>
                            <template x-if="!conv.isGroup">
                                @include('filament-chat-bubbles::components.alpine-avatar', [
                                    'avatarExpr' => 'conv.avatar',
                                    'nameExpr' => 'conv.name',
                                    'initialsExpr' => 'conv.initials',
                                    'userIdExpr' => 'conv.otherUserId',
                                    'size' => 40,
                                    'showPresence' => true,
                                ])
                            </template>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="conv.name"></p>
                                    <span x-show="conv.lastMsgAt" class="text-[10px] text-gray-400 dark:text-gray-500 shrink-0 ml-2" x-text="conv.lastMsgAt"></span>
                                </div>
                                <div class="flex items-center justify-between mt-0.5">
                                    <p x-show="($store.fcb.typing[conv.id] || []).length" class="text-xs text-primary-500 dark:text-primary-400 truncate">
                                        <span x-text="($store.fcb.typing[conv.id] || []).map(t => t.name.split(' ')[0]).join(', ')"></span> {{ __('typing') }}<span class="fcb-typing-dot">.</span><span class="fcb-typing-dot">.</span><span class="fcb-typing-dot">.</span>
                                    </p>
                                    <p x-show="!($store.fcb.typing[conv.id] || []).length && $store.fcb.drafts[conv.id]" class="text-xs text-primary-500 dark:text-primary-400 truncate italic"><span class="font-medium not-italic">{{ __('Draft:') }}</span> <span x-text="$store.fcb.drafts[conv.id]"></span></p>
                                    <p x-show="!($store.fcb.typing[conv.id] || []).length && !$store.fcb.drafts[conv.id] && conv.lastMsg" class="text-xs text-gray-500 dark:text-gray-400 truncate" x-text="conv.lastMsg"></p>
                                    <span x-show="($store.fcb.unread[conv.id] || 0) > 0" class="fcb-unread-badge flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white shrink-0 ml-2" x-text="$store.fcb.unread[conv.id] || 0"></span>
                                </div>
                            </div>
                        </button>
                    </template>
                    <div x-show="$store.fcb.loading.conversations" class="flex items-center justify-center py-12">
                        <x-filament::loading-indicator class="h-5 w-5 text-gray-400" />
                    </div>
                    <div x-show="!$store.fcb.loading.conversations && !$store.fcb.conversations.length" class="flex flex-col items-center justify-center py-12 text-gray-400">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight" class="h-12 w-12" />
                        <p class="mt-3 text-sm">{{ __('No conversations yet') }}</p>
                    </div>
                </div>

                {{-- New Chat User List --}}
                <div x-show="sidebarView === 'new'" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-2 space-y-0.5">
                    <template x-for="user in ($store.fcb.users || []).filter(u => !newQ || u.name.toLowerCase().includes(newQ.toLowerCase()))" :key="user.id">
                        <button
                            x-on:click="$store.fcb.chatName = user.name; $store.fcb.chatAvatar = user.avatar; $store.fcb.chatInitials = user.initials; $store.fcb.chatId = null; sidebarView = 'list'; fcbApiPost('start-conversation', { user_id: user.id }).then(r => { if (r?.id) { $store.fcb.chatId = r.id; $store.fcb.chatIsGroup = false; fcbLoad.messages(r.id); fcbLoad.conversations(); } })"
                            type="button"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
                        >
                            @include('filament-chat-bubbles::components.alpine-avatar', [
                                'avatarExpr' => 'user.avatar',
                                'nameExpr' => 'user.name',
                                'initialsExpr' => 'user.initials',
                                'userIdExpr' => 'user.id',
                                'size' => 40,
                                'showPresence' => true,
                            ])
                            <span class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="user.name"></span>
                        </button>
                    </template>
                    <div x-show="$store.fcb.loading.users" class="flex items-center justify-center py-12">
                        <x-filament::loading-indicator class="h-5 w-5 text-gray-400" />
                    </div>
                </div>

                {{-- Group User Selection List --}}
                <div x-show="sidebarView === 'group'" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-2 space-y-0.5">
                    <template x-for="user in ($store.fcb.users || []).filter(u => !groupQ || u.name.toLowerCase().includes(groupQ.toLowerCase()))" :key="user.id">
                        <button
                            x-on:click="$store.fcb.groupSelected.includes(user.id) ? $store.fcb.groupSelected = $store.fcb.groupSelected.filter(id => id !== user.id) : $store.fcb.groupSelected.push(user.id)"
                            type="button"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
                            :class="$store.fcb.groupSelected.includes(user.id) ? 'bg-primary-50 dark:bg-primary-500/10' : ''"
                        >
                            @include('filament-chat-bubbles::components.alpine-avatar', [
                                'avatarExpr' => 'user.avatar',
                                'nameExpr' => 'user.name',
                                'initialsExpr' => 'user.initials',
                                'userIdExpr' => 'user.id',
                                'size' => 40,
                                'showPresence' => true,
                            ])
                            <span class="flex-1 text-sm font-medium text-gray-900 dark:text-white truncate" x-text="user.name"></span>
                            <x-filament::icon x-show="$store.fcb.groupSelected.includes(user.id)" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" class="h-4 w-4 text-primary-500 shrink-0" />
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Main: Chat Area --}}
        <div class="flex-1 flex flex-col bg-gray-50 dark:bg-gray-950 overflow-hidden relative"
            x-data="{ dropOver: false }"
            x-on:dragover.prevent="dropOver = true"
            x-on:dragleave.prevent="dropOver = false"
            x-on:drop.prevent="dropOver = false; const fi = $el.querySelector('[x-ref=fileInput]'); if (fi) { const dt = new DataTransfer(); [...$event.dataTransfer.files].forEach(f => dt.items.add(f)); fi.files = dt.files; fi.dispatchEvent(new Event('change')); }"
        >
            <div x-show="dropOver" class="absolute inset-0 z-20 flex items-center justify-center bg-primary-50/90 dark:bg-primary-900/50 border-2 border-dashed border-primary-400 dark:border-primary-500">
                <span class="text-base font-medium text-primary-600 dark:text-primary-400">{{ __('Drop files here') }}</span>
            </div>
            <template x-if="$store.fcb.chatId">
                <div class="flex flex-col h-full">
                    <div class="fcb-chat-titlebar flex items-center justify-between px-4 py-3 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                        <div class="flex items-center gap-3">
                            @include('filament-chat-bubbles::components.chat-header-info', ['avatarSize' => 36])
                        </div>
                        <button x-on:click="$store.fcb.searchOpen = !$store.fcb.searchOpen; $store.fcb.searchQuery = ''; $store.fcb.searchResults = []; $store.fcb.searchConvId = null; if ($store.fcb.searchOpen) $nextTick(() => document.querySelector('.fcb-page-search-input')?.focus())" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 active:scale-90 transition" title="{{ __('Search') }}">
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="flex flex-1 overflow-hidden min-h-0">
                    <div class="flex-1 flex flex-col overflow-hidden">
                    <div
                        class="fcb-message-list fcb-dot-bg flex-1 flex flex-col-reverse overflow-y-auto slim-scrollbar"
                        x-ref="pageMessages"
                        x-effect="if ($store.fcb.chatId && !$store.fcb.loading.messages && ($store.fcb.messages[$store.fcb.chatId] || []).length) { setTimeout(() => { fcbObserveRead($refs.pageMessages, $store.fcb.chatId); fcbScrollLoad($refs.pageMessages, $store.fcb.chatId); }, 100) }"
                    >
                        <div class="max-w-3xl w-full mx-auto px-6 py-4 flex flex-col-reverse gap-2 bg-gray-50 dark:bg-gray-950">
                            @include('filament-chat-bubbles::components.message-alpine', ['messagesExpr' => '($store.fcb.messages[$store.fcb.chatId] || [])', 'isGroupExpr' => '$store.fcb.chatIsGroup'])
                            <div x-show="!($store.fcb.messages[$store.fcb.chatId] || []).length && !$store.fcb.loading.messages" class="flex flex-col items-center justify-center py-24 text-gray-400">
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftEllipsis" class="h-16 w-16" />
                                <p class="mt-4 text-sm">{{ __('No messages yet. Say hello!') }}</p>
                            </div>
                            <div x-show="$store.fcb.loading.messages" class="flex items-center justify-center py-12">
                                <x-filament::loading-indicator class="h-5 w-5 text-gray-400" />
                            </div>
                        </div>
                    </div>

                    <div class="max-w-3xl w-full mx-auto">
                        @include('filament-chat-bubbles::components.typing-indicator', ['convIdExpr' => '$store.fcb.chatId'])
                    </div>

                    <div class="bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700">
                        <div class="max-w-3xl w-full mx-auto">
                            @include('filament-chat-bubbles::components.chat-input')
                        </div>
                    </div>
                    </div>{{-- /flex-col messages+typing+input --}}

                    {{-- Search Sidebar --}}
                    <div x-show="$store.fcb.searchOpen" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="w-80 shrink-0 border-l border-gray-200 dark:border-gray-700 flex flex-col bg-white dark:bg-gray-900 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Search Messages') }}</span>
                                <button x-on:click="$store.fcb.searchOpen = false" type="button" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 active:scale-90 transition">
                                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" class="h-4 w-4" />
                                </button>
                            </div>
                            <div class="relative w-full">
                                <input type="text" x-model="$store.fcb.searchQuery" x-on:input="fcbSearch($store.fcb.searchQuery, $store.fcb.searchConvId)" x-on:keydown.escape="$store.fcb.searchOpen = false" placeholder="{{ __('Search...') }}" class="fcb-page-search-input fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 pr-8 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
                                <button x-show="$store.fcb.searchQuery" x-on:click="$store.fcb.searchQuery = ''; $store.fcb.searchResults = []; document.querySelector('.fcb-page-search-input')?.focus()" type="button" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXCircle" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <div class="flex-1 overflow-y-auto slim-scrollbar">
                            <div x-show="!$store.fcb.searchLoading && $store.fcb.searchQuery.length < 2 && !$store.fcb.searchResults.length" class="flex flex-col items-center justify-center py-20 text-gray-300 dark:text-gray-600">
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="h-16 w-16" />
                                <p class="mt-4 text-sm text-gray-400 dark:text-gray-500">{{ __('Search messages in this conversation') }}</p>
                            </div>
                            <div x-show="$store.fcb.searchLoading" class="flex flex-col items-center justify-center py-12 text-gray-400">
                                <x-filament::loading-indicator class="h-5 w-5" />
                                <p class="mt-3 text-sm">{{ __('Searching...') }}</p>
                            </div>
                            <div x-show="!$store.fcb.searchLoading && $store.fcb.searchQuery.length >= 2 && !$store.fcb.searchResults.length" class="flex flex-col items-center justify-center py-20 text-gray-300 dark:text-gray-600">
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlassCircle" class="h-16 w-16" />
                                <p class="mt-4 text-sm text-gray-400 dark:text-gray-500">{{ __('No results found') }}</p>
                            </div>
                            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template x-for="result in $store.fcb.searchResults" :key="result.messageId">
                                    <button x-on:click="fcbGoToSearchResult(result)" type="button" class="w-full px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="text-xs font-semibold text-gray-900 dark:text-white truncate" x-text="result.conversationName"></span>
                                            <span class="text-[10px] text-gray-400 dark:text-gray-500 shrink-0" x-text="new Date(result.timestamp).toLocaleDateString([], { day: '2-digit', month: 'short' })"></span>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400 shrink-0" x-text="result.userName + ':'"></span>
                                            <span class="text-xs text-gray-600 dark:text-gray-300 truncate" x-html="result.body"></span>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                    </div>{{-- /flex-row messages+search --}}
                </div>
            </template>

            <div x-show="!$store.fcb.chatId" class="flex-1 flex flex-col items-center justify-center text-gray-400 bg-gray-50 dark:bg-gray-950">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight" class="h-20 w-20" />
                <p class="mt-4 text-base">{{ __('Select a conversation to start chatting') }}</p>
            </div>
        </div>
    </div>
</x-filament-panels::page>
