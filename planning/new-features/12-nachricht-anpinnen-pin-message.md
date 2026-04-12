# Feature 12: Nachricht anpinnen (Pin Message)

**Beschreibung:**
Wichtige Nachrichten können in einer Konversation angepinnt werden. Gepinnte Nachrichten erscheinen in einer kompakten Leiste oben im Chat-Fenster und in einer dedizierten "Gepinnte Nachrichten"-Ansicht. Maximal 3 gleichzeitig gepinnte Nachrichten pro Conversation. Jeder Teilnehmer kann pinnen/entpinnen. Ideal für Team-Chats, um Entscheidungen, Links oder Aufgaben schnell wiederzufinden.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_pinned_messages`: `id`, `conversation_id` (FK), `message_id` (FK), `pinned_by` (FK → users), `pinned_at` (timestamp)
   - Unique-Constraint auf `(conversation_id, message_id)`
   - `php artisan make:migration create_fcb_pinned_messages_table`

2. **Model:**
   - Neues Model `ChatPinnedMessage` mit Relations: `conversation()`, `message()`, `pinnedBy()`
   - `ChatConversation`: Neue Relation `pinnedMessages()` (HasMany, ordered by `pinned_at desc`)
   - `ChatMessage`: Neue Relation `pin()` (HasOne through `fcb_pinned_messages`)
   - `ChatMessage`: Accessor `isPinned(): bool`

3. **API Endpoints:**
   - `POST /fcb/pin` — Body: `{ messageId }` — pinnt Nachricht (max 3 Prüfung serverseitig)
   - `DELETE /fcb/pin/{messageId}` — entpinnt Nachricht
   - `GET /fcb/pins/{conversationId}` — Liste aller gepinnten Nachrichten mit Details
   - Validierung: Teilnehmerschaft, Message gehört zur Conversation, Limit von 3

4. **Broadcasting:**
   - Neues Event `MessagePinned` — an alle Teilnehmer der Conversation
   - Payload: `{ conversationId, messageId, pinnedBy, pinnedMessage: { body, userName, time } }`
   - Neues Event `MessageUnpinned` — Payload: `{ conversationId, messageId }`

5. **Alpine Store erweitern:**
   - Neue Property `pinnedMessages: {}` — Map `convId → [{ messageId, body, userName, pinnedBy, pinnedAt }]`
   - Methode `pinMessage(convId, msgId)` — POST + lokales Hinzufügen
   - Methode `unpinMessage(convId, msgId)` — DELETE + lokales Entfernen
   - Echo-Listener für `.MessagePinned` und `.MessageUnpinned`

6. **UI — Pin-Banner im Chat:**
   - Oberhalb des Nachrichtenbereichs in `slideover-chat.blade.php` und `floating-bubble.blade.php`
   - Kompakte Leiste: Pin-Icon + Vorschau des neuesten gepinnten Texts (1 Zeile, ellipsis)
   - Klick auf Banner: Expandiert zu Mini-Liste aller Pins (max 3)
   - Klick auf einzelnen Pin: Scrollt zur Nachricht und hebt sie hervor
   - Klick auf X neben einem Pin: Entpinnen (mit Bestätigung)

7. **UI — Pin-Aktion:**
   - Im Hover-/Long-Press-Menü der Nachricht: Pin-Icon
   - Wenn bereits gepinnt: Anderes Icon + "Entpinnen"
   - Wenn 3 Pins erreicht: Hinweis "Maximal 3 gepinnte Nachrichten. Entpinne eine, um eine neue anzupinnen."

8. **UI — Gepinnte-Nachrichten-View:**
   - Neuer View `$store.fcb.view = 'pins'` (erreichbar aus Chat-Header)
   - Neues Partial `slideover-pins.blade.php`
   - Vollständige Ansicht aller Pins mit Body, Absender, Datum und Entpinnen-Button
   - Klick auf Nachricht: Zurück zum Chat, scrollt zur Position

9. **Gepinnte Nachricht im Chat markieren:**
   - In `message-alpine.blade.php`: Wenn `msg.isPinned`, kleines Pin-Icon in der oberen rechten Ecke der Nachrichtenblase
   - Dezenter goldfarbener Hintergrund-Akzent (`bg-amber-50 dark:bg-amber-900/10`)

---
