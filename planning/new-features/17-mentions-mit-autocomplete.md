# Feature 17: @Mentions mit Autocomplete

**Beschreibung:**
In Gruppenchats können Nutzer andere Teilnehmer mit `@Name` erwähnen. Beim Tippen von `@` erscheint ein Autocomplete-Dropdown mit den Gruppen-Mitgliedern, gefiltert nach dem eingegebenen Text. Erwähnte Nutzer erhalten eine spezielle Benachrichtigung (höhere Priorität als normale Nachrichten). Der erwähnte Name wird in der Nachricht farbig hervorgehoben und ist klickbar (öffnet Profil-Info). Zusätzlich gibt es `@all` / `@everyone` um alle Gruppenmitglieder zu benachrichtigen.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_mentions`: `id`, `message_id` (FK), `user_id` (FK, nullable — null für @all), `created_at`
   - `php artisan make:migration create_fcb_mentions_table`
   - Index auf `(message_id)` und `(user_id)` für schnelle Lookups

2. **Model:**
   - Neues Model `ChatMention` mit Relations: `message()`, `user()`
   - `ChatMessage`: Neue Relation `mentions()` (HasMany)
   - `ChatMessage`: Accessor `mentionedUserIds(): array`

3. **Mention-Extraction Service:**
   - Neue Klasse `Support/MentionParser`
   - Methode `extractMentions(string $body, array $participantIds): array` — findet `@Name` Muster
   - Methode `resolveMentions(string $body, Collection $participants): array<{userId, name, start, end}>`
   - Matching-Logik: Zuerst exakte Matches auf Display-Name, dann Fuzzy (Vorname genügt)
   - Spezial-Keywords: `@all`, `@everyone`, `@here` (nur online User)

4. **Message-Sending Flow anpassen:**
   - `ChatApiController::sendMessage()`: Nach Erstellung Mentions parsen und in `fcb_mentions` speichern
   - POST-Body akzeptiert optionales `mentions: [{ userId, offset, length }]` — Client liefert bereits aufgelöste Mentions mit
   - Fallback: Server-seitige Extraction wenn Client keine Mentions mitschickt

5. **Notification-Priorität:**
   - `SendChatPushNotification`: Prüft ob Empfänger in `fcb_mentions` ist
   - Wenn erwähnt: Push mit höherer Priorität (`urgency: 'high'`), anderer Titel ("@Du wurdest erwähnt")
   - `@all`: Alle Teilnehmer bekommen Mention-Notification (auch stummgeschaltete — konfigurierbar)
   - Neue Config: `'mentions.bypass_mute'` → default `true`

6. **MessageSerializer erweitern:**
   - Neues Feld `mentions: [{ userId, name, offset, length }]` — Positionen im Body-String
   - Neues Feld `mentionsMe: bool` — ob der aktuelle Viewer erwähnt wird

7. **Alpine Store erweitern:**
   - Neue Properties:
     - `mentionPickerOpen: false`
     - `mentionQuery: ''`
     - `mentionPickerIndex: 0`
     - `mentionCursorPos: 0` — Cursor-Position beim Trigger
   - Methode `checkMentionTrigger(text, cursorPos)` — prüft ob `@` getippt wurde
   - Methode `filterMentionCandidates(q)` — filtert Gruppen-Mitglieder nach Name
   - Methode `insertMention(user)` — ersetzt `@partial` mit formatiertem `@FullName` + Leerzeichen

8. **UI — Mention-Autocomplete:**
   - Neue Blade-Komponente `mention-picker.blade.php`
   - Dropdown über dem Cursor (absolut positioniert relativ zum Textarea)
   - Jeder Eintrag: Avatar (klein, 24px) + Name + ggf. Rolle/Abteilung
   - Erster Eintrag: `@all — Alle benachrichtigen` (wenn Gruppenchat)
   - Keyboard: Pfeil hoch/runter, Enter zum Einfügen, Escape zum Schließen
   - Maximal 5 Einträge sichtbar, scrollbar

9. **UI — Mention-Highlighting in Nachrichten:**
   - In `message-alpine.blade.php`: Body wird mit Mentions gerendert
   - Erwähnte Namen: `<span class="text-primary-600 font-medium cursor-pointer">@Name</span>`
   - Eigener Name: Zusätzlich `bg-primary-50 dark:bg-primary-900/20 rounded px-0.5` (auffälliger)
   - Klick auf erwähnten Namen: Zeigt Mini-Profil-Popup (Avatar, Name, Online-Status, "Nachricht senden" Button)
   - Rendering: Server liefert `bodyHtml` mit bereits eingesetzten `<span>` Tags (Feature 15 Abhängigkeit)

10. **UI — Mention-Badge in Konversationsliste:**
    - Wenn der aktuelle User in einer Conversation erwähnt wurde (ungelesen): `@` Badge neben dem Unread-Counter
    - Höhere visuelle Priorität als normaler Unread-Counter

11. **Textarea-Integration:**
    - Mentions im Textarea visuell hervorheben (schwierig mit plain `<textarea>`)
    - Lösung: Hidden `<div>` hinter dem Textarea mit identischem Text + farbigen Mention-Spans
    - Oder: ContentEditable `<div>` statt Textarea (komplexer, aber bessere UX)
    - Empfehlung: Erstmal einfacher Ansatz mit Textarea + `@Name` als Plain-Text, Highlighting nur in gesendeten Nachrichten

---
