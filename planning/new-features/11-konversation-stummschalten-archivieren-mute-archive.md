# Feature 11: Konversation stummschalten & archivieren (Mute & Archive)

**Beschreibung:**
Nutzer können einzelne Konversationen stummschalten (keine Notifications, kein Sound, aber Nachrichten kommen weiter an) oder archivieren (aus der Hauptliste entfernt, in separatem Archiv-Bereich zugänglich). Stummschalten ist zeitlich begrenzbar: 1 Stunde, 8 Stunden, 1 Woche, oder dauerhaft. Ein durchgestrichenes Glocken-Icon zeigt den Mute-Status an. Archivierte Chats werden bei neuen Nachrichten automatisch wieder in die Hauptliste verschoben.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Felder auf `fcb_participants`:
     - `muted_until` (nullable timestamp) — `null` = nicht stummgeschaltet, Zeitstempel = bis wann, `9999-12-31` = dauerhaft
     - `archived_at` (nullable timestamp) — `null` = aktiv, Zeitstempel = wann archiviert
   - `php artisan make:migration add_muted_and_archived_to_fcb_participants`

2. **Model Update:**
   - `ChatParticipant`: Accessor `isMuted(): bool` — `muted_until !== null && muted_until > now()`
   - `ChatParticipant`: Accessor `isArchived(): bool` — `archived_at !== null`
   - `ChatParticipant`: Methode `mute(?Carbon $until = null)` — setzt `muted_until`
   - `ChatParticipant`: Methode `unmute()` — setzt `muted_until = null`
   - `ChatParticipant`: Methode `archive()` / `unarchive()`

3. **QueriesData anpassen:**
   - `getConversations()` — filtert archivierte Conversations standardmäßig aus
   - Neue Methode `getArchivedConversations()` — zeigt nur archivierte
   - Unarchive-Trigger: Bei eingehender Nachricht in archivierter Conversation → `archived_at = null`

4. **Notification-Flow anpassen:**
   - `SendChatPushNotification`: Vor dem Senden prüfen ob Empfänger die Conversation stummgeschaltet hat
   - Wenn `isMuted()`: Keine Push-Notification senden, keine Sound-Benachrichtigung
   - Unread-Badge wird trotzdem inkrementiert (Nachrichten gehen nicht verloren)

5. **API Endpoints:**
   - `POST /fcb/mute` — Body: `{ conversationId, duration: '1h' | '8h' | '1w' | 'forever' | null }`
   - `POST /fcb/archive` — Body: `{ conversationId }`
   - `POST /fcb/unarchive` — Body: `{ conversationId }`
   - `GET /fcb/archived` — Liste archivierter Conversations

6. **SerializesData erweitern:**
   - `fetchConversations()`: Neues Feld `muted: bool` und `archived: bool` pro Conversation
   - `fetchArchivedConversations()`: Separater Serializer für Archiv-Liste

7. **Alpine Store erweitern:**
   - Neue Properties:
     - `archivedConversations: []`
     - `showArchived: false`
   - Methode `muteConversation(convId, duration)` — POST + lokales Update
   - Methode `unmuteConversation(convId)` — POST + lokales Update
   - Methode `archiveConversation(convId)` — POST, entfernt aus `conversations`, fügt in `archivedConversations` hinzu
   - Methode `unarchiveConversation(convId)` — umgekehrt
   - Sound-Logik in `fcbPlaySound()`: Skip wenn `conv.muted === true`

8. **UI — Mute:**
   - Konversationsliste: Swipe-Left-Action oder Kontextmenü (Long-Press) → "Stummschalten"
   - Auswahl-Dialog: "1 Stunde", "8 Stunden", "1 Woche", "Immer", "Stummschaltung aufheben"
   - Stummgeschaltete Conversations: Durchgestrichene Glocke neben dem Namen
   - Im Chat-Header: Mute-Icon klickbar zum Aufheben

9. **UI — Archiv:**
   - Konversationsliste: Swipe-Left-Action → "Archivieren"
   - Am Ende der Konversationsliste: "Archivierte Chats (X)" Zeile
   - Klick öffnet Archiv-View (`$store.fcb.view = 'archived'`)
   - Neues Partial `slideover-archived.blade.php`
   - Archivierte Conversations: Gleiche Darstellung wie Hauptliste, aber mit "Entarchivieren" Swipe-Action
   - Bei neuer Nachricht in archiviertem Chat: Automatisch in Hauptliste verschoben + dezente Animation

---
