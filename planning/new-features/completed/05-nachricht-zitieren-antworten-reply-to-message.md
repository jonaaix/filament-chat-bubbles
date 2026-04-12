# Feature 5: Nachricht zitieren / Antworten (Reply to Message)

**Beschreibung:**
Nutzer können auf eine bestimmte Nachricht antworten. Die Antwort enthält einen kompakten Vorschau-Block der zitierten Original-Nachricht (Name + gekürzer Body). Beim Klick auf das Zitat scrollt der Chat zur Original-Nachricht und hebt sie kurz hervor. Dies verbessert die Übersicht in aktiven Gruppenchats erheblich.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `reply_to_id` (nullable FK → `fcb_messages.id`) auf `fcb_messages`
   - `php artisan make:migration add_reply_to_id_to_fcb_messages`
   - Index auf `reply_to_id`

2. **Model Update:**
   - `ChatMessage`: Neue Relation `replyTo()` (BelongsTo, self-referencing)
   - `ChatMessage`: Neue Relation `replies()` (HasMany)
   - Eager-Loading in `QueriesData::getChatMessages()` um `replyTo.user` erweitern

3. **API Endpoint anpassen:**
   - `POST /fcb/send-message` akzeptiert optionales Feld `replyToId`
   - Validierung: Reply-Message muss in derselben Conversation sein
   - `ChatMessageSent` Payload um Reply-Daten erweitern

4. **MessageSerializer erweitern:**
   - Neues Feld `replyTo: { id, userId, name, body (truncated 80 chars) } | null`
   - Body-Truncation mit `Str::limit()` serverseitig

5. **Alpine Integration:**
   - Neue Store-Property `replyingTo: null` — das Message-Objekt, auf das geantwortet wird
   - Methode `setReply(msg)` — setzt `replyingTo`
   - Methode `clearReply()` — setzt zurück
   - Beim Senden: `replyToId` an API übergeben, dann `clearReply()`

6. **UI — Reply-Auswahl:**
   - Swipe-Right-Geste auf Nachrichten (Touch) oder Reply-Icon im Hover-Menü
   - Bei Auswahl: Kompakte Reply-Preview-Bar über dem Chat-Input
   - Preview zeigt: Name des Original-Autors + gekürzte Nachricht + X-Button zum Abbrechen
   - Primary-farbiger linker Rand (4px)

7. **UI — Reply-Anzeige in Nachrichten:**
   - In `message-alpine.blade.php`: Wenn `msg.replyTo` existiert, zeige oberhalb des Body einen kompakten Block
   - Block: Abgerundetes Rechteck, grauer Hintergrund, Name (fett, primary) + Body (grau, 1 Zeile, ellipsis)
   - Klick auf Block: `scrollToMessage(msg.replyTo.id)` mit Smooth-Scroll und 600ms Highlight-Animation
   - Wiederverwendung des bestehenden `fcbHighlightMessage()` Mechanismus

8. **Scroll-to-Message Utility:**
   - `fcbScrollToMessage(messageId)` — findet DOM-Element `[data-msg-id="${id}"]`, scrollt hin
   - Fallback wenn Nachricht nicht im DOM (ältere Seite): Lade Nachrichten nach, dann scrolle

---
