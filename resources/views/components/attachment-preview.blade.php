<template x-if="!msg.deletedAt && msg.attachments?.length">
    <div class="fcb-attachments mt-1 space-y-1">
        {{-- Image Grid --}}
        <template x-if="msg.attachments.filter(a => a.isImage).length">
            <div
                class="fcb-image-grid rounded-lg overflow-hidden"
                :class="{
                    'grid gap-0.5': msg.attachments.filter(a => a.isImage).length > 1 && msg.attachments.filter(a => a.isImage).length < 6,
                    'grid-cols-2': msg.attachments.filter(a => a.isImage).length === 2 || msg.attachments.filter(a => a.isImage).length === 4,
                    'grid-cols-3': msg.attachments.filter(a => a.isImage).length === 3 || msg.attachments.filter(a => a.isImage).length === 5,
                    'columns-2 gap-0.5 space-y-0.5': msg.attachments.filter(a => a.isImage).length >= 6,
                }"
                style="max-width: 320px;"
            >
                <template x-for="(att, atti) in msg.attachments.filter(a => a.isImage)" :key="att.id">
                    <button
                        x-on:click="$dispatch('fcb-lightbox', { images: msg.attachments.filter(a => a.isImage).map(a => ({ url: a.url, thumb: a.thumbnailUrl || a.url })), index: atti })"
                        type="button"
                        class="block overflow-hidden"
                        :class="{
                            'col-span-full': msg.attachments.filter(a => a.isImage).length === 1,
                            'col-span-2': msg.attachments.filter(a => a.isImage).length === 3 && atti === 0,
                            'col-span-3': msg.attachments.filter(a => a.isImage).length === 5 && atti < 2,
                            'break-inside-avoid': msg.attachments.filter(a => a.isImage).length >= 6,
                        }"
                    >
                        <img
                            :src="att.thumbnailUrl || att.url"
                            class="w-full object-cover cursor-pointer hover:opacity-90 transition"
                            :class="{
                                'max-h-[280px]': msg.attachments.filter(a => a.isImage).length === 1,
                                'h-[140px]': msg.attachments.filter(a => a.isImage).length >= 2 && msg.attachments.filter(a => a.isImage).length < 6,
                                'h-auto': msg.attachments.filter(a => a.isImage).length >= 6,
                            }"
                            loading="lazy"
                        />
                    </button>
                </template>
            </div>
        </template>

        {{-- Document Cards --}}
        <template x-for="att in msg.attachments.filter(a => !a.isImage)" :key="att.id">
            <a :href="att.url" target="_blank" rel="noopener noreferrer" class="fcb-attachment-card flex items-center gap-2.5 rounded-lg border px-3 py-2 transition hover:shadow-sm" :class="msg.isOwn ? 'border-primary-200 dark:border-primary-700/40 hover:bg-primary-50/50 dark:hover:bg-primary-500/5' : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50'">
                <div class="flex h-9 w-9 shrink-0 flex-col items-center justify-center rounded-lg" :class="msg.isOwn ? 'bg-primary-100 text-primary-600 dark:bg-primary-900/40 dark:text-primary-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedDocumentText" class="h-4 w-4" />
                    <span class="text-[7px] font-bold uppercase leading-none mt-0.5" x-text="att.name.split('.').pop()"></span>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium truncate" :class="msg.isOwn ? 'text-primary-900 dark:text-primary-100' : 'text-gray-900 dark:text-gray-100'" x-text="att.name"></p>
                    <p class="text-[10px] text-gray-400 dark:text-gray-500" x-text="att.size"></p>
                </div>
            </a>
        </template>
    </div>
</template>
