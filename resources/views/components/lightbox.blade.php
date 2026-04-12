<div x-data="{ open: false, images: [], idx: 0, get current() { return this.images[this.idx] || {}; }, prev() { this.idx = (this.idx - 1 + this.images.length) % this.images.length; }, next() { this.idx = (this.idx + 1) % this.images.length; } }"
    @fcb-lightbox.window="images = $event.detail.images || [{ url: $event.detail.url, thumb: $event.detail.url }]; idx = $event.detail.index || 0; open = true"
    x-show="open"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    x-on:keydown.escape.window="open = false"
    x-on:keydown.left.window="if (open && images.length > 1) prev()"
    x-on:keydown.right.window="if (open && images.length > 1) next()"
    class="fcb-lightbox fixed inset-0 z-[300] flex flex-col items-center justify-center bg-black/85"
    x-cloak
>

    {{-- Main Image --}}
    <div class="relative flex items-center justify-center flex-1 w-full min-h-0" x-on:click.self="open = false" x-on:wheel.prevent="if (images.length > 1) { $event.deltaY > 0 ? next() : prev(); }">
        {{-- Prev Arrow --}}
        <button x-show="images.length > 1" x-on:click="prev()" type="button" class="absolute left-0 top-0 bottom-0 z-10 flex w-20 items-center justify-center text-white/50 hover:text-white hover:bg-gradient-to-r hover:from-black/30 hover:to-transparent transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronLeft" class="h-8 w-8" />
        </button>

        <img :src="current.url" class="max-w-[90vw] max-h-[75vh] object-contain rounded-lg shadow-2xl" />

        {{-- Next Arrow --}}
        <button x-show="images.length > 1" x-on:click="next()" type="button" class="absolute right-0 top-0 bottom-0 z-10 flex w-20 items-center justify-center text-white/50 hover:text-white hover:bg-gradient-to-l hover:from-black/30 hover:to-transparent transition">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronRight" class="h-8 w-8" />
        </button>

        {{-- Top Controls --}}
        <div class="absolute top-4 right-4 flex items-center gap-2 z-10">
            <span x-show="images.length > 1" class="text-xs text-white/60 px-2" x-text="(idx + 1) + ' / ' + images.length"></span>
            <a :href="current.url" download class="flex h-8 w-8 items-center justify-center rounded-full bg-black/50 text-white hover:bg-black/70 transition">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray" class="h-4 w-4" />
            </a>
            <button x-on:click="open = false" type="button" class="flex h-8 w-8 items-center justify-center rounded-full bg-black/50 text-white hover:bg-black/70 transition">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" class="h-4 w-4" />
            </button>
        </div>
    </div>

    {{-- Thumbnail Strip --}}
    <div x-show="images.length > 1" class="relative z-10 flex items-center gap-1.5 py-3 px-4 overflow-x-auto slim-scrollbar max-w-[90vw]">
        <template x-for="(img, i) in images" :key="i">
            <button x-on:click="idx = i" type="button" class="shrink-0 rounded-md overflow-hidden transition" :class="i === idx ? 'ring-2 ring-white opacity-100' : 'opacity-50 hover:opacity-75'">
                <img :src="img.thumb" class="h-12 w-12 object-cover" />
            </button>
        </template>
    </div>
</div>
