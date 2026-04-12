# Feature 7: Lesebestätigungen (Read Receipts / Double-Ticks)

**Beschreibung:**
WhatsApp-ähnliche Lesebestätigungen mit Doppel-Häkchen-System. Ein graues Häkchen = zugestellt, zwei graue Häkchen = beim Empfänger angekommen, zwei blaue Häkchen = gelesen. In Gruppenchats wird beim Klick auf die Häkchen eine Detail-Liste angezeigt: welche Teilnehmer die Nachricht gelesen haben und wann. Die bestehende `last_read_at`-Logik auf `ChatParticipant` wird als Basis verwendet und erweitert.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_read_receipts`: `id`, `message_id` (FK), `user_id` (FK), `read_at` (timestamp), `created_at`
   - Unique-Constraint auf `(message_id, user_id)` — jeder User liest jede Nachricht nur einmal
   - `php artisan make:migration create_fcb_read_receipts_table`
   - Beibehaltung von `ChatParticipant.last_read_at` als schnelle Aggregation, `fcb_read_receipts` für granulare Detail-Ansicht

2. **Model:**
   - Neues Model `ChatReadReceipt` mit Relations `message()`, `user()`
   - `ChatMessage`: Neue Relation `readReceipts()` (HasMany)
   - `ChatMessage`: Methode `readBy(): Collection` — alle User, die gelesen haben
   - `ChatMessage`: Methode `readStatus(int $viewerId): 'sent' | 'delivered' | 'read'`

3. **Read-Tracking erweitern:**
   - `QueriesData::markMessagesAsReadUpTo()` — erstellt zusätzlich `ChatReadReceipt` Einträge für alle Nachrichten bis zum markierten Punkt
   - Bulk-Insert via `upsert()` für Performance (kein N+1 bei vielen Nachrichten)

4. **Broadcasting:**
   - Neues Event `MessagesRead` mit `ShouldBroadcastNow`
   - Channel: `fcb.user.{senderId}` — nur der Absender bekommt die Bestätigung
   - Payload: `{ conversationId, readerId, readerName, messageIds: [], readAt }`
   - Wird dispatcht wenn `markMessagesAsReadUpTo()` aufgerufen wird

5. **API Endpoint:**
   - `GET /fcb/read-receipts/{messageId}` — Detail-Liste aller Leser mit Zeitstempel
   - Response: `[{ userId, name, avatar, readAt }]`
   - Nur für Teilnehmer der Conversation zugänglich

6. **MessageSerializer erweitern:**
   - Neues Feld `readStatus: 'sent' | 'delivered' | 'read'` auf eigenen Nachrichten
   - Für Gruppenchats: `readCount: int` — Anzahl der Leser (ohne Absender)
   - Für Direktchats: `readStatus` reicht (binärer Zustand)
   - Berechnung erfolgt serverseitig via Aggregation, nicht per-message Query

7. **Alpine Integration:**
   - Echo-Listener für `.MessagesRead`
   - Update aller betroffenen Messages im Store: `readStatus = 'read'` setzen
   - Lazy-Load der Detail-Liste nur bei Klick (nicht prefetched)

8. **UI — Tick-Anzeige:**
   - In `message-alpine.blade.php` neben dem Zeitstempel (nur eigene Nachrichten):
     - Einzelnes Häkchen (grau): `sent` — SVG Check-Icon
     - Doppel-Häkchen (grau): `delivered` — SVG DoubleCheck-Icon
     - Doppel-Häkchen (primary/blau): `read` — gleiche SVG, `text-primary-500`
   - Transition: Smooth color-change von grau zu blau (300ms)

9. **UI — Gruppen-Detail-Popup:**
   - Bei Klick auf die Häkchen in Gruppenchats: Kleines Dropdown/Tooltip
   - Liste: Avatar + Name + „Gelesen um HH:MM" für jeden Leser
   - Noch nicht gelesen: Grau, kein Zeitstempel
   - Alpine `x-data` Komponente mit `x-show` Toggle und `fetch` für API-Daten

10. **Performance-Überlegungen:**
    - `readStatus` wird nur für die letzten 20 eigenen Nachrichten berechnet (ältere = `read` annehmen)
    - Batch-Insert bei `markRead` statt einzelne Queries
    - Caching der Read-Counts pro Conversation (invalidiert bei neuem Receipt)

---
