<div x-show="$store.fcb.view === 'settings'" x-cloak
    x-transition:enter="transition ease-out duration-120"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-75"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
>
    <div class="space-y-1">
        <div class="flex items-center gap-3 rounded-lg px-3 py-2.5">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-800">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedSquares2x2" class="h-5 w-5 text-gray-500 dark:text-gray-400" />
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Dock Mode') }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Pin bubbles to a fixed position') }}</p>
            </div>
            <button
                x-on:click="$store.fcb.setDockMode(!$store.fcb.dockMode)"
                type="button"
                :class="$store.fcb.dockMode ? 'bg-primary-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors duration-200 ease-in-out"
            >
                <span
                    :class="$store.fcb.dockMode ? 'translate-x-5' : 'translate-x-0'"
                    class="pointer-events-none inline-block h-5 w-5 translate-y-0.5 translate-x-0.5 rounded-full bg-white shadow ring-0 transition-transform duration-200 ease-in-out"
                ></span>
            </button>
        </div>

        <div x-show="$store.fcb.dockMode" class="px-3 py-2">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">{{ __('Dock Position') }}</p>
            <div class="flex gap-2">
                @foreach(['bottom' => __('Bottom'), 'top' => __('Top'), 'right' => __('Right'), 'left' => __('Left')] as $val => $label)
                    <button
                        x-on:click="$store.fcb.setDockPosition('{{ $val }}')"
                        :class="$store.fcb.dockPosition === '{{ $val }}' ? 'bg-primary-50 text-primary-700 ring-1 ring-primary-500 dark:bg-primary-500/15 dark:text-primary-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700'"
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                    >{{ $label }}</button>
                @endforeach
            </div>
        </div>

        <button
            x-on:click="$store.fcb.view = 'notifications'; $dispatch('fcb-load-subscriptions')"
            type="button"
            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
        >
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-800">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedBell" class="h-5 w-5 text-gray-500 dark:text-gray-400" />
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Notifications') }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Push notifications & sounds') }}</p>
            </div>
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronRight" class="h-4 w-4 text-gray-400" />
        </button>
    </div>
</div>
