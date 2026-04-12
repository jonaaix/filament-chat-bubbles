# Feature 21: Favoriten & Lesezeichen (Bookmarks / Starred Messages)

**Beschreibung:**
Nutzer können einzelne Nachrichten als Favorit markieren (Stern-Icon) und später in einer zentralen "Gespeicherte Nachrichten"-Ansicht wiederfinden — wie bei Telegram Saved Messages. Favoriten sind privat (nur der eigene Nutzer sieht sie) und konversationsübergreifend. Ideal um Links, Infos oder wichtige Entscheidungen schnell wiederzufinden, ohne die ganze Chat-Historie durchsuchen zu müssen. Favoriten können mit eigenen Notizen annotiert werden.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_bookmarks`: `id`, `user_id` (FK), `message_id` (FK), `note` (nullable text), `created_at`
   - Unique-Constraint auf `(user_id, message_id)` — jede Nachricht nur einmal pro User
   - `php artisan make:migration create_fcb_bookmarks_table`

2. **Model:**
   - Neues Model `ChatBookmark` mit Relations: `user()`, `message()` (mit eager-load `message.conversation`, `message.user`)
   - `ChatMessage`: Neue Relation `bookmarks()` (HasMany)
   - User-Model (via Trait): `chatBookmarks()` (HasMany)

3. **API Endpoints:**
   - `POST /fcb/bookmark` — Body: `{ messageId, note?: string }` — Nachricht als Favorit markieren
   - `DELETE /fcb/bookmark/{messageId}` — Favorit entfernen
   - `PATCH /fcb/bookmark/{messageId}` — Notiz aktualisieren
   - `GET /fcb/bookmarks?page=1` — Paginierte Liste aller Favoriten (neueste zuerst)
     - Response: `[{ id, message: { id, body, userName, avatar, time, date, conversationId, conversationName }, note, createdAt }]`

4. **MessageSerializer erweitern:**
   - Neues Feld `isBookmarked: bool` — ob der aktuelle User diese Nachricht als Favorit hat
   - Berechnung: Left-Join oder Subquery auf `fcb_bookmarks` mit Auth-User-ID
   - Performance: Nur für sichtbare Messages berechnen (Batch-Query statt N+1)

5. **Alpine Store erweitern:**
   - Neue Properties:
     - `bookmarkedMessageIds: new Set()` — für schnelle Lookup im Chat
     - `bookmarks: []` — vollständige Liste für die Bookmarks-View
     - `bookmarksLoaded: false`
   - Methode `toggleBookmark(msgId)` — POST/DELETE + lokales Set-Update
   - Methode `updateBookmarkNote(msgId, note)` — PATCH
   - Methode `loadBookmarks(page)` — GET + Append (Infinite Scroll)

6. **UI — Bookmark-Aktion auf Nachrichten:**
   - Im Hover-/Long-Press-Menü: Stern-Icon (☆ leer / ★ gefüllt)
   - Quick-Action: Doppelklick auf Nachricht (konfigurierbar) als Shortcut
   - Beim Bookmarken: Optionaler Notiz-Dialog (kleines Textfeld + "Speichern"/"Ohne Notiz")
   - Visuelles Feedback: Kurze Stern-Animation (Scale + Gold-Farbe, 300ms)

7. **UI — Bookmark-Indikator im Chat:**
   - In `message-alpine.blade.php`: Wenn `msg.isBookmarked`, kleines goldenes Stern-Icon (★) neben dem Zeitstempel
   - Dezent, `text-amber-400`, nur für den eigenen User sichtbar

8. **UI — Gespeicherte-Nachrichten-View:**
   - Neuer View `$store.fcb.view = 'bookmarks'` (erreichbar aus Konversationsliste-Header oder Settings)
   - Neues Partial `slideover-bookmarks.blade.php`
   - Layout: Chronologische Liste, gruppiert nach Conversation
     - Conversation-Header: Name + Avatar (klickbar → öffnet Chat)
     - Darunter: Gespeicherte Nachrichten mit Body, Absender, Datum
     - Notiz-Feld: Unter der Nachricht, editierbar (Klick → Inline-Edit)
   - Aktionen pro Eintrag: "Im Chat anzeigen" (scrollt zur Nachricht), "Notiz bearbeiten", "Entfernen" (Stern)
   - Suchfeld oben: Filtert Bookmarks nach Body-Text oder Notiz
   - Infinite Scroll für Paginierung

9. **Keyboard Shortcut:**
   - `Ctrl+D` / `Cmd+D` — Schnell-Bookmark für die zuletzt fokussierte Nachricht
   - `Ctrl+Shift+B` / `Cmd+Shift+B` — Öffnet Bookmarks-View

---
