# Feature 27: Nachrichtenthreads / Sub-Conversations (Message Threads)

**Beschreibung:**
Slack-ähnliche Threads: Nutzer können auf eine beliebige Nachricht eine Thread-Diskussion starten. Der Thread öffnet sich als separate Unter-Ansicht und hält die Hauptkonversation sauber. Im Hauptchat erscheint unter der Original-Nachricht ein kompakter "X Antworten"-Link mit den Avataren der Thread-Teilnehmer. Ideal für Gruppenchats, in denen mehrere Themen gleichzeitig diskutiert werden, ohne dass der Hauptverlauf unübersichtlich wird.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `thread_root_id` (nullable FK → `fcb_messages.id`) auf `fcb_messages`
   - Neues Feld `thread_reply_count` (int, default 0) auf `fcb_messages` — denormalisierter Counter auf der Root-Nachricht
   - Neues Feld `thread_last_reply_at` (nullable timestamp) auf `fcb_messages` — für Sortierung
   - `php artisan make:migration add_threading_to_fcb_messages`
   - Index auf `thread_root_id` für schnelle Thread-Abfragen

2. **Model Update:**
   - `ChatMessage`: Relation `threadReplies()` (HasMany, `thread_root_id`) ordered by `created_at asc`
   - `ChatMessage`: Relation `threadRoot()` (BelongsTo, self-referencing)
   - `ChatMessage`: Accessor `isThreadRoot(): bool` — `thread_reply_count > 0`
   - `ChatMessage`: Accessor `isThreadReply(): bool` — `thread_root_id !== null`
   - `ChatMessage`: Methode `threadParticipantIds(): array` — distinct `user_id` aus allen Replies

3. **QueriesData anpassen:**
   - `getChatMessages()`: Thread-Replies aus dem Hauptverlauf ausschließen (`whereNull('thread_root_id')`)
   - Neue Methode `getThreadMessages(int $rootMessageId): Collection`
   - Thread-Root-Messages: Eager-load `thread_reply_count`, `thread_last_reply_at`, und die letzten 3 Reply-User (für Avatar-Anzeige)

4. **API Endpoints:**
   - `POST /fcb/send-message` erweitern: Optionales Feld `threadRootId`
     - Wenn gesetzt: Message wird als Thread-Reply erstellt, `thread_reply_count` auf Root inkrementiert
     - Broadcasting: An Conversation-Teilnehmer UND Thread-Subscriber (User die im Thread geantwortet haben)
   - `GET /fcb/thread/{messageId}` — Alle Replies des Threads laden
     - Response: `{ root: {message}, replies: [{message}], participants: [{user}] }`
   - `POST /fcb/thread/{messageId}/subscribe` — Thread-Notifications aktivieren (auch ohne Reply)
   - `DELETE /fcb/thread/{messageId}/subscribe` — Thread-Notifications deaktivieren

5. **Broadcasting:**
   - Bestehendes `ChatMessageSent` um `threadRootId` erweitern
   - Neues Event `ThreadUpdated` — informiert Hauptchat über neuen Reply-Count
   - Payload: `{ conversationId, rootMessageId, replyCount, lastReplyAt, lastReplyUser }`

6. **MessageSerializer erweitern:**
   - Für Hauptchat-Messages: `thread: { replyCount, lastReplyAt, participantAvatars: [string] } | null`
   - Für Thread-Messages: Gleiche Struktur wie normale Messages + `threadRootId`
   - `participantAvatars` — Array der letzten 3 einzigartigen Avatare

7. **Alpine Store erweitern:**
   - Neue Properties:
     - `threadRootId: null` — aktuell geöffneter Thread
     - `threadMessages: []` — Messages des geöffneten Threads
     - `threadLoading: false`
   - Methode `openThread(rootMsgId)` — GET Thread-Messages, setzt View
   - Methode `closeThread()` — zurück zum Hauptchat
   - Methode `sendThreadReply(rootMsgId, body)` — POST mit `threadRootId`
   - Echo-Listener für `.ThreadUpdated`: Aktualisiert Reply-Count auf Root-Message im Hauptchat

8. **UI — Thread-Indikator im Hauptchat:**
   - In `message-alpine.blade.php`: Unter der Nachrichtenblase, wenn `msg.thread`:
     - Stacked Avatare (3 kleine runde Bilder, überlappend, 20px)
     - Text: "X Antworten" (klickbar, primary-Farbe)
     - Letzte Antwort: Zeitstempel "Letzte Antwort vor 5 Min."
   - Hover: Leichter Hintergrund-Highlight auf der gesamten Zeile

9. **UI — Thread-Ansicht:**
   - Neuer View oder Split-Panel (je nach Platz):
   - **Im Slideover**: Thread ersetzt die Chat-Ansicht temporär mit Back-Button
     - Header: "Thread" + Original-Nachricht kompakt (Autor + Body-Preview)
     - Darunter: Thread-Replies chronologisch
     - Unten: Chat-Input (mit Platzhalter "In Thread antworten…")
   - **In Floating-Bubbles**: Thread öffnet sich als zweites überlappendes Panel
   - Original-Nachricht oben fixiert (grauer Hintergrund, nicht scrollbar)
   - Trennlinie zwischen Root und Replies: "X Antworten"

10. **UI — Thread starten:**
    - Im Hover-/Long-Press-Menü: Thread-Icon (Sprechblasen-Kette)
    - Alternativ: Swipe-Left auf Nachricht → "Thread starten"
    - Öffnet Thread-View mit leerem Reply-Bereich

11. **Notification-Logik:**
    - Thread-Teilnehmer (wer geantwortet oder subscribed hat) bekommen Notification bei neuen Replies
    - Conversation-Teilnehmer die NICHT im Thread sind: Nur initialen "Thread gestartet" Hinweis
    - Thread-Mute unabhängig von Conversation-Mute

---
