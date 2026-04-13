<div class="fcb-container">

    @include('filament-chat-bubbles::partials.scripts')
    @include('filament-chat-bubbles::components.lightbox')

    @auth
    <div x-data x-init="
        Alpine.store('fcb').totalUnread = {{ $this->getUnreadCount() }};
        fcbApi('online-users').then(r => { if (r) Alpine.store('fcb').onlineUsers = r; });
        fcbRegisterPush();
        setTimeout(() => window._fcbPageReady = true, 1000);
        if (!{{ count($openBubbles) }}) {
            const saved = fcbLoadBubbles();
            if (saved.length) $wire.restoreBubbles(saved);
        }
    " @fcb-persist-bubbles.window="
        const fresh = $event.detail.ids.map(Number);
        const s = Alpine.store('fcb');
        const kept = s.dockBubbles.filter(id => fresh.includes(id));
        const added = fresh.filter(id => !kept.includes(id));
        s.dockBubbles = [...kept, ...added];
        fcbSaveBubbles(s.dockBubbles);
    "></div>

    @script
    <script>
        const channel = window.Echo?.private('fcb.user.{{ auth()->id() }}');
        if (channel) {
            channel.listen('.UserTyping', (e) => {
                Alpine.store('fcb').setTyping(e.conversationId, e.userId, e.userName);
            });
            channel.listen('.ChatMessageSent', (e) => {
                Alpine.store('fcb').clearTyping(e.conversationId, e.message.userId);
                const s = Alpine.store('fcb');
                const existing = s.messages[e.conversationId] || [];
                fcbFormatMsg(e.message);
                e.message.showDate = fcbComputeShowDate(e.message.dateKey, existing);
                const wasAtBottom = fcbIsNearBottom(e.conversationId);
                s.setMessages(e.conversationId, [e.message, ...existing]);
                fcbCache.appendMessage(e.conversationId, e.message);
                s.incrUnread(e.conversationId);
                fcbPlaySound();
                if (wasAtBottom) requestAnimationFrame(() => fcbScrollAllToBottom(e.conversationId));
                const idx = s.conversations.findIndex(c => c.id === e.conversationId);
                if (idx >= 0) {
                    const conv = s.conversations.splice(idx, 1)[0];
                    conv.lastMsg = e.message.body.substring(0, 50);
                    conv.lastMsgAt = '{{ __("now") }}';
                    s.conversations.unshift(conv);
                }
                fcbCache.setConversations(s.conversations);
                fcbHighlightMessage(e.message);
                if (!Alpine.store('fcb').dismissedBubbles[e.conversationId] && !document.querySelector('[wire\\:key="bubble-' + e.conversationId + '"]')) {
                    $wire.popBubbleIfNeeded(e.conversationId, fcbViewportMax(), fcbOpenChatIds());
                }
            });
            channel.listen('.ChatMessageEdited', (e) => {
                const s = Alpine.store('fcb');
                const msgs = s.messages[e.conversationId] || [];
                const idx = msgs.findIndex(m => m.id === e.message.id);
                if (idx >= 0) {
                    e.message.isOwn = msgs[idx].isOwn;
                    e.message.showDate = msgs[idx].showDate;
                    e.message.reactions = msgs[idx].reactions;
                    Object.assign(msgs[idx], e.message);
                    s.setMessages(e.conversationId, [...msgs]);
                }
            });
            channel.listen('.ChatMessageDeleted', (e) => {
                const s = Alpine.store('fcb');
                const msgs = s.messages[e.conversationId] || [];
                const idx = msgs.findIndex(m => m.id === e.message.id);
                if (idx >= 0) {
                    e.message.isOwn = msgs[idx].isOwn;
                    e.message.showDate = msgs[idx].showDate;
                    e.message.reactions = [];
                    Object.assign(msgs[idx], e.message);
                    s.setMessages(e.conversationId, [...msgs]);
                }
                const conv = s.conversations.find(c => c.id === e.conversationId);
                if (conv) conv.lastMsg = '{{ __("This message was deleted") }}';
            });
            channel.listen('.ChatMessageRead', (e) => {
                const s = Alpine.store('fcb');
                const msgs = s.messages[e.conversationId] || [];
                const readAt = new Date(e.readAt);
                let changed = false;
                msgs.forEach(msg => {
                    if (msg.isOwn && !msg.readByAll) {
                        const msgDate = new Date(msg.timestamp);
                        if (msgDate <= readAt) { msg.readByAll = true; changed = true; }
                    }
                });
                if (changed) s.setMessages(e.conversationId, [...msgs]);
            });
            channel.listen('.LinkPreviewsReady', (e) => {
                const s = Alpine.store('fcb');
                const msgs = s.messages[e.conversationId] || [];
                const idx = msgs.findIndex(m => m.id === e.messageId);
                if (idx >= 0) {
                    msgs[idx].linkPreviews = e.previews;
                    s.setMessages(e.conversationId, [...msgs]);
                }
            });
        }

        // ----- Bubble Cleaner -----
        window.fcbCleanBubbles = function() {
            const s = Alpine.store('fcb');
            const vpMax = fcbViewportMax();
            const cfgMax = fcbConfigMax();
            const openChats = fcbOpenChatIds();

            let safeFrom = 0;
            for (const chatId of openChats) {
                const idx = s.dockBubbles.indexOf(chatId);
                if (idx >= safeFrom) safeFrom = idx + 1;
            }

            const evict = (id) => {
                s.dismissedBubbles[id] = true;
                s.dockBubbles = s.dockBubbles.filter(x => x !== id);
                $wire.closeBubble(id);
            };

            // ----- Tier 1: read bubbles over config limit -----
            const readable = s.dockBubbles.slice(safeFrom).filter(id => !openChats.includes(id) && !(s.unread[id] || 0));
            let readCount = readable.length;
            for (const convId of readable) {
                if (readCount <= cfgMax) break;
                evict(convId);
                readCount--;
            }

            // ----- Tier 2: viewport hard limit — evict read first, then unread -----
            if (s.dockBubbles.length > vpMax) {
                for (const convId of [...s.dockBubbles.slice(safeFrom)]) {
                    if (s.dockBubbles.length <= vpMax) break;
                    if (openChats.includes(convId)) continue;
                    if ((s.unread[convId] || 0) === 0) { evict(convId); continue; }
                }
            }
            if (s.dockBubbles.length > vpMax) {
                for (const convId of [...s.dockBubbles.slice(safeFrom)]) {
                    if (s.dockBubbles.length <= vpMax) break;
                    if (openChats.includes(convId)) continue;
                    evict(convId);
                }
            }
        };
        const cleanerInterval = setInterval(fcbCleanBubbles, 5000);

        // ----- Polling Fallback (no Echo or connection lost) -----
        let fcbPollingInterval = null;
        const fcbStartPolling = () => {
            if (fcbPollingInterval) return;
            fcbPollingInterval = setInterval(() => {
                const s = Alpine.store('fcb');
                s.loadConversations();
                if (s.chatId) s.loadMessages(s.chatId);
                fcbApi('online-users').then(r => { if (r) s.onlineUsers = r; });
            }, 10000);
        };
        const fcbStopPolling = () => {
            if (fcbPollingInterval) { clearInterval(fcbPollingInterval); fcbPollingInterval = null; }
        };
        if (!window.Echo) {
            fcbStartPolling();
        } else if (window.Echo.connector?.pusher) {
            const conn = window.Echo.connector.pusher.connection;
            conn.bind('disconnected', fcbStartPolling);
            conn.bind('connected', fcbStopPolling);
        }

        // ----- Presence Channel -----
        const presenceChannel = window.Echo?.join('fcb.presence');
        if (presenceChannel) {
            const s = Alpine.store('fcb');
            presenceChannel
                .here(users => s.setOnlineUsers(users))
                .joining(u => s.userJoined(u))
                .leaving(u => s.userLeft(u))
                .listenForWhisper('idle', (e) => s.setUserIdle(e.userId, true))
                .listenForWhisper('active', (e) => s.setUserIdle(e.userId, false));
        }

        // ----- Heartbeat + Idle Detection -----
        let fcbIdleTimer = null;
        const idleAfter = {{ config('filament-chat-bubbles.presence.idle_after', 300) }} * 1000;

        const fcbHeartbeat = () => { if (!document.hidden) fcbApiPost('heartbeat', {}); };
        const heartbeatInterval = setInterval(fcbHeartbeat, 60000);
        fcbHeartbeat();

        const fcbResetIdle = () => {
            if (fcbIdleTimer?._idle) {
                fcbIdleTimer._idle = false;
                fcbApiPost('heartbeat', {});
                presenceChannel?.whisper('active', { userId: {{ auth()->id() }} });
            }
            clearTimeout(fcbIdleTimer);
            fcbIdleTimer = setTimeout(() => {
                fcbIdleTimer._idle = true;
                fcbApiPost('heartbeat-idle', {});
                presenceChannel?.whisper('idle', { userId: {{ auth()->id() }} });
            }, idleAfter);
        };
        ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(e => document.addEventListener(e, fcbResetIdle, { passive: true }));
        fcbResetIdle();

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) { fcbHeartbeat(); fcbResetIdle(); }
        });

        return () => {
            fcbStopPolling();
            clearInterval(cleanerInterval);
            clearInterval(heartbeatInterval);
            clearTimeout(fcbIdleTimer);
            if (channel) { ['.UserTyping', '.ChatMessageSent', '.ChatMessageEdited', '.ChatMessageDeleted', '.ChatMessageRead', '.LinkPreviewsReady'].forEach(e => channel.stopListening(e)); }
            if (presenceChannel) window.Echo?.leave('fcb.presence');
        };
    </script>
    @endscript

    @if(config('filament-chat-bubbles.features.slideover', true))
    @include('filament-chat-bubbles::partials.topbar-button')

    {{-- Slide-Over Modal --}}
    <x-filament::modal id="fcb-message-center" slide-over width="md" close-button sticky-header>
        <x-slot name="header">
            @include('filament-chat-bubbles::partials.slideover-header')
        </x-slot>

        <div wire:ignore x-data class="!gap-0"
            @fcb-load-conversations.window="fcbLoad.conversations()"
            @fcb-load-users.window="fcbLoad.users()"
            @fcb-load-group-members.window="$wire.fetchGroupMembers($store.fcb.chatId).then(m => $store.fcb.chatMembers = m)"
        >
            @include('filament-chat-bubbles::partials.slideover-list')
            @include('filament-chat-bubbles::partials.slideover-new-chat')
            @include('filament-chat-bubbles::partials.slideover-chat')
            @include('filament-chat-bubbles::partials.slideover-group-form')
            @include('filament-chat-bubbles::partials.slideover-settings')
            @include('filament-chat-bubbles::partials.slideover-notifications')
        </div>
    </x-filament::modal>
    @endif

    {{-- Floating Bubbles (desktop only, hidden on messages page) --}}
    @if(!empty($openBubbles) && config('filament-chat-bubbles.features.bubbles', true))
        <div
            x-data="{
                isDesktop: window.innerWidth >= 768,
                onMsgPage: location.pathname.endsWith('/messages'),
                update() {
                    this.isDesktop = window.innerWidth >= 768;
                    this.onMsgPage = location.pathname.endsWith('/messages');
                },
            }"
            x-init="
                window.addEventListener('resize', update);
                window.addEventListener('popstate', update);
                document.addEventListener('livewire:navigated', update);
            "
            x-show="isDesktop && !onMsgPage"
        >
        @foreach($openBubbles as $idx => $convId)
            <div wire:key="bubble-{{ $convId }}" x-data x-show="!$store.fcb.dismissedBubbles[{{ $convId }}]">
            @include('filament-chat-bubbles::partials.floating-bubble', compact('convId', 'idx'))
            </div>
        @endforeach
        </div>
    @endif
    @endauth

</div>
