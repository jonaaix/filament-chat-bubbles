# Feature 2: Nachricht bearbeiten (Edit Message)

**Beschreibung:**
Nutzer können eigene gesendete Nachrichten innerhalb eines Zeitfensters (z.B. 15 Minuten) bearbeiten. Die bearbeitete Nachricht zeigt einen dezenten "(bearbeitet)"-Hinweis. Andere Teilnehmer sehen die Änderung in Echtzeit.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `edited_at` (nullable timestamp) auf `fcb_messages`
   - `php artisan make:migration add_edited_at_to_fcb_messages`

2. **Model Update:**
   - `ChatMessage`: Cast `edited_at` als datetime
   - Methode `isEditable(): bool` — prüft `user_id === auth && created_at > now - 15min`

3. **API Endpoint:**
   - `PATCH /fcb/messages/{id}` in `ChatApiController`
   - Validierung: Eigentümerschaft, Zeitfenster, body nicht leer
   - Setzt `body` und `edited_at = now()`
   - Dispatcht neues `ChatMessageEdited` Broadcasting-Event

4. **Broadcasting:**
   - Neues Event `ChatMessageEdited` an alle Teilnehmer
   - Payload: `{ conversationId, messageId, body, editedAt }`

5. **Alpine Integration:**
   - Echo-Listener für `.ChatMessageEdited`
   - Update der Message im Store: `$store.fcb.messages[convId]` durchsuchen und body ersetzen
   - Neues Flag `editedAt` im Message-Objekt

6. **UI — Edit-Modus:**
   - Auf eigenen Nachrichten: Long-Press (Mobile) oder Hover-Menü mit Stift-Icon
   - Klick öffnet Inline-Edit: Body wird zum editierbaren Textarea
   - Enter speichert, Escape bricht ab
   - "(bearbeitet)" Label in `message-alpine.blade.php` neben Zeitstempel

7. **MessageSerializer erweitern:**
   - `editedAt` Feld hinzufügen
   - `isEditable` Boolean für eigene Nachrichten (für UI-Steuerung)

---
