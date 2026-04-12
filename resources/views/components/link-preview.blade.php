<template x-if="!msg.deletedAt && msg.linkPreviews?.length">
    <div class="fcb-link-previews mt-1 space-y-1">
        <template x-for="(lp, lpIdx) in msg.linkPreviews" :key="lp.url">
            <div class="fcb-link-preview relative rounded-lg border overflow-hidden transition hover:shadow-md" :class="msg.isOwn ? 'border-primary-200 dark:border-primary-700/40' : 'border-gray-200 dark:border-gray-700'">
                <template x-if="msg.isOwn">
                    <button x-on:click.stop="fcbDismissLinkPreview(msg, lpIdx)" type="button" class="absolute top-1 right-1 z-10 flex h-5 w-5 items-center justify-center rounded-full bg-black/40 text-white hover:bg-black/60 transition">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" class="h-3 w-3" />
                    </button>
                </template>
                <a :href="lp.url" target="_blank" rel="noopener noreferrer" class="block">
                    <template x-if="lp.image">
                        <img :src="lp.image" :alt="lp.title" class="w-full h-32 object-cover" loading="lazy" />
                    </template>
                    <div class="px-2.5 py-2">
                        <p class="text-xs font-semibold leading-tight line-clamp-1" :class="msg.isOwn ? 'text-primary-900 dark:text-primary-100' : 'text-gray-900 dark:text-gray-100'" x-text="lp.title"></p>
                        <template x-if="lp.description">
                            <p class="text-[11px] leading-snug mt-0.5 line-clamp-2 text-gray-500 dark:text-gray-400" x-text="lp.description"></p>
                        </template>
                        <div class="flex items-center gap-1 mt-1">
                            <template x-if="lp.favicon">
                                <img :src="lp.favicon" class="h-3 w-3 rounded-sm" loading="lazy" onerror="this.style.display='none'" />
                            </template>
                            <span class="text-[10px] text-gray-400 dark:text-gray-500 truncate" x-text="lp.domain"></span>
                        </div>
                    </div>
                </a>
            </div>
        </template>
    </div>
</template>
