# Feature 10: Nachricht weiterleiten (Forward Message)

**Beschreibung:**
Nachrichten können an andere Konversationen weitergeleitet werden — einzeln oder als Batch. Die weitergeleitete Nachricht zeigt einen "Weitergeleitet"-Label mit dem Original-Absender. Beim Weiterleiten öffnet sich ein Konversations-Picker, in dem eine oder mehrere Ziel-Conversations ausgewählt werden können. Attachments werden mitkopiert (Referenz, kein Re-Upload).

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `forwarded_from_id` (nullable FK → `fcb_messages.id`) auf `fcb_messages`
   - `php artisan make:migration add_forwarded_from_id_to_fcb_messages`
   - Index auf `forwarded_from_id`

2. **Model Update:**
   - `ChatMessage`: Neue Relation `forwardedFrom()` (BelongsTo, self-referencing)
   - `ChatMessage`: Methode `isForwarded(): bool`
   - `ChatMessage`: Accessor `originalSenderName(): ?string` — Name des Originalautors

3. **API Endpoint:**
   - `POST /fcb/forward` in `ChatApiController`
   - Body: `{ messageIds: [int], targetConversationIds: [int] }`
   - Validierung: Nutzer ist Teilnehmer aller Ziel-Conversations
   - Für jede Kombination: Neue `ChatMessage` erstellen mit `forwarded_from_id`, gleichem Body
   - Attachments: Neue `ChatAttachment`-Einträge mit gleicher `path`/`disk` (shared storage, kein Copy)
   - Dispatcht `ChatMessageSent` für jede neue Nachricht (Echtzeit-Zustellung)

4. **MessageSerializer erweitern:**
   - Neues Feld `forwarded: { originalSender, originalTime } | null`
   - Nur Name und Zeit des Originals, nicht die vollständige Nachricht

5. **Alpine Store erweitern:**
   - Neue Properties:
     - `forwardingMessages: []` — IDs der zu weiterleitenden Nachrichten
     - `forwardMode: false` — Toggle für Forward-UI
   - Methode `startForward(messageIds)` — aktiviert Forward-Modus
   - Methode `executeForward(targetIds)` — POST an API, schließt Picker

6. **UI — Forward-Auslöser:**
   - Im Hover-/Long-Press-Menü der Nachricht: Pfeil-Icon (Forward)
   - Multi-Select-Modus: Checkbox neben jeder Nachricht, Floating Action Bar unten
   - Action Bar: "X Nachrichten weiterleiten" Button + Abbrechen

7. **UI — Konversations-Picker:**
   - Neues Partial `slideover-forward-picker.blade.php`
   - View: `$store.fcb.view = 'forward'`
   - Liste aller Conversations mit Checkboxen (Mehrfachauswahl)
   - Suchfeld zum Filtern
   - "Weiterleiten" Button unten (disabled wenn keine Auswahl)
   - Erfolgsmeldung: Toast/Snackbar "An X Chats weitergeleitet"

8. **UI — Forwarded-Label in Nachricht:**
   - In `message-alpine.blade.php`: Wenn `msg.forwarded`, kleines Label über dem Body
   - Label: Pfeil-Icon + "Weitergeleitet" + ggf. "von {Name}" (kursiv, kleinere Schrift, `text-gray-500`)
   - Bei Attachments: Werden normal inline angezeigt (Bild-Preview, Datei-Karte)

---
