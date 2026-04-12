<script>

    window.fcbFeature = @json(config('filament-chat-bubbles.features', []));

    window.fcbScrollLoad = function(el, convId) {
        if (el._fcbScrollBound) return;
        el._fcbScrollBound = true;
        el._fcbScrollLoading = false;
        el.addEventListener('scroll', () => {
            const s = Alpine.store('fcb');
            if (el._fcbScrollLoading || !s.hasMore[convId]) return;
            const atTop = el.scrollHeight + el.scrollTop - el.clientHeight < 100;
            if (!atTop) return;
            el._fcbScrollLoading = true;
            const msgs = s.messages[convId] || [];
            const oldestId = msgs.length ? msgs[msgs.length - 1].id : null;
            if (!oldestId || String(oldestId).startsWith('tmp_')) { el._fcbScrollLoading = false; return; }
            const anchorEl = el.querySelector('[data-msg-id="' + oldestId + '"]');
            s.loadMessages(convId, oldestId).then(() => {
                setTimeout(() => {
                    if (anchorEl) anchorEl.scrollIntoView({ block: 'start' });
                    el._fcbScrollLoading = false;
                }, 50);
            });
        });
    };

    window.fcbDrag = function(convId, idx) {
        const storageKey = 'fcb_pos_' + convId;
        const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
        let startX, startY;
        if (saved) {
            startX = saved.x;
            startY = saved.y;
        } else if (idx < 10) {
            startX = 16;
            startY = 80 + idx * 64;
        } else {
            const edges = ['top', 'left', 'bottom'];
            const edge = edges[(idx - 5) % 3];
            const spread = 80 + ((idx - 5) * 73) % (Math.max(window.innerWidth, window.innerHeight) - 160);
            if (edge === 'top') { startX = Math.min(spread, window.innerWidth - 76); startY = window.innerHeight - 76; }
            else if (edge === 'left') { startX = window.innerWidth - 76; startY = Math.min(spread, window.innerHeight - 76); }
            else { startX = Math.min(spread, window.innerWidth - 76); startY = 16; }
        }
        return {
            posX: startX,
            posY: startY,
            dragging: false,
            snapping: false,
            totalDist: 0,
            startX: 0,
            startY: 0,
            origX: 0,
            origY: 0,
            convId: convId,
            startDrag(e) {
                const pt = e.touches?.[0] || e;
                this.dragging = true;
                this.totalDist = 0;
                this.startX = pt.clientX;
                this.startY = pt.clientY;
                this.origX = this.posX;
                this.origY = this.posY;
                e.preventDefault();
            },
            onDrag(e) {
                if (!this.dragging) return;
                const pt = e.touches?.[0] || e;
                const dx = this.startX - pt.clientX;
                const dy = this.startY - pt.clientY;
                this.totalDist = Math.sqrt(dx * dx + dy * dy);
                if (this.totalDist >= 5) {
                    if (this.chatOpen && !this.titlebarDrag) this.chatOpen = false;
                    this.posX = Math.max(0, Math.min(window.innerWidth - 60, this.origX + dx));
                    this.posY = Math.max(0, Math.min(window.innerHeight - 60, this.origY + dy));
                }
            },
            endDrag() {
                if (!this.dragging) return;
                this.dragging = false;
                if (this.totalDist >= 5) {
                    const t = 140;
                    let snappedX = false;
                    if (this.posX < t) { this.posX = 16; snappedX = true; }
                    else if (this.posX > window.innerWidth - t - 60) { this.posX = window.innerWidth - 76; snappedX = true; }
                    if (!snappedX) {
                        if (this.posY < t) this.posY = 16;
                        else if (this.posY > window.innerHeight - t - 60) this.posY = window.innerHeight - 76;
                    }
                    this.posY = Math.max(16, Math.min(window.innerHeight - 76, this.posY));
                    this.snapping = true;
                    setTimeout(() => this.snapping = false, 300);
                    localStorage.setItem(storageKey, JSON.stringify({ x: this.posX, y: this.posY }));
                }
            }
        };
    };

    window.fcbToggleReaction = function(msg, emoji) {
        const reactions = msg.reactions.map(r => ({ ...r }));
        const idx = reactions.findIndex(r => r.emoji === emoji);
        if (idx >= 0) {
            if (reactions[idx].reacted) {
                reactions[idx].count--;
                reactions[idx].reacted = false;
                if (reactions[idx].count === 0) reactions.splice(idx, 1);
            } else {
                reactions[idx].count++;
                reactions[idx].reacted = true;
            }
        } else {
            reactions.push({ emoji, count: 1, reacted: true });
        }
        msg.reactions = reactions;
        fcbApiPost('toggle-reaction', { message_id: msg.id, emoji: emoji }).then(r => {
            if (!r || !Array.isArray(r)) return;
            msg.reactions = r;
        });
    };

    window.fcbCanEditOrDelete = function(msg) {
        return msg.isOwn && !msg.deletedAt && (msg.isEditable || msg.isDeletable);
    };

    window.fcbEditMessage = function(convId, messageId, newBody) {
        return fcbApiPatch('edit-message', { message_id: messageId, body: newBody }).then(updated => {
            if (!updated) return null;
            const s = Alpine.store('fcb');
            const msgs = s.messages[convId] || [];
            const idx = msgs.findIndex(m => m.id === messageId);
            if (idx >= 0) { Object.assign(msgs[idx], updated); s.setMessages(convId, [...msgs]); }
            return updated;
        });
    };

    window.fcbDeleteMessage = function(convId, messageId) {
        return fcbApiPatch('delete-message', { message_id: messageId }).then(updated => {
            if (!updated) return null;
            const s = Alpine.store('fcb');
            const msgs = s.messages[convId] || [];
            const idx = msgs.findIndex(m => m.id === messageId);
            if (idx >= 0) { Object.assign(msgs[idx], updated); s.setMessages(convId, [...msgs]); }
            return updated;
        });
    };

    window.fcbDismissLinkPreview = function(msg, lpIdx) {
        const lp = msg.linkPreviews[lpIdx];
        if (!lp) return;
        msg.linkPreviews.splice(lpIdx, 1);
        fcbApiPost('dismiss-link-preview', { message_id: msg.id, url: lp.url });
    };

    window.fcbSaveBubbles = function(ids) {
        localStorage.setItem('fcb_open_bubbles', JSON.stringify(ids));
        document.cookie = 'fcb_open_bubbles=' + encodeURIComponent(JSON.stringify(ids)) + ';path=/;max-age=31536000;SameSite=Lax';
    };

    window.fcbLoadBubbles = function() {
        return JSON.parse(localStorage.getItem('fcb_open_bubbles') || '[]');
    };

    window.fcbSaveOpenChats = function(convId, open) {
        const chats = JSON.parse(localStorage.getItem('fcb_open_chats') || '{}');
        if (open) { chats[convId] = true; } else { delete chats[convId]; }
        localStorage.setItem('fcb_open_chats', JSON.stringify(chats));
    };

    window.fcbIsOpenChat = function(convId) {
        const chats = JSON.parse(localStorage.getItem('fcb_open_chats') || '{}');
        return !!chats[convId];
    };

    window.fcbOpenChatIds = function() {
        const s = Alpine.store('fcb');
        if (s.dockMode) return s.openChatId ? [s.openChatId] : [];
        return Object.keys(JSON.parse(localStorage.getItem('fcb_open_chats') || '{}')).map(Number);
    };

    window.fcbViewportMax = function() {
        const s = Alpine.store('fcb');
        if (!s.dockMode) return 99;
        const step = {{ ($bubbleSize ?? 48) + 16 }};
        const edge = (s.dockPosition === 'right' || s.dockPosition === 'left') ? window.innerHeight : window.innerWidth;
        return Math.max(1, Math.floor((edge - 32) / step) - 3);
    };

    window.fcbConfigMax = function() {
        const s = Alpine.store('fcb');
        return s.dockMode
            ? {{ config('filament-chat-bubbles.max_bubbles_dock', 10) }}
            : {{ config('filament-chat-bubbles.max_bubbles_free', 5) }};
    };

    // ----- Read Tracking (IntersectionObserver) -----
    window.fcbObserveRead = function(containerEl, convId) {
        if (containerEl._fcbObserver) {
            containerEl._fcbObserver.disconnect();
            clearTimeout(containerEl._fcbReadTimer);
        }

        let latestSeenId = 0;
        const observer = new IntersectionObserver((entries) => {
            let changed = false;
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                if (el.dataset.msgOwn === 'true') return;
                const id = parseInt(el.dataset.msgId);
                if (id > latestSeenId) {
                    latestSeenId = id;
                    changed = true;
                }
                observer.unobserve(el);
            });

            if (changed) {
                clearTimeout(containerEl._fcbReadTimer);
                containerEl._fcbReadTimer = setTimeout(() => {
                    const s = Alpine.store('fcb');
                    const prev = s.unread[convId] || 0;
                    s.unread[convId] = 0;
                    s.totalUnread = Math.max(0, s.totalUnread - prev);

                    fcbApiPost('mark-read', { conversation_id: convId, message_id: latestSeenId })
                    .then(data => {
                        if (data.remaining >= 0) {
                            s.unread[convId] = data.remaining;
                            s.totalUnread = Object.values(s.unread).reduce((a, b) => a + b, 0);
                        }
                    });
                }, 100);
            }
        }, { root: containerEl, threshold: 0.3 });

        containerEl.querySelectorAll('[data-msg-id]').forEach(el => observer.observe(el));
        containerEl._fcbObserver = observer;
    };

    // ----- Typing Throttle -----
    window._fcbTypingThrottles = {};
    window.fcbSendTyping = function(convId) {
        if (!convId) return;
        const now = Date.now();
        if (_fcbTypingThrottles[convId] && now - _fcbTypingThrottles[convId] < 2000) return;
        _fcbTypingThrottles[convId] = now;
        fcbApiPost('typing', { conversation_id: convId });
    };

    // ----- Format Shortcuts -----
    window.fcbHandleFormatKey = function(e, el) {
        if (!e.ctrlKey && !e.metaKey) return;
        const wrap = (before, after) => {
            e.preventDefault();
            const start = el.selectionStart;
            const end = el.selectionEnd;
            const val = el.value;
            const sel = val.substring(start, end);
            const replacement = before + sel + after;
            el.setRangeText(replacement, start, end, 'end');
            if (!sel) el.selectionStart = el.selectionEnd = start + before.length;
            el.dispatchEvent(new Event('input'));
        };
        if (e.key === 'e' && !e.shiftKey) wrap('`', '`');
        else if (e.key === 'e' && e.shiftKey) wrap('```\n', '\n```');
        else if (e.key === 'b') wrap('**', '**');
        else if (e.key === 'i') wrap('_', '_');
        else return;
        e.preventDefault();
    };

    // ----- Open Conversation -----
    window.fcbOpenConversation = function(conv) {
        const s = Alpine.store('fcb');
        s.openChat(conv);
        s.loadMessages(conv.id);
        if (s.unread[conv.id]) {
            s.markRead(conv.id);
            fcbApiPost('mark-read-all', { conversation_id: conv.id });
        }
    };

    // ----- Search -----
    window._fcbSearchTimer = null;
    window.fcbSearch = function(q, convId) {
        clearTimeout(_fcbSearchTimer);
        const s = Alpine.store('fcb');
        if (!q || q.length < 2) { s.searchResults = []; s.searchLoading = false; return; }
        s.searchLoading = true;
        _fcbSearchTimer = setTimeout(() => {
            const params = { q };
            if (convId) params.conversation_id = convId;
            fcbApi('search', params).then(r => {
                s.searchResults = r || [];
                s.searchLoading = false;
            });
        }, 300);
    };

    window.fcbGoToSearchResult = function(result) {
        const s = Alpine.store('fcb');
        if (s.chatId !== result.conversationId) {
            s.chatId = result.conversationId;
            s.chatName = result.conversationName;
            s.chatIsGroup = result.isGroup;
            s.chatAvatar = '';
            s.chatInitials = '';
            fcbLoad.messages(result.conversationId).then(() => {
                setTimeout(() => fcbScrollToMessage(result.conversationId, result.messageId, document.querySelector('.fcb-message-list')), 200);
            });
        } else {
            fcbScrollToMessage(result.conversationId, result.messageId, document.querySelector('.fcb-message-list'));
        }
    };

    // ----- Last Seen -----
    window.fcbLastSeen = function(isoString) {
        if (!isoString) return '';
        const d = new Date(isoString);
        const now = new Date();
        const diff = now - d;
        const mins = Math.floor(diff / 60000);
        if (mins < 1) return '{{ __('last seen just now') }}';
        if (mins < 60) return '{{ __('last seen :min min ago') }}'.replace(':min', mins);
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const yesterday = new Date(today - 86400000);
        const time = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        if (d >= today) return '{{ __('last seen today at :time') }}'.replace(':time', time);
        if (d >= yesterday) return '{{ __('last seen yesterday at :time') }}'.replace(':time', time);
        return '{{ __('last seen :date') }}'.replace(':date', d.toLocaleDateString([], { day: '2-digit', month: 'short' }));
    };

    // ----- Inline Markdown -----
    window.fcbIsEmojiOnly = function(text) {
        const stripped = text.replace(/\s/g, '');
        const emojiRegex = /^(?:\p{Emoji_Presentation}|\p{Emoji}\uFE0F){1,3}$/u;
        return emojiRegex.test(stripped);
    };

    window.fcbMarkdown = function(text) {
        if (fcbIsEmojiOnly(text)) return '<span class="fcb-emoji-only">' + text.trim() + '</span>';
        const esc = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        return esc
            .replace(/```(\w*)\n?([\s\S]*?)```/g, '<pre class="fcb-md-codeblock"><code>$2</code></pre>')
            .replace(/`([^`]+)`/g, '<code class="fcb-md-code">$1</code>')
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/__(.+?)__/g, '<strong>$1</strong>')
            .replace(/\*(.+?)\*/g, '<em>$1</em>')
            .replace(/_(.+?)_/g, '<em>$1</em>')
            .replace(/~~(.+?)~~/g, '<del>$1</del>')
            .replace(/^[-*] (.+)$/gm, '<li>$1</li>')
            .replace(/((?:<li>.*<\/li>\n?)+)/g, '<ul class="fcb-md-list">$1</ul>')
            .replace(/\n/g, '<br>');
    };

    // ----- Timestamp Formatting (browser timezone) -----
    window.fcbFormatMsg = function(msg) {
        if (!msg.timestamp || msg._formatted) return;
        const d = new Date(msg.timestamp);
        msg.time = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        msg.date = d.toLocaleDateString([], { day: '2-digit', month: 'short', year: 'numeric' });
        msg.dateKey = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        msg._formatted = true;
    };

    window.fcbFormatMessages = function(msgs) {
        msgs.forEach(m => fcbFormatMsg(m));
    };

    // ----- Show Date Computation -----
    window.fcbComputeShowDate = function(dateKey, existingMessages) {
        return !existingMessages.length || existingMessages[0].dateKey !== dateKey;
    };

    // ----- Scroll Helpers -----
    window.fcbGetMessageContainer = function(fromEl) {
        let el = fromEl?.closest('.fcb-chat-input');
        while (el) {
            el = el.parentElement;
            const list = el?.querySelector('.fcb-message-list');
            if (list) return list;
        }
        return null;
    };

    window.fcbIsNearBottom = function(convId) {
        const refs = ['bubbleMessages', 'sidebarMessages'];
        for (const ref of refs) {
            const c = document.querySelector('[x-ref=' + ref + ']');
            if (c && Math.abs(c.scrollTop) < 80) return true;
        }
        return true;
    };

    window.fcbScrollAllToBottom = function(convId) {
        document.querySelectorAll('[x-ref=bubbleMessages], [x-ref=sidebarMessages]').forEach(c => c.scrollTop = 0);
    };

    // ----- New Message Highlight -----
    window.fcbHighlightMessage = function(msg) {
        msg.fresh = true;
        setTimeout(() => msg.fresh = false, 600);
    };

    // ----- Scroll to Message (with lazy-load fallback) -----
    window.fcbScrollToMessage = async function(convId, messageId, containerEl) {
        if (!containerEl) return;
        containerEl.querySelectorAll('.fcb-search-highlight').forEach(el => el.classList.remove('fcb-search-highlight', 'ring-2', 'ring-primary-300', 'dark:ring-primary-500/40'));
        const tryScroll = () => {
            const el = containerEl.querySelector('[data-msg-id="' + messageId + '"]');
            if (!el) return false;
            el.scrollIntoView({ block: 'center' });
            const bubble = el.querySelector('.fcb-msg-bubble');
            if (bubble) { bubble.classList.add('fcb-search-highlight', 'ring-2', 'ring-primary-300', 'dark:ring-primary-500/40'); }
            return true;
        };
        if (tryScroll()) return;
        const s = Alpine.store('fcb');
        for (let attempts = 0; attempts < 10; attempts++) {
            if (!s.hasMore[convId]) break;
            const msgs = s.messages[convId] || [];
            const oldestId = msgs.length ? msgs[msgs.length - 1].id : null;
            if (!oldestId || String(oldestId).startsWith('tmp_')) break;
            await fcbLoad.messages(convId, oldestId);
            await new Promise(r => setTimeout(r, 50));
            if (tryScroll()) return;
        }
    };

    // ----- Notification Sound -----
    window.fcbNotifySound = null;
    window.fcbPlaySound = function() {
        try {
            if (!fcbNotifySound) {
                fcbNotifySound = new Audio('{{ config('filament-chat-bubbles.notification_sound', '/vendor/filament-chat-bubbles/chat-pop.mp3') }}');
            }
            fcbNotifySound.currentTime = 0;
            fcbNotifySound.volume = 0.3;
            fcbNotifySound.play().catch(() => {});
        } catch {}
    };

    // ----- Push Notification Registration -----
    window.fcbUrlBase64ToUint8Array = function(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw = atob(base64);
        const arr = new Uint8Array(raw.length);
        for (let i = 0; i < raw.length; i++) arr[i] = raw.charCodeAt(i);
        return arr;
    };

    window.fcbRegisterPush = async function(force) {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;
        if (Notification.permission === 'denied') return;
        if (!force && localStorage.getItem('fcb_push_enabled') === 'false') return;

        if (Notification.permission === 'default') {
            const result = await Notification.requestPermission();
            if (result !== 'granted') return;
        }

        try {
            const reg = await navigator.serviceWorker.register('/sw.js');
            await navigator.serviceWorker.ready;

            const existingSub = await reg.pushManager.getSubscription();
            if (existingSub && !force) return;
            if (existingSub && force) await existingSub.unsubscribe();

            const sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: fcbUrlBase64ToUint8Array('{{ config('webpush.vapid.public_key') }}')
            });

            const key = sub.getKey('p256dh');
            const auth = sub.getKey('auth');

            await fetch('/webpush/subscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    endpoint: sub.endpoint,
                    keys: {
                        p256dh: key ? btoa(String.fromCharCode(...new Uint8Array(key))) : '',
                        auth: auth ? btoa(String.fromCharCode(...new Uint8Array(auth))) : '',
                    },
                    content_encoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0],
                }),
            });
        } catch (e) {
            console.warn('FCB: Push registration failed', e);
        }
    };
</script>
