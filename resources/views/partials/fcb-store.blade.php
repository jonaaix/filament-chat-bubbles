<script>
    // ----- Cache Layer -----
    window.fcbCache = {
        VERSION: 3,
        KEY: 'fcb_cache',
        _read() {
            try {
                const raw = JSON.parse(localStorage.getItem(this.KEY));
                if (raw?.v === this.VERSION) return raw;
            } catch {}
            return { v: this.VERSION, conversations: [], messages: {}, users: [], synced: {} };
        },
        _write(data) {
            data.v = this.VERSION;
            try {
                localStorage.setItem(this.KEY, JSON.stringify(data));
            } catch {
                data.messages = {};
                try { localStorage.setItem(this.KEY, JSON.stringify(data)); } catch {}
            }
        },
        getConversations() { return this._read().conversations; },
        setConversations(list) { const d = this._read(); d.conversations = list; d.synced.conversations = Date.now(); this._write(d); },
        getMessages(convId) { return this._read().messages[convId] || []; },
        setMessages(convId, msgs) { const d = this._read(); d.messages[convId] = msgs.slice(0, 50); d.synced['msg_' + convId] = Date.now(); this._write(d); },
        appendMessage(convId, msg) {
            const d = this._read();
            if (!d.messages[convId]) d.messages[convId] = [];
            d.messages[convId].unshift(msg);
            if (d.messages[convId].length > 50) d.messages[convId] = d.messages[convId].slice(0, 50);
            this._write(d);
        },
        getUsers() { return this._read().users; },
        setUsers(list) { const d = this._read(); d.users = list; d.synced.users = Date.now(); this._write(d); },
        clear() { localStorage.removeItem(this.KEY); }
    };

    // ----- API Layer -----
    window.fcbApi = function(path, params) {
        const url = '/fcb/' + path + (params ? '?' + new URLSearchParams(params) : '');
        return fetch(url, { headers: { 'Accept': 'application/json' } }).then(r => r.json());
    };

    window.fcbApiPost = function(path, data) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        return fetch('/fcb/' + path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify(data),
        }).then(r => r.ok ? (r.status === 204 ? null : r.json()) : null);
    };

    window.fcbApiPatch = function(path, data) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        return fetch('/fcb/' + path, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify(data),
        }).then(r => r.ok ? r.json() : null);
    };

    // ----- Store -----
    document.addEventListener('alpine:init', () => {
        Alpine.store('fcb', {

            // ── UI Navigation ──
            view: 'list',
            filterQ: '',
            newQ: '',
            loading: { conversations: false, messages: false, users: false },

            // ── Active Chat ──
            chatId: null,
            chatName: '',
            chatAvatar: '',
            chatInitials: '',
            chatIsGroup: false,
            chatMembers: [],

            openChat(conv) {
                this.chatId = conv.id;
                this.chatName = conv.name;
                this.chatAvatar = conv.avatar;
                this.chatInitials = conv.initials;
                this.chatIsGroup = conv.isGroup || false;
            },

            // ── Conversations ──
            conversations: fcbCache.getConversations(),
            users: fcbCache.getUsers(),

            async loadConversations() {
                this.loading.conversations = true;
                try {
                    const fresh = await fcbApi('conversations');
                    this.conversations = fresh;
                    this.syncUnread(fresh);
                    fcbCache.setConversations(fresh);
                } finally { this.loading.conversations = false; }
            },

            async loadUsers() {
                this.loading.users = true;
                try {
                    const fresh = await fcbApi('users');
                    this.users = fresh;
                    fcbCache.setUsers(fresh);
                } finally { this.loading.users = false; }
            },

            // ── Messages ──
            messages: {},
            hasMore: {},

            setMessages(convId, msgs) {
                fcbFormatMessages(msgs);
                this.messages = { ...this.messages, [convId]: msgs };
            },

            async loadMessages(convId, beforeId) {
                if (!beforeId) this.setMessages(convId, fcbCache.getMessages(convId));
                this.loading.messages = true;
                try {
                    const params = { conversation_id: convId };
                    if (beforeId) params.before_id = beforeId;
                    const res = await fcbApi('messages', params);
                    const fresh = res.messages || res;
                    this.hasMore = { ...this.hasMore, [convId]: res.hasMore ?? false };
                    if (beforeId) {
                        const current = this.messages[convId] || [];
                        this.setMessages(convId, [...current, ...fresh]);
                    } else {
                        this.setMessages(convId, fresh);
                        fcbCache.setMessages(convId, fresh);
                    }
                } finally { this.loading.messages = false; }
            },

            // ── Editing ──
            editingMessage: null,
            startEditing(msg, convId) { this.editingMessage = { id: msg.id, convId, body: msg.body }; },
            cancelEditing() { this.editingMessage = null; },

            // ── Reply ──
            replyingTo: null,
            setReply(msg, convId) { this.cancelEditing(); this.replyingTo = { id: msg.id, convId, name: msg.name, body: msg.body }; },
            clearReply() { this.replyingTo = null; },

            // ── Drafts ──
            drafts: JSON.parse(localStorage.getItem('fcb_drafts') || '{}'),
            getDraft(convId) { return this.drafts[convId] || ''; },
            setDraft(convId, text) {
                const updated = { ...this.drafts };
                if (text?.trim()) { updated[convId] = text; } else { delete updated[convId]; }
                this.drafts = updated;
                localStorage.setItem('fcb_drafts', JSON.stringify(updated));
            },

            // ── Typing ──
            typing: {},
            _typingTimers: {},
            setTyping(convId, userId, name) {
                const key = convId + '_' + userId;
                if (this._typingTimers[key]) clearTimeout(this._typingTimers[key]);
                const list = (this.typing[convId] || []).filter(t => t.userId !== userId);
                list.push({ userId, name });
                this.typing = { ...this.typing, [convId]: list };
                this._typingTimers[key] = setTimeout(() => this.clearTyping(convId, userId), 3000);
            },
            clearTyping(convId, userId) {
                const list = (this.typing[convId] || []).filter(t => t.userId !== userId);
                this.typing = { ...this.typing, [convId]: list };
            },

            // ── Unread ──
            unread: fcbCache.getConversations().reduce((m, c) => { if (c.unread) m[c.id] = c.unread; return m; }, {}),
            totalUnread: 0,
            markRead(convId) {
                const prev = this.unread[convId] || 0;
                this.unread = { ...this.unread, [convId]: 0 };
                this.totalUnread = Math.max(0, this.totalUnread - prev);
            },
            syncUnread(conversations) {
                const u = {};
                conversations.forEach(c => { u[c.id] = c.unread || 0; });
                this.unread = u;
                this.totalUnread = Object.values(u).reduce((s, v) => s + v, 0);
            },
            incrUnread(convId) {
                this.unread = { ...this.unread, [convId]: (this.unread[convId] || 0) + 1 };
                this.totalUnread++;
            },

            // ── Presence ──
            onlineUsers: {},
            presenceStatus(userId) {
                const u = this.onlineUsers[userId];
                if (!u) return 'offline';
                return u.idle ? 'idle' : 'online';
            },
            setOnlineUsers(users) {
                const map = {};
                users.forEach(u => { map[u.id] = { idle: false }; });
                this.onlineUsers = map;
            },
            userJoined(user) {
                this.onlineUsers = { ...this.onlineUsers, [user.id]: { idle: false } };
            },
            userLeft(user) {
                const copy = { ...this.onlineUsers };
                delete copy[user.id];
                this.onlineUsers = copy;
            },
            setUserIdle(userId, idle) {
                if (this.onlineUsers[userId]) {
                    this.onlineUsers = { ...this.onlineUsers, [userId]: { idle } };
                }
            },

            // ── Dock / Bubbles ──
            dockMode: JSON.parse(localStorage.getItem('fcb_dock_mode') ?? 'true'),
            dockPosition: localStorage.getItem('fcb_dock_position') || 'bottom',
            openChatId: null,
            bubbleZ: {},
            bubbleZCounter: 31,
            dismissedBubbles: {},
            dockBubbles: [],
            bringToFront(convId) {
                if (this.bubbleZCounter >= 99) { this.bubbleZCounter = 31; this.bubbleZ = {}; }
                this.bubbleZ = { ...this.bubbleZ, [convId]: ++this.bubbleZCounter };
            },
            setDockMode(enabled) {
                this.dockMode = enabled;
                localStorage.setItem('fcb_dock_mode', JSON.stringify(enabled));
                this.openChatId = null;
                localStorage.setItem('fcb_open_chats', '{}');
                setTimeout(() => window.fcbCleanBubbles?.(), 100);
            },
            setDockPosition(pos) {
                this.dockPosition = pos;
                localStorage.setItem('fcb_dock_position', pos);
                setTimeout(() => window.fcbCleanBubbles?.(), 100);
            },

            // ── Groups ──
            groupName: '',
            groupSelected: [],

            // ── Search ──
            searchOpen: false,
            searchQuery: '',
            searchResults: [],
            searchLoading: false,
            searchConvId: null,
        });
    });

    // ----- Loaders (backward compat) -----
    window.fcbLoad = {
        conversations: () => Alpine.store('fcb').loadConversations(),
        messages: (convId, beforeId) => Alpine.store('fcb').loadMessages(convId, beforeId),
        users: () => Alpine.store('fcb').loadUsers(),
    };
</script>
