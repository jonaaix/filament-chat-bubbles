<div x-show="$store.fcb.view === 'chat'" x-cloak
    x-transition:enter="transition ease-out duration-120"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-75"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
>
    <div class="flex flex-col -mx-6 -mb-6 relative" style="height: calc(100dvh - 7.5rem);"
        x-data="{ dropOver: false }"
        x-on:dragover.prevent="dropOver = true"
        x-on:dragleave.prevent="dropOver = false"
        x-on:drop.prevent="dropOver = false; const fi = $el.querySelector('[x-ref=fileInput]'); if (fi) { const dt = new DataTransfer(); [...$event.dataTransfer.files].forEach(f => dt.items.add(f)); fi.files = dt.files; fi.dispatchEvent(new Event('change')); }"
    >
        <div x-show="dropOver" class="absolute inset-0 z-20 flex items-center justify-center bg-primary-50/90 dark:bg-primary-900/50 border-2 border-dashed border-primary-400 dark:border-primary-500">
            <span class="text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('Drop files here') }}</span>
        </div>

        <div
            class="fcb-message-list flex-1 flex flex-col-reverse overflow-y-auto px-4 py-3 gap-2 slim-scrollbar"
            x-ref="sidebarMessages"
            x-effect="if ($store.fcb.view === 'chat' && $store.fcb.chatId && !$store.fcb.loading.messages && ($store.fcb.messages[$store.fcb.chatId] || []).length) { setTimeout(() => { fcbObserveRead($refs.sidebarMessages, $store.fcb.chatId); fcbScrollLoad($refs.sidebarMessages, $store.fcb.chatId); }, 100) }"
        >
            @include('filament-chat-bubbles::components.message-alpine', ['messagesExpr' => '($store.fcb.messages[$store.fcb.chatId] || [])', 'isGroupExpr' => '$store.fcb.chatIsGroup'])
            <div x-show="!($store.fcb.messages[$store.fcb.chatId] || []).length && !$store.fcb.loading.messages" class="flex flex-col items-center justify-center py-12 text-gray-400">
                <p class="text-sm">{{ __('No messages yet. Say hello!') }}</p>
            </div>
            <div x-show="$store.fcb.loading.messages" class="flex items-center justify-center py-12">
                <x-filament::loading-indicator class="h-5 w-5 text-gray-400" />
            </div>
        </div>
        @include('filament-chat-bubbles::components.typing-indicator', ['convIdExpr' => '$store.fcb.chatId'])
        @include('filament-chat-bubbles::components.chat-input')
    </div>
</div>
