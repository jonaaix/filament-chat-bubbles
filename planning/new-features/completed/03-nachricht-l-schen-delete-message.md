# Feature 3: Nachricht löschen (Delete Message)

**Beschreibung:**
Nutzer können eigene Nachrichten löschen. Die Nachricht wird für alle Teilnehmer durch einen Platzhalter "Diese Nachricht wurde gelöscht" ersetzt (WhatsApp-Stil). Admins/Gruppen-Ersteller können auch fremde Nachrichten löschen.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `deleted_at` (nullable timestamp) auf `fcb_messages` (Soft-Delete)
   - `php artisan make:migration add_soft_deletes_to_fcb_messages`

2. **Model Update:**
   - `ChatMessage`: `SoftDeletes` Trait verwenden
   - Scope `withTrashed()` für Abfragen, damit Platzhalter angezeigt wird
   - Methode `isDeletable(): bool`

3. **API Endpoint:**
   - `DELETE /fcb/messages/{id}` in `ChatApiController`
   - Prüft: Eigentümer ODER Gruppen-Admin
   - Soft-Delete via `$message->delete()`
   - Dispatcht `ChatMessageDeleted` Event

4. **Broadcasting:**
   - Neues Event `ChatMessageDeleted`
   - Payload: `{ conversationId, messageId }`

5. **Alpine Integration:**
   - Echo-Listener für `.ChatMessageDeleted`
   - Message im Store wird auf `{ ...msg, deleted: true, body: '' }` gesetzt
   - UI zeigt Platzhalter statt Body

6. **UI:**
   - Hover-/Long-Press-Menü: Papierkorb-Icon auf eigenen Nachrichten
   - Bestätigungsdialog vor dem Löschen
   - Gelöschte Nachricht: Grauer kursiver Text "Diese Nachricht wurde gelöscht"
   - Keine Reaktionen auf gelöschte Nachrichten möglich

7. **QueriesData anpassen:**
   - `getChatMessages()` mit `withTrashed()` laden
   - `MessageSerializer::single()` prüft `trashed()` und setzt Platzhalter-Body

---
