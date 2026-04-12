@php
    $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
    $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');
    $bubbleSize = config('filament-chat-bubbles.bubble_size', 48);
    $conv = \Aaix\FilamentChatBubbles\Models\ChatConversation::with('participants.user')->find($convId);
    $isGroupBubble = $conv?->isGroup();
    $bubbleUser = $conv?->otherParticipant(auth()->id())?->user;
    $bubbleOthers = $isGroupBubble ? $conv->otherParticipants(auth()->id())->map(fn ($p) => $p->user)->filter()->take(3) : collect();
    $bubbleName = $isGroupBubble ? ($conv->name ?: $bubbleOthers->map(fn ($u) => $u->$nameAttr)->join(', ')) : ($bubbleUser?->$nameAttr ?? '');
    $bubbleUnread = $this->getConversationUnreadCount($convId);
@endphp

@if($bubbleUser || $isGroupBubble)
    @php $dockStep = ($bubbleSize ?? 48) + 16; @endphp
    <div
        class="fixed touch-none"
        x-data="{
            ...fcbDrag({{ $convId }}, {{ $idx }}),
            dropOver: false,
            get isDocked() { return Alpine.store('fcb').dockMode; },
            get chatOpen() {
                return this.isDocked ? Alpine.store('fcb').openChatId === {{ $convId }} : this._chatOpen;
            },
            set chatOpen(v) {
                if (this.isDocked) {
                    Alpine.store('fcb').openChatId = v ? {{ $convId }} : null;
                } else {
                    this._chatOpen = v;
                }
            },
            _chatOpen: fcbIsOpenChat({{ $convId }}),
            openUp: true,
            openH: 'left',
            openSide: false,
            calcOpenDir() {
                if (this.isDocked) {
                    const pos = Alpine.store('fcb').dockPosition;
                    if (pos === 'bottom' || pos === 'top') {
                        this.openSide = false;
                        this.openUp = pos === 'bottom';
                        const w3 = window.innerWidth / 3;
                        this.openH = this.effectiveX < w3 ? 'left' : this.effectiveX < w3 * 2 ? 'center' : 'right';
                    } else {
                        this.openSide = true;
                        this.openH = pos === 'right' ? 'left' : 'right';
                        this.openUp = this.effectiveY < (window.innerHeight / 2);
                    }
                    return;
                }
                this.openUp = this.effectiveY < (window.innerHeight / 2);
                const nearRight = this.effectiveX < 340;
                const nearLeft = this.effectiveX > window.innerWidth - 340;
                if (nearRight || nearLeft) {
                    this.openSide = true;
                    this.openH = nearRight ? 'left' : 'right';
                } else {
                    this.openSide = false;
                    const w3 = window.innerWidth / 3;
                    this.openH = this.effectiveX < w3 ? 'left' : this.effectiveX < w3 * 2 ? 'center' : 'right';
                }
            },
            titlebarDrag: false,
            dockDragging: false,
            get effectiveX() {
                if (this.dockDragging) return this.posX;
                if (!this.isDocked) return this.posX;
                const s = Alpine.store('fcb');
                const idx = Math.max(0, s.dockBubbles.indexOf({{ $convId }}));
                const step = {{ $dockStep }};
                const pos = s.dockPosition;
                if (pos === 'right') return 16;
                if (pos === 'left') return window.innerWidth - {{ $bubbleSize }} - 16;
                if (pos === 'bottom') return 16 + idx * step;
                const total = s.dockBubbles.length * step;
                return Math.max(16, (window.innerWidth - total) / 2 + (s.dockBubbles.length - 1 - idx) * step);
            },
            get effectiveY() {
                if (this.dockDragging) return this.posY;
                if (!this.isDocked) return this.posY;
                const s = Alpine.store('fcb');
                const idx = Math.max(0, s.dockBubbles.indexOf({{ $convId }}));
                const step = {{ $dockStep }};
                const pos = s.dockPosition;
                if (pos === 'right' || pos === 'left') {
                    const total = s.dockBubbles.length * step;
                    return Math.max(16, (window.innerHeight - total) / 2 + (s.dockBubbles.length - 1 - idx) * step);
                }
                if (pos === 'top') return window.innerHeight - {{ $bubbleSize }} - 16;
                return 16;
            },
            _lastDragEnd: 0,
            toggleChat() {
                if (Date.now() - this._lastDragEnd < 200) return;
                if (this.chatOpen) {
                    this.chatOpen = false;
                    fcbSaveOpenChats({{ $convId }}, false);
                } else {
                    this.calcOpenDir();
                    this.chatOpen = true;
                    fcbSaveOpenChats({{ $convId }}, true);
                    Alpine.store('fcb').bringToFront({{ $convId }});
                    fcbLoad.messages({{ $convId }});
                    $nextTick(() => { fcbObserveRead($refs.bubbleMessages, {{ $convId }}); fcbScrollLoad($refs.bubbleMessages, {{ $convId }}); });
                }
            }
        }"
        x-init="
            convId = {{ $convId }};
            startDrag = function(e) {
                const pt = e.touches?.[0] || e;
                dragging = true;
                totalDist = 0;
                startX = pt.clientX;
                startY = pt.clientY;
                origX = $store.fcb.dockMode ? effectiveX : posX;
                origY = $store.fcb.dockMode ? effectiveY : posY;
                e.preventDefault();
            };
            onDrag = function(e) {
                if (!dragging) return;
                const pt = e.touches?.[0] || e;
                const dx = startX - pt.clientX;
                const dy = startY - pt.clientY;
                totalDist = Math.sqrt(dx * dx + dy * dy);
                if (totalDist >= 5) {
                    if (chatOpen && !titlebarDrag) chatOpen = false;
                    posX = Math.max(0, Math.min(window.innerWidth - 60, origX + dx));
                    posY = Math.max(0, Math.min(window.innerHeight - 60, origY + dy));
                    if ($store.fcb.dockMode) {
                        dockDragging = true;
                        const step = {{ $dockStep }};
                        const db = $store.fcb.dockBubbles;
                        const myIdx = db.indexOf({{ $convId }});
                        const pos = $store.fcb.dockPosition;
                        let target;
                        if (pos === 'bottom') {
                            const slot = Math.round((posX - 16) / step);
                            target = Math.max(0, Math.min(db.length - 1, slot));
                        } else if (pos === 'top') {
                            const offset = (window.innerWidth - db.length * step) / 2;
                            const slot = Math.round((posX - offset) / step);
                            target = Math.max(0, Math.min(db.length - 1, db.length - 1 - slot));
                        } else {
                            const offset = (window.innerHeight - db.length * step) / 2;
                            const slot = Math.round((posY - offset) / step);
                            target = Math.max(0, Math.min(db.length - 1, db.length - 1 - slot));
                        }
                        if (target !== myIdx && myIdx >= 0) {
                            const s = [...db]; s[myIdx] = db[target]; s[target] = db[myIdx];
                            $store.fcb.dockBubbles = s;
                        }
                        calcOpenDir();
                    }
                }
            };
            endDrag = function() {
                if (!dragging) return;
                dragging = false;
                const wasTitlebar = titlebarDrag;
                titlebarDrag = false;
                if ($store.fcb.dockMode) {
                    const wasDockDrag = dockDragging || totalDist >= 5;
                    dockDragging = false;
                    if (wasDockDrag) _lastDragEnd = Date.now();
                    if (!wasDockDrag && !wasTitlebar) toggleChat();
                    if (wasDockDrag) {
                        fcbSaveBubbles($store.fcb.dockBubbles);
                    }
                    return;
                }
                if (totalDist >= 5) {
                    const t = 140;
                    var snappedX = false;
                    if (posX < t) { posX = 16; snappedX = true; }
                    else if (posX > window.innerWidth - t - 60) { posX = window.innerWidth - 76; snappedX = true; }
                    if (!snappedX) {
                        if (posY < t) posY = 16;
                        else if (posY > window.innerHeight - t - 60) posY = window.innerHeight - 76;
                    }
                    posY = Math.max(16, Math.min(window.innerHeight - 76, posY));
                    snapping = true;
                    setTimeout(() => snapping = false, 300);
                    calcOpenDir();
                    localStorage.setItem('fcb_pos_' + convId, JSON.stringify({ x: posX, y: posY }));
                } else if (!wasTitlebar) {
                    toggleChat();
                }
            };
            const db = Alpine.store('fcb').dockBubbles;
            if (!db.includes({{ $convId }})) db.push({{ $convId }});
            if ($store.fcb.dockMode) _chatOpen = false;
            if (chatOpen) {
                calcOpenDir();
                Alpine.store('fcb').bringToFront({{ $convId }});
                fcbLoad.messages({{ $convId }});
                $nextTick(() => { fcbObserveRead($refs.bubbleMessages, {{ $convId }}); fcbScrollLoad($refs.bubbleMessages, {{ $convId }}); });
            }
        "
        :style="'z-index:' + (dockDragging ? 100 : ($store.fcb.bubbleZ[{{ $convId }}] || 31)) + '; bottom:' + effectiveY + 'px; right:' + effectiveX + 'px;' + ((snapping || (isDocked && !dockDragging)) ? 'transition: bottom 0.3s ease, right 0.3s ease;' : '')"
        x-on:mousedown="startDrag($event)"
        x-on:mousemove.window="if (dragging) onDrag($event)"
        x-on:mouseup.window="endDrag()"
        x-on:touchstart="startDrag($event)"
        x-on:touchmove.window="if (dragging) onDrag($event)"
        x-on:touchend.window="endDrag()"
        @fcb-open-bubble.window="if ($event.detail.id === {{ $convId }}) { calcOpenDir(); chatOpen = true; Alpine.store('fcb').bringToFront({{ $convId }}); fcbLoad.messages({{ $convId }}); $nextTick(() => { fcbObserveRead($refs.bubbleMessages, {{ $convId }}); fcbScrollLoad($refs.bubbleMessages, {{ $convId }}); }); }"
    >
        {{-- Bubble --}}
        <div
            x-data="{ entered: false }"
            x-init="if (window._fcbPageReady) { setTimeout(() => { entered = true; setTimeout(() => entered = false, 300); }, 50); }"
            :class="[entered ? 'scale-[1.15]' : 'scale-100', isDocked ? 'cursor-grab active:cursor-grabbing' : 'cursor-grab active:cursor-grabbing']"
            class="fcb-bubble relative flex items-center justify-center rounded-full shadow-lg hover:scale-105 transition-transform duration-200 ease-out"
            style="width: {{ $bubbleSize }}px; height: {{ $bubbleSize }}px;"
        >
            @if($isGroupBubble)
                @include('filament-chat-bubbles::components.group-avatar', ['members' => $bubbleOthers, 'size' => $bubbleSize])
            @else
                @include('filament-chat-bubbles::components.user-avatar', ['user' => $bubbleUser, 'size' => $bubbleSize])
            @endif
            @if(!$isGroupBubble && $bubbleUser)
            <span
                x-show="$store.fcb.presenceStatus({{ $bubbleUser->id }}) !== 'offline'"
                :class="$store.fcb.presenceStatus({{ $bubbleUser->id }}) === 'online' ? 'bg-green-500' : 'bg-amber-400'"
                class="fcb-presence-dot absolute -bottom-0.5 -right-0.5 block rounded-full ring-2 ring-white dark:ring-gray-900 pointer-events-none" style="width: 10px; height: 10px;"
            ></span>
            @endif
            <span
                x-show="!chatOpen && !($store.fcb.unread[{{ $convId }}] || 0) && $store.fcb.drafts[{{ $convId }}]"
                class="absolute -top-1 -left-1 flex h-5 w-5 items-center justify-center rounded-full bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 ring-2 ring-white dark:ring-gray-900 pointer-events-none"
            >
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencil" class="h-3 w-3" />
            </span>
            <span
                x-show="!chatOpen && ($store.fcb.unread[{{ $convId }}] || 0) > 0"
                x-text="$store.fcb.unread[{{ $convId }}] || 0"
                x-data="{ pop: false }"
                x-effect="let c = $store.fcb.unread[{{ $convId }}] || 0; if (c > 0) { pop = true; setTimeout(() => pop = false, 300); }"
                :class="pop ? 'scale-150' : 'scale-100'"
                class="fcb-unread-badge absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white ring-2 ring-white dark:ring-gray-900 pointer-events-none transition-transform duration-200 ease-out"
            ></span>
        </div>

        {{-- Chat Window --}}
        <div
            x-show="chatOpen"
            x-effect="if (!chatOpen) { const ta = $el?.querySelector('textarea'); if (ta?.value) $store.fcb.setDraft({{ $convId }}, ta.value); }"
            x-on:mousedown.stop="Alpine.store('fcb').bringToFront({{ $convId }})"
            x-transition:enter="fcb-pop-enter"
            x-transition:leave="fcb-pop-leave"
            :class="openSide
                ? (openH === 'left' ? 'right-full mr-2' : 'left-full ml-2') + ' ' + (openUp ? 'bottom-0' : 'top-0')
                : (openUp ? 'bottom-full mb-2' : 'top-full mt-2')"
            x-on:dragover.prevent="dropOver = true"
            x-on:dragleave.prevent="dropOver = false"
            x-on:drop.prevent="dropOver = false; const fi = $el.querySelector('[x-ref=fileInput]'); if (fi) { const dt = new DataTransfer(); [...$event.dataTransfer.files].forEach(f => dt.items.add(f)); fi.files = dt.files; fi.dispatchEvent(new Event('change')); }"
            class="fcb-chat-window absolute w-80 flex flex-col rounded-xl bg-white shadow-2xl ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 transition-[left,top,bottom,margin] duration-500 ease-out"
            :style="'height: 420px;'
                + (openSide ? '' : ' left: ' + (openH === 'left' ? 'calc(100% - 20rem)' : openH === 'right' ? '0px' : 'calc(50% - 10rem)') + ';')
                + ' transform-origin: '
                + (openSide
                    ? (openUp ? 'bottom' : 'top') + ' ' + (openH === 'left' ? 'right' : 'left')
                    : (openUp ? 'bottom' : 'top') + ' ' + (openH === 'left' ? 'right' : openH === 'right' ? 'left' : 'center'))"
            x-cloak
        >
            {{-- Caret --}}
            <div
                class="fcb-chat-caret absolute w-3 h-3 rotate-45 bg-white dark:bg-gray-900"
                :class="openSide
                    ? (openH === 'left' ? '-right-1.5' : '-left-1.5')
                    : (openUp ? '-bottom-1.5' : '-top-1.5')"
                :style="openSide
                    ? (openUp ? 'bottom: {{ ($bubbleSize / 2) - 2 }}px' : 'top: {{ ($bubbleSize / 2) - 2 }}px')
                    : (openH === 'left' ? 'right: {{ ($bubbleSize / 2) - 5 }}px' : openH === 'right' ? 'left: {{ ($bubbleSize / 2) - 5 }}px' : 'left: calc(50% - 6px)')"
            ></div>
            <div x-show="dropOver" class="absolute inset-0 z-20 flex items-center justify-center rounded-xl bg-primary-50/90 dark:bg-primary-900/50 border-2 border-dashed border-primary-400 dark:border-primary-500">
                <span class="text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('Drop files here') }}</span>
            </div>
            <div class="fcb-chat-titlebar flex items-center justify-between border-b border-gray-100 dark:border-gray-800 px-3 py-2.5 cursor-grab active:cursor-grabbing select-none"
                x-on:mousedown.stop="titlebarDrag = true; Alpine.store('fcb').bringToFront({{ $convId }}); startDrag($event)"
                x-on:touchstart.stop="titlebarDrag = true; Alpine.store('fcb').bringToFront({{ $convId }}); startDrag($event)"
            >
                <div class="flex items-center gap-2 min-w-0">
                    @if($isGroupBubble)
                        @include('filament-chat-bubbles::components.group-avatar', ['members' => $bubbleOthers, 'size' => 28])
                    @else
                        @include('filament-chat-bubbles::components.user-avatar', ['user' => $bubbleUser, 'size' => 28, 'showPresence' => true])
                    @endif
                    <span class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $bubbleName }}</span>
                </div>
                <div class="flex items-center gap-0.5">
                    <button x-on:click="chatOpen = false; fcbSaveOpenChats({{ $convId }}, false)" type="button" class="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 active:scale-90 rounded transition">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMinus" class="h-4 w-4" />
                    </button>
                    <button x-on:click.stop="Alpine.store('fcb').dismissedBubbles[{{ $convId }}] = true; Alpine.store('fcb').dockBubbles = Alpine.store('fcb').dockBubbles.filter(id => id !== {{ $convId }}); $wire.closeBubble({{ $convId }})" type="button" class="p-1 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 active:scale-90 rounded transition">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <div class="fcb-message-list flex-1 flex flex-col-reverse overflow-y-auto px-3 py-2 gap-2 slim-scrollbar" x-ref="bubbleMessages"
                @fcb-scroll-bottom.window="$nextTick(() => { if ($refs.bubbleMessages) $refs.bubbleMessages.scrollTop = 0; })"
            >
                @include('filament-chat-bubbles::components.message-alpine', ['messagesExpr' => "(\$store.fcb.messages[{$convId}] || [])", 'isGroupExpr' => $isGroupBubble ? 'true' : 'false', 'convIdExpr' => (string) $convId])
                <div x-show="!($store.fcb.messages[{{ $convId }}] || []).length" class="flex flex-col items-center justify-center py-12 text-gray-400">
                    <p class="text-sm">{{ __('No messages yet. Say hello!') }}</p>
                </div>
            </div>
            @include('filament-chat-bubbles::components.typing-indicator', ['convIdExpr' => $convId])
            @include('filament-chat-bubbles::components.chat-input', ['convId' => $convId])
        </div>
    </div>
@endif
