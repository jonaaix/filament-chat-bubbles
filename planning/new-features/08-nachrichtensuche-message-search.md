# Feature 8: Nachrichtensuche (Message Search)

**Beschreibung:**
Globale und konversationsbezogene Volltextsuche über alle Chat-Nachrichten. Ein Suchfeld in der Konversationsliste durchsucht alle Chats gleichzeitig, ein Suchfeld im Chat-Header durchsucht nur die aktuelle Konversation. Treffer werden hervorgehoben, und der Nutzer kann zwischen Treffern navigieren (Pfeil hoch/runter). Beim Klick auf einen Treffer scrollt der Chat zur entsprechenden Nachricht.

**Umsetzungsplan:**

1. **Datenbank-Index:**
   - Fulltext-Index auf `fcb_messages.body` (MySQL/MariaDB FULLTEXT)
   - `php artisan make:migration add_fulltext_index_to_fcb_messages`
   - Fallback: `LIKE '%query%'` für SQLite (Tests) mit `COLLATE NOCASE`

2. **API Endpoints:**
   - `GET /fcb/search?q={query}&conversation_id={optional}` in `ChatApiController`
   - Parameter: `q` (min. 2 Zeichen), `conversation_id` (optional, schränkt auf eine Conversation ein)
   - Response: `[{ messageId, conversationId, conversationName, body (highlighted), userName, time, date }]`
   - Limit: 50 Ergebnisse, sortiert nach Relevanz (MATCH score) dann Datum
   - Auth-Check: Nur Nachrichten aus eigenen Conversations

3. **Search Highlighting (Server):**
   - `MessageSearchSerializer` Klasse in `Support/`
   - Methode `highlight(string $body, string $query): string` — Wraps matches in `<mark>` Tags
   - HTML-Escape des Body VOR dem Highlighting (XSS-Schutz)
   - Query-Splitting auf Worte für Multi-Word-Suche

4. **Alpine Store erweitern:**
   - Neue Properties:
     - `searchMode: false` — Toggle für Such-UI
     - `searchQuery: ''` — Suchtext
     - `searchResults: []` — Treffer-Liste
     - `searchIndex: -1` — Aktuell fokussierter Treffer
     - `searchLoading: false`
   - Methode `search(q)` — Debounced API-Call (300ms), setzt Ergebnisse
   - Methode `nextResult()` / `prevResult()` — Navigation durch Treffer
   - Methode `goToResult(result)` — Öffnet Conversation und scrollt zur Nachricht

5. **UI — Globale Suche (Konversationsliste):**
   - Neuer View `$store.fcb.view = 'search'` mit dediziertem Partial `slideover-search.blade.php`
   - Suchfeld oben (autofocus), Ergebnisse darunter als Karten
   - Jede Karte: Konversationsname, Absender, Snippet mit Highlighting, Datum
   - Klick: Öffnet Conversation, scrollt zur Nachricht, hebt sie hervor

6. **UI — Konversationssuche (im Chat):**
   - Lupe-Icon im Chat-Header (neben dem Konversationsnamen)
   - Klick: Suchleiste schiebt sich ein (slide-down), ersetzt Header temporär
   - Ergebnisse: Gelbe Highlight-Hintergrundfarbe im Chat-Verlauf für alle Treffer
   - Pfeil-Buttons ▲▼ in der Suchleiste zur Navigation zwischen Treffern
   - ESC oder X: Suchleiste schließen, Highlights entfernen

7. **Client-seitige Highlight-Integration:**
   - Bei Konversationssuche: Alle Messages im Store durchsuchen und `highlightRanges` setzen
   - In `message-alpine.blade.php`: Wenn `msg.highlightRanges`, Body mit `<mark>` rendern
   - `x-html` statt `x-text` für highlighted Body (nur wenn Suche aktiv, sonst `x-text` für XSS-Schutz)

8. **Keyboard Shortcuts:**
   - `Ctrl+F` / `Cmd+F` — öffnet Konversationssuche (wenn Chat offen)
   - `Ctrl+Shift+F` / `Cmd+Shift+F` — öffnet globale Suche
   - `Enter` — nächster Treffer, `Shift+Enter` — vorheriger Treffer
   - `Escape` — Suche schließen

---
