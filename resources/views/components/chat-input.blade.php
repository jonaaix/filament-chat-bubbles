@props(['convId' => null])

<div class="fcb-chat-input border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 rounded-b-xl">
    <div x-show="$store.fcb.replyingTo && $store.fcb.replyingTo.convId === ({{ $convId ?? 'null' }} || $store.fcb.chatId)" class="fcb-reply-preview flex items-center gap-2 px-3 py-1.5 border-b border-primary-100 dark:border-primary-800 bg-white dark:bg-gray-900">
        <div class="flex-1 min-w-0 border-l-4 border-primary-400 dark:border-primary-500 pl-2">
            <span class="block text-[11px] font-semibold text-primary-600 dark:text-primary-400 truncate" x-text="$store.fcb.replyingTo?.name"></span>
            <span class="block text-[12px] text-gray-500 dark:text-gray-400 truncate" x-text="$store.fcb.replyingTo?.body"></span>
        </div>
        <button x-on:click="$store.fcb.clearReply()" type="button" class="shrink-0 p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>
    <div x-show="$store.fcb.editingMessage" class="fcb-edit-banner flex items-center justify-between px-3 py-1.5 bg-primary-50 dark:bg-primary-900/20 border-b border-primary-100 dark:border-primary-800">
        <span class="text-xs font-medium text-primary-700 dark:text-primary-400">{{ __('Edit message') }}</span>
        <button x-on:click="$store.fcb.cancelEditing()" type="button" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">{{ __('Cancel') }}</button>
    </div>
    <div class="p-3">
        <form x-data="{ text: '', pendingFiles: [], uploading: false, _convId: null }"
            x-effect="
                const cid = {{ $convId ?? 'null' }} || $store.fcb.chatId;
                if (cid !== _convId) { if (_convId) $store.fcb.setDraft(_convId, text); text = $store.fcb.getDraft(cid); _convId = cid; }
                if ($store.fcb.editingMessage) { text = $store.fcb.editingMessage.body; $nextTick(() => { const ta = $el.querySelector('textarea'); ta.style.height = 'auto'; ta.style.height = ta.scrollHeight + 'px'; ta.focus(); ta.selectionStart = ta.selectionEnd = ta.value.length; }); }
                if ($store.fcb.replyingTo) { $nextTick(() => $el.querySelector('textarea')?.focus()); }
            "
            x-on:submit.prevent="
                if (!text.trim() && !pendingFiles.length) return;
                const body = text.trim();
                const editing = $store.fcb.editingMessage;
                if (editing) {
                    fcbEditMessage(editing.convId, editing.id, body);
                    $store.fcb.cancelEditing();
                    text = '';
                    $el.querySelector('textarea').style.height = 'auto';
                    return;
                }
                text = '';
                $el.querySelector('textarea').style.height = 'auto';
                const convId = {{ $convId ?? 'null' }} || $store.fcb.chatId;
                $store.fcb.setDraft(convId, '');
                if (!convId) return;
                const now = new Date();
                const existing = $store.fcb.messages[convId] || [];
                const replyData = $store.fcb.replyingTo?.convId === convId ? $store.fcb.replyingTo : null;
                $store.fcb.clearReply();
                const tmp = {
                    id: 'tmp_' + Date.now(), body: body, isOwn: true,
                    timestamp: now.toISOString(),
                    name: '', avatar: '', reactions: [],
                    editedAt: null, deletedAt: null, isEditable: true, isDeletable: true, readByAll: false,
                    replyTo: replyData ? { id: replyData.id, name: replyData.name, body: replyData.body } : null,
                    linkPreviews: []
                };
                fcbFormatMsg(tmp);
                tmp.showDate = fcbComputeShowDate(tmp.dateKey, existing);
                $store.fcb.setMessages(convId, [tmp, ...existing]);
                $nextTick(() => { const c = fcbGetMessageContainer($el); if (c) c.scrollTop = 0; });
                const payload = { conversation_id: convId, body: body || '' };
                if (replyData) payload.reply_to_id = replyData.id;
                if (pendingFiles.length) payload.attachment_ids = pendingFiles.map(f => f.id);
                pendingFiles = [];
                fcbApiPost('send-message', payload).then(msg => {
                    if (msg) {
                        msg.showDate = tmp.showDate;
                        $store.fcb.setMessages(convId, ($store.fcb.messages[convId] || []).map(m => m.id === tmp.id ? msg : m));
                        fcbCache.setMessages(convId, $store.fcb.messages[convId] || []);
                        fcbLoad.conversations();
                    }
                });
            ">
            <div x-show="pendingFiles.length || uploading" class="fcb-pending-files flex gap-2 mb-2 pt-1 pe-1 overflow-x-auto slim-scrollbar">
                <template x-for="(pf, pfi) in pendingFiles" :key="pf.id || pf._localId">
                    <div class="relative shrink-0 group">
                        <template x-if="pf.isImage">
                            <div class="relative h-14 w-14">
                                <img :src="pf.localUrl || pf.thumbnailUrl || pf.url" class="h-14 w-14 rounded-lg object-cover" />
                                <div x-show="pf._uploading" class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/30">
                                    <x-filament::loading-indicator class="h-4 w-4 text-white" />
                                </div>
                            </div>
                        </template>
                        <template x-if="!pf.isImage">
                            <div class="h-8 flex items-center gap-1.5 rounded-full bg-gray-100 dark:bg-gray-700 px-2.5">
                                <span class="text-[9px] font-bold uppercase text-gray-400 shrink-0" x-text="pf.name.split('.').pop()"></span>
                                <span class="text-[11px] text-gray-600 dark:text-gray-300 whitespace-nowrap" x-text="pf.name"></span>
                            </div>
                        </template>
                        <button x-on:click="pendingFiles = pendingFiles.filter((_, i) => i !== pfi)" type="button" class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-white opacity-0 group-hover:opacity-100 transition">
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" class="h-2.5 w-2.5" />
                        </button>
                    </div>
                </template>
            </div>
            <div class="flex items-center gap-2" x-data="{ pickerOpen: false }">
            <div class="relative flex-1 min-w-0">
            <textarea
                x-model="text"
                rows="1"
                placeholder="{{ __('Type a message...') }}"
                class="fi-input w-full resize-none rounded-lg border border-gray-300 bg-white pl-3 pr-24 py-2.5 text-sm shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 slim-scrollbar"
                style="max-height: 9rem; overflow: hidden;"
                x-on:input="if (!$el._baseH) $el._baseH = $el.offsetHeight; $el.style.overflow = 'hidden'; $el.style.height = '0'; const h = Math.max($el._baseH, $el.scrollHeight); $el.style.height = h + 'px'; if (h >= parseFloat(getComputedStyle($el).maxHeight)) $el.style.overflow = 'auto'; const _cid = {{ $convId ?? 'null' }} || $store.fcb.chatId; fcbSendTyping(_cid); $store.fcb.setDraft(_cid, text)"
                x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit(); }"
                x-on:keydown.escape="if ($store.fcb.editingMessage) { $store.fcb.cancelEditing(); text = ''; } else if ($store.fcb.replyingTo) { $store.fcb.clearReply(); }"
                x-on:keydown.up="if (text === '' && !$store.fcb.editingMessage) { const convId = {{ $convId ?? 'null' }} || $store.fcb.chatId; const msgs = ($store.fcb.messages[convId] || []).filter(m => m.isOwn && !m.deletedAt && m.isEditable); if (msgs.length) $store.fcb.startEditing(msgs[0], convId); }"
                x-on:keydown="fcbHandleFormatKey($event, $el)"
            ></textarea>
            <input type="file" class="hidden" x-ref="fileInput" multiple x-on:change="
                const convId = {{ $convId ?? 'null' }} || $store.fcb.chatId;
                if (!convId) return;
                const files = [...$event.target.files];
                const max = {{ config('filament-chat-bubbles.attachments.max_per_message', 20) }};
                for (const file of files.slice(0, max - pendingFiles.length)) {
                    const localId = '_local_' + Date.now() + '_' + Math.random();
                    const isImg = file.type.startsWith('image/');
                    const localUrl = isImg ? URL.createObjectURL(file) : null;
                    const placeholder = { _localId: localId, id: null, name: file.name, size: (file.size / 1024).toFixed(1) + ' KB', isImage: isImg, localUrl, _uploading: true };
                    pendingFiles = [...pendingFiles, placeholder];
                    const fd = new FormData();
                    fd.append('file', file);
                    fd.append('conversation_id', convId);
                    const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
                    fetch('/fcb/upload', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }, body: fd })
                        .then(r => r.ok ? r.json() : null)
                        .then(att => {
                            if (att) {
                                att.localUrl = localUrl;
                                pendingFiles = pendingFiles.map(p => p._localId === localId ? { ...att, _uploading: false } : p);
                            } else {
                                pendingFiles = pendingFiles.filter(p => p._localId !== localId);
                            }
                        });
                }
                $event.target.value = '';
            " />
            <div class="absolute right-1.5 bottom-3 flex items-center">
                @if(config('filament-chat-bubbles.features.attachments', true))
                <button x-on:click="$refs.fileInput.click()" type="button" class="flex h-6 w-6 items-center justify-center rounded-full text-gray-400 hover:text-gray-600 active:scale-90 dark:hover:text-gray-300 transition">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPaperClip" class="h-3.5 w-3.5" />
                </button>
                @endif
                @if(config('filament-chat-bubbles.features.emoji_picker', true))
                <div class="relative">
                    <button x-on:click.stop="pickerOpen = !pickerOpen" type="button" class="flex h-6 w-6 items-center justify-center rounded-full text-gray-400 hover:text-gray-600 active:scale-90 dark:hover:text-gray-300 transition">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedFaceSmile" class="h-3.5 w-3.5" />
                    </button>
                    <div x-show="pickerOpen" x-on:click.away="pickerOpen = false" x-transition class="fcb-emoji-input-picker absolute bottom-full right-0 mb-2 z-50" x-cloak>
                        <emoji-picker x-on:emoji-click="
                            const emoji = $event.detail.unicode;
                            const ta = $el.closest('form').querySelector('textarea');
                            const start = ta.selectionStart;
                            const end = ta.selectionEnd;
                            text = text.substring(0, start) + emoji + text.substring(end);
                            pickerOpen = false;
                            $nextTick(() => { ta.focus(); ta.selectionStart = ta.selectionEnd = start + emoji.length; });
                        "></emoji-picker>
                    </div>
                </div>
                @endif
            </div>
            </div>{{-- /relative textarea wrapper --}}
            <button type="submit" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-500 hover:bg-primary-100 active:scale-90 dark:bg-primary-500/10 dark:text-primary-400 dark:hover:bg-primary-500/20 transition">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::PaperAirplane" class="h-5 w-5" />
            </button>
            </div>{{-- /flex items-end --}}
        </form>
    </div>
</div>
