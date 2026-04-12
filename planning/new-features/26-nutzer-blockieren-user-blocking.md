# Feature 26: Nutzer blockieren (User Blocking)

**Beschreibung:**
Nutzer können andere User blockieren — blockierte User können keine neuen Direktchats starten, keine Nachrichten in bestehenden Direktchats senden, und ihre Nachrichten in Gruppenchats werden ausgeblendet. Der blockierte User erfährt nicht, dass er blockiert wurde (keine Fehlermeldung, Nachrichten scheinen normal gesendet). Blockierungen sind bidirektional konfigurierbar. Eine Verwaltungsliste zeigt alle blockierten Kontakte.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_blocked_users`: `id`, `user_id` (FK — wer blockiert), `blocked_user_id` (FK — wer blockiert wird), `created_at`
   - Unique-Constraint auf `(user_id, blocked_user_id)`
   - `php artisan make:migration create_fcb_blocked_users_table`

2. **Model:**
   - Neues Model `ChatBlockedUser` mit Relations: `user()`, `blockedUser()`
   - User-Model (via `HasChatBubbles` Trait):
     - `blockedChatUsers()` (HasMany) — User die ICH blockiert habe
     - `blockedByChatUsers()` (HasMany) — User die MICH blockiert haben
     - `hasBlocked(int $userId): bool` — cached Lookup
     - `isBlockedBy(int $userId): bool` — cached Lookup

3. **Block-Check-Service:**
   - Neue Klasse `Support/BlockService`
   - Methode `isBlocked(int $userId, int $otherUserId): bool` — prüft in beide Richtungen
   - Methode `canCommunicate(int $userA, int $userB): bool` — kein Block in irgendeiner Richtung
   - Caching: Pro User-Paar, Cache-Key `fcb_block_{min}_{max}`, invalidiert bei Block/Unblock

4. **Bestehende Flows anpassen:**
   - `ChatApiController::sendMessage()`: Prüft `canCommunicate()` bei Direktchats
     - Bei Block: Kein Fehler, Message wird erstellt aber NICHT gebroadcastet (Silent-Block)
   - `ChatConversation::findOrCreateBetween()`: Prüft Block, verhindert neue Conversation-Erstellung
   - `SerializesData::fetchUsers()`: Blockierte User aus der Liste filtern
   - `SendChatPushNotification`: Keine Push an blockierende User
   - Gruppenchats: Nachrichten werden gesendet, aber Client-seitig gefiltert

5. **API Endpoints:**
   - `POST /fcb/block` — Body: `{ userId }` — User blockieren
   - `DELETE /fcb/block/{userId}` — Block aufheben
   - `GET /fcb/blocked` — Liste aller blockierten User
     - Response: `[{ userId, name, avatar, blockedAt }]`

6. **Alpine Store erweitern:**
   - Neue Property `blockedUserIds: new Set()`
   - Methode `blockUser(userId)` — POST + lokales Set-Update + UI bereinigen
   - Methode `unblockUser(userId)` — DELETE + lokales Set-Update
   - Message-Filter: In `$store.fcb.messages[convId]` — Messages von blockierten Usern ausblenden (Gruppen)
   - Conversation-Filter: Direktchats mit blockierten Usern in der Liste markieren

7. **UI — Block-Aktion:**
   - Im Nutzer-Profil-Popup (Feature 17 Abhängigkeit) oder Drei-Punkte-Menü im Chat-Header: "Nutzer blockieren"
   - Bestätigungsdialog: "Möchtest du {Name} wirklich blockieren? Du erhältst keine Nachrichten mehr von diesem Nutzer."
   - In Mitglieder-Listen (Gruppen): Long-Press auf Mitglied → "Blockieren"

8. **UI — Blockierte-User-Ansicht:**
   - Neuer View in Settings: "Blockierte Nutzer"
   - Neues Partial `slideover-blocked.blade.php`
   - Liste: Avatar + Name + "Blockiert am {Datum}" + "Entsperren" Button
   - Leerer Zustand: "Keine blockierten Nutzer" mit Info-Text

9. **UI — Blockierter Direktchat:**
   - Wenn Direktchat mit blockiertem User geöffnet:
     - Chat-Input deaktiviert
     - Banner am unteren Rand: "Du hast diesen Nutzer blockiert. Entsperren um Nachrichten zu senden."
     - "Entsperren" Button im Banner
   - Bestehende Nachrichten bleiben sichtbar (Verlauf geht nicht verloren)

10. **UI — Gruppenchat-Filterung:**
    - Nachrichten von blockierten Usern in Gruppen: Grau, eingeklappt
    - Statt Body: "Nachricht von blockiertem Nutzer" (klickbar zum Einblenden)
    - Oder: Komplett ausgeblendet mit Lücke (konfigurierbar)

11. **Silent-Block Philosophie:**
    - Blockierter User sieht keine Änderung — sein Client zeigt Nachrichten als "gesendet"
    - Kein `delivered`/`read` Status-Update mehr (wirkt wie Offline)
    - Typing-Indicator wird nicht übertragen
    - Presence-Status zeigt "offline" für den blockierten User

---
