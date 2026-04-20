<div x-show="$store.fcb.view === 'new-group' || $store.fcb.view === 'group-edit'" x-cloak
    x-transition:enter="transition ease-out duration-120"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-75"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
>
    <div class="mb-3">
        <input type="text" x-model="$store.fcb.groupName" placeholder="{{ __('Group name...') }}"
            class="fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
    </div>
    {{-- Action Button --}}
    <div class="mb-3">
        <button
            x-show="$store.fcb.view === 'new-group'"
            x-on:click="
                if (!$store.fcb.groupName.trim() || $store.fcb.groupSelected.length < 2) return;
                $wire.createGroup($store.fcb.groupName.trim(), $store.fcb.groupSelected).then(id => {
                    if (id) {
                        $store.fcb.chatId = id;
                        $store.fcb.chatIsGroup = true;
                        $store.fcb.chatName = $store.fcb.groupName.trim();
                        $store.fcb.chatAvatar = '';
                        $store.fcb.chatInitials = '';
                        $store.fcb.view = 'chat';
                        fcbLoad.messages(id);
                    }
                });
            "
            :disabled="!$store.fcb.groupName.trim() || $store.fcb.groupSelected.length < 2"
            type="button"
            class="w-full rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600 transition disabled:opacity-50 disabled:cursor-not-allowed"
        >
            {{ __('Create Group') }} (<span x-text="$store.fcb.groupSelected.length"></span>)
        </button>
        <button
            x-show="$store.fcb.view === 'group-edit'"
            x-on:click="$wire.updateGroupName($store.fcb.chatId, $store.fcb.groupName.trim()); $store.fcb.chatName = $store.fcb.groupName.trim(); $store.fcb.view = 'chat'"
            :disabled="!$store.fcb.groupName.trim()"
            type="button"
            class="w-full rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600 transition disabled:opacity-50 disabled:cursor-not-allowed"
        >
            {{ __('Save Changes') }}
        </button>
    </div>
    {{-- Selected members chips --}}
    <div x-show="$store.fcb.groupSelected.length" class="flex flex-wrap gap-1.5 mb-3">
        <template x-for="uid in $store.fcb.groupSelected" :key="uid">
            <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 dark:bg-primary-500/15 dark:text-primary-300">
                <span x-text="$store.fcb.users.find(u => u.id === uid)?.name || $store.fcb.chatMembers.find(m => m.id === uid)?.name || uid"></span>
                <button x-on:click="
                    if ($store.fcb.view === 'group-edit') {
                        $wire.removeGroupMember($store.fcb.chatId, uid).then(() => { $store.fcb.chatMembers = $store.fcb.chatMembers.filter(m => m.id !== uid) });
                    }
                    $store.fcb.groupSelected = $store.fcb.groupSelected.filter(id => id !== uid);
                " type="button" class="text-primary-400 hover:text-primary-600">&times;</button>
            </span>
        </template>
    </div>
    {{-- User search + list --}}
    <div class="mb-3">
        <input type="text" x-model="$store.fcb.newQ" placeholder="{{ __('Search users...') }}"
            class="fi-input w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300" />
    </div>
    <div class="space-y-0.5 overflow-y-auto" style="max-height: calc(100vh - 280px);">
        <template x-for="user in $store.fcb.users.filter(u => !$store.fcb.newQ || u.name.toLowerCase().includes($store.fcb.newQ.toLowerCase()))" :key="user.id">
            <button
                x-on:click="
                    if ($store.fcb.groupSelected.includes(user.id)) {
                        if ($store.fcb.view === 'group-edit') {
                            $wire.removeGroupMember($store.fcb.chatId, user.id).then(() => { $store.fcb.chatMembers = $store.fcb.chatMembers.filter(m => m.id !== user.id) });
                        }
                        $store.fcb.groupSelected = $store.fcb.groupSelected.filter(id => id !== user.id);
                    } else {
                        if ($store.fcb.view === 'group-edit') {
                            $wire.addGroupMember($store.fcb.chatId, user.id).then(() => { $store.fcb.chatMembers.push(user) });
                        }
                        $store.fcb.groupSelected.push(user.id);
                    }
                "
                type="button"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
                :class="$store.fcb.groupSelected.includes(user.id) ? 'bg-primary-50 dark:bg-primary-500/10' : ''"
            >
                <template x-if="user.avatar">
                    <img :src="user.avatar" :alt="user.name" class="rounded-full object-cover shrink-0" style="width: 36px; height: 36px;" />
                </template>
                <template x-if="!user.avatar">
                    <span class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold shrink-0 dark:bg-primary-900 dark:text-primary-400" style="width: 36px; height: 36px; font-size: 13px;" x-text="user.initials"></span>
                </template>
                <span class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="user.name"></span>
                <x-filament::icon x-show="$store.fcb.groupSelected.includes(user.id)" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" class="h-4 w-4 ml-auto text-primary-500 shrink-0" />
            </button>
        </template>
    </div>
</div>
