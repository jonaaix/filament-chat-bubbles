{{-- Header: Chat --}}
<div x-show="$store.fcb.view === 'chat'" x-cloak class="w-full">
    <div class="flex items-center justify-between">
    <div class="flex items-center gap-3">
        <button x-on:click="$store.fcb.view = 'list'; $dispatch('fcb-load-conversations')" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 active:scale-90 transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
        </button>
        @include('filament-chat-bubbles::components.chat-header-info', ['avatarSize' => 28])
    </div>
    <div class="flex items-center gap-3 me-8">
        <button x-show="$store.fcb.chatId && window.innerWidth >= 768" x-on:click="const cid = $store.fcb.chatId; $store.fcb.view = 'list'; $wire.popOutConversation(cid, fcbViewportMax(), fcbOpenChatIds()).then(() => { setTimeout(() => $dispatch('fcb-open-bubble', { id: cid }), 150) })" type="button" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowTopRightOnSquare" class="h-3.5 w-3.5" />
            {{ __('Pop out') }}
        </button>
        @if(config('filament-chat-bubbles.features.search', true))
        <button x-on:click="$store.fcb.searchOpen = !$store.fcb.searchOpen; $store.fcb.searchQuery = ''; $store.fcb.searchResults = []; $store.fcb.searchConvId = $store.fcb.chatId; if ($store.fcb.searchOpen) $nextTick(() => document.querySelector('.fcb-slideover-search-input')?.focus())" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 active:scale-90 transition" title="{{ __('Search') }}">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="h-4 w-4" />
        </button>
        @endif
        <button x-show="$store.fcb.chatIsGroup" x-on:click="$store.fcb.groupName = $store.fcb.chatName; $dispatch('fcb-load-users'); $wire.fetchGroupMembers($store.fcb.chatId).then(m => { $store.fcb.chatMembers = m; $store.fcb.groupSelected = m.map(x => x.id); }); $store.fcb.view = 'group-edit'" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 transition" title="{{ __('Settings') }}">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCog6Tooth" class="h-5 w-5" />
        </button>
    </div>
    </div>{{-- /flex row --}}
    <div x-show="$store.fcb.searchOpen" x-data="{ idx: -1 }" x-transition class="flex items-center gap-2 mt-2 px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800" style="margin-bottom: -1rem;">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="h-3.5 w-3.5 text-gray-400 shrink-0" />
        <input type="text" x-model="$store.fcb.searchQuery" x-on:input="fcbSearch($store.fcb.searchQuery, $store.fcb.searchConvId); idx = -1" x-on:keydown.escape="$store.fcb.searchOpen = false; $store.fcb.searchQuery = ''; $store.fcb.searchResults = []" x-on:keydown.enter.prevent="if ($store.fcb.searchResults.length) { idx = (idx + ($event.shiftKey ? -1 : 1) + $store.fcb.searchResults.length) % $store.fcb.searchResults.length; fcbScrollToMessage($store.fcb.chatId, $store.fcb.searchResults[idx].messageId, document.querySelector('[x-ref=sidebarMessages]')); }" placeholder="{{ __('Search...') }}" class="fcb-slideover-search-input flex-1 bg-transparent text-xs text-gray-900 dark:text-gray-100 outline-none placeholder-gray-400" />
        <template x-if="$store.fcb.searchResults.length">
            <div class="flex items-center gap-0.5 shrink-0">
                <span class="text-[10px] text-gray-400" x-text="Math.max(0, idx + 1) + '/' + $store.fcb.searchResults.length"></span>
                <button x-on:click="idx = (idx + 1) % $store.fcb.searchResults.length; fcbScrollToMessage($store.fcb.chatId, $store.fcb.searchResults[idx].messageId, document.querySelector('[x-ref=sidebarMessages]'))" type="button" class="p-0.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronUp" class="h-3 w-3" /></button>
                <button x-on:click="idx = (idx - 1 + $store.fcb.searchResults.length) % $store.fcb.searchResults.length; fcbScrollToMessage($store.fcb.chatId, $store.fcb.searchResults[idx].messageId, document.querySelector('[x-ref=sidebarMessages]'))" type="button" class="p-0.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronDown" class="h-3 w-3" /></button>
            </div>
        </template>
        <button x-on:click="$store.fcb.searchOpen = false; $store.fcb.searchQuery = ''; $store.fcb.searchResults = []" type="button" class="shrink-0 p-0.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 mr-0.5"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" class="h-3.5 w-3.5" /></button>
    </div>
</div>

{{-- Header: New --}}
<div x-show="$store.fcb.view === 'new'" x-cloak class="flex items-center justify-between w-full">
    <div class="flex items-center gap-3">
        <button x-on:click="$store.fcb.view = 'list'; $dispatch('fcb-load-conversations')" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 active:scale-90 transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
        </button>
        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('New Chat') }}</span>
    </div>
    <div class="me-8">
        <button x-on:click="$store.fcb.groupName = ''; $store.fcb.groupSelected = []; $store.fcb.view = 'new-group'; $dispatch('fcb-load-users')" type="button" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUserGroup" class="h-3.5 w-3.5" />
            {{ __('New Group') }}
        </button>
    </div>
</div>

{{-- Header: New Group --}}
<div x-show="$store.fcb.view === 'new-group'" x-cloak class="flex items-center gap-3">
    <button x-on:click="$store.fcb.view = 'new'" type="button" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
    </button>
    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('New Group') }}</span>
</div>

{{-- Header: Group Edit --}}
<div x-show="$store.fcb.view === 'group-edit'" x-cloak class="flex items-center gap-3">
    <button x-on:click="$store.fcb.view = 'chat'" type="button" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
    </button>
    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Group Settings') }}</span>
</div>

{{-- Header: Settings --}}
<div x-show="$store.fcb.view === 'settings'" x-cloak class="flex items-center gap-3">
    <button x-on:click="$store.fcb.view = 'list'" type="button" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
    </button>
    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Settings') }}</span>
</div>

{{-- Header: Notifications --}}
<div x-show="$store.fcb.view === 'notifications'" x-cloak class="flex items-center gap-3">
    <button x-on:click="$store.fcb.view = 'settings'" type="button" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" class="h-5 w-5" />
    </button>
    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Notifications') }}</span>
</div>

{{-- Header: List --}}
<div x-show="$store.fcb.view === 'list'" class="flex items-center justify-between w-full">
    <h2 class="fi-modal-heading text-base font-semibold">{{ __('Messages') }}</h2>
    <div class="flex items-center gap-3 me-8">
        <button x-on:click="$store.fcb.view = 'new'; $dispatch('fcb-load-users')" type="button" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare" class="h-3.5 w-3.5" />
            {{ __('New') }}
        </button>
        <button x-on:click="$store.fcb.view = 'settings'" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300 transition" title="{{ __('Settings') }}">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCog6Tooth" class="h-5 w-5" />
        </button>
    </div>
</div>
