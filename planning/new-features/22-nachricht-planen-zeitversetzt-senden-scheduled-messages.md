# Feature 22: Nachricht planen / Zeitversetzt senden (Scheduled Messages)

**Beschreibung:**
Nachrichten können für einen späteren Zeitpunkt geplant werden — wie bei Telegram "Remind when online" oder Gmail "Send later". Der Nutzer schreibt die Nachricht, wählt Datum und Uhrzeit, und die Nachricht wird automatisch zum geplanten Zeitpunkt gesendet. Geplante Nachrichten erscheinen in einer separaten Ansicht und können vor dem Senden noch bearbeitet oder gelöscht werden. Ideal für verschiedene Zeitzonen, damit Nachrichten zur Arbeitszeit des Empfängers ankommen.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `scheduled_at` (nullable timestamp) auf `fcb_messages`
   - Neues Feld `sent_at` (nullable timestamp) auf `fcb_messages` — tatsächlicher Sendezeitpunkt
   - `php artisan make:migration add_scheduling_to_fcb_messages`
   - Geplante Nachrichten: `scheduled_at !== null && sent_at === null`

2. **Model Update:**
   - `ChatMessage`: Scope `scheduled()` — `whereNotNull('scheduled_at')->whereNull('sent_at')`
   - `ChatMessage`: Scope `sent()` — `whereNull('scheduled_at')->orWhereNotNull('sent_at')`
   - `ChatMessage`: Accessor `isScheduled(): bool`
   - `ChatMessage`: Methode `markAsSent()` — setzt `sent_at = now()`

3. **Scheduling-Job:**
   - Neuer Job `SendScheduledMessagesJob` — läuft jede Minute via Scheduler
   - Query: `ChatMessage::where('scheduled_at', '<=', now())->whereNull('sent_at')`
   - Für jede Message: `markAsSent()`, dann `ChatMessageSent` Event dispatchen
   - Logging: SmartLog bei Fehler (z.B. Conversation gelöscht)

4. **QueriesData anpassen:**
   - `getChatMessages()`: Scheduled Messages des Auth-Users mit einbeziehen (mit Flag)
   - Andere User sehen geplante Nachrichten NICHT bis sie gesendet sind
   - Neue Methode `getScheduledMessages(?int $conversationId = null): Collection`

5. **API Endpoints:**
   - `POST /fcb/send-message` erweitern: Optionales Feld `scheduledAt` (ISO datetime string)
     - Wenn gesetzt: Message erstellen mit `scheduled_at`, KEIN Broadcasting
   - `PATCH /fcb/scheduled/{messageId}` — Body/Zeitpunkt einer geplanten Nachricht ändern
   - `DELETE /fcb/scheduled/{messageId}` — Geplante Nachricht löschen (Hard-Delete, war nie sichtbar)
   - `GET /fcb/scheduled?conversation_id=` — Alle geplanten Nachrichten (gefiltert oder global)

6. **MessageSerializer erweitern:**
   - Neues Feld `scheduledAt: string | null` (ISO timestamp)
   - Neues Feld `isScheduled: bool`
   - Geplante Nachrichten nur für den Autor serialisiert (nicht für andere Teilnehmer)

7. **Alpine Store erweitern:**
   - Neue Properties:
     - `scheduledMessages: {}` — Map `convId → [messages]`
     - `showSchedulePicker: false`
     - `scheduleDate: ''`, `scheduleTime: ''`
   - Methode `scheduleMessage(convId, body, datetime)` — POST mit scheduledAt
   - Methode `editScheduled(msgId, body, datetime)` — PATCH
   - Methode `cancelScheduled(msgId)` — DELETE + lokales Entfernen
   - Methode `loadScheduled(convId)` — GET

8. **UI — Schedule-Picker:**
   - Neben dem Send-Button: Kleiner Pfeil nach oben (▲) → Dropdown mit "Zeitversetzt senden"
   - Klick: Schedule-Dialog öffnet sich über dem Input
   - Dialog: Datum-Picker (nativer `<input type="date">`) + Zeit-Picker (`<input type="time">`)
   - Schnellauswahl-Buttons: "Heute Abend (18:00)", "Morgen früh (09:00)", "Montag (09:00)"
   - "Planen" Button sendet die Nachricht mit Zeitstempel
   - Visuelles Feedback: Input-Bereich bekommt temporär blauen Rand + "Geplant für {Zeit}" Badge

9. **UI — Geplante Nachrichten im Chat:**
   - Geplante Nachrichten des eigenen Users erscheinen im Chat-Verlauf
   - Darstellung: Gestrichelte Bubble-Border + Uhr-Icon + "Geplant für {Datum, Uhrzeit}"
   - Klick: Menü mit "Jetzt senden", "Bearbeiten", "Abbrechen"
   - Nach dem Senden: Normale Darstellung (gestrichelte Border → solid)

10. **UI — Scheduled-Messages-View:**
    - Neuer View `$store.fcb.view = 'scheduled'` (erreichbar aus Settings oder Chat-Header)
    - Neues Partial `slideover-scheduled.blade.php`
    - Liste aller geplanten Nachrichten: Conversation-Name, Body-Preview, geplantes Datum
    - Aktionen: Bearbeiten, Jetzt senden, Löschen
    - Gruppiert nach Datum (heute, morgen, diese Woche, später)

11. **Scheduler-Integration:**
    - `$schedule->job(SendScheduledMessagesJob::class)->everyMinute()`
    - Oder via Plugin Service Provider automatisch registriert

---
