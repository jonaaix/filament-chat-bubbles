# Feature 19: Verschwindende Nachrichten (Disappearing Messages)

**Beschreibung:**
Nachrichten mit Selbstzerstörungs-Timer — wie bei Telegram oder Signal. Pro Konversation kann ein Timer aktiviert werden (5 Sekunden, 1 Minute, 1 Stunde, 1 Tag, 1 Woche). Neue Nachrichten verschwinden automatisch nach Ablauf des Timers, gerechnet ab dem Zeitpunkt des Lesens durch den Empfänger. Ein Timer-Icon im Chat-Header zeigt den aktiven Modus an. Ideal für vertrauliche Informationen wie Passwörter oder Zugangsdaten, die nicht dauerhaft im Chat-Verlauf bleiben sollen.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `disappear_after` (nullable int, Sekunden) auf `fcb_conversations` — null = deaktiviert
   - Neues Feld `disappears_at` (nullable timestamp) auf `fcb_messages` — konkreter Löschzeitpunkt
   - `php artisan make:migration add_disappearing_to_fcb_conversations_and_messages`

2. **Model Update:**
   - `ChatConversation`: Cast `disappear_after` als int
   - `ChatConversation`: Accessor `hasDisappearingMessages(): bool`
   - `ChatConversation`: Methode `setDisappearTimer(?int $seconds)` — setzt für alle künftigen Nachrichten
   - `ChatMessage`: Accessor `isDisappearing(): bool` — `disappears_at !== null`
   - `ChatMessage`: Accessor `timeRemaining(): ?int` — Sekunden bis Löschung

3. **Timer-Auslösung bei Lesung:**
   - `QueriesData::markMessagesAsReadUpTo()` erweitern:
     - Für jede gelesene Nachricht mit `disappears_at === null` und `conversation.disappear_after !== null`:
       - Setze `disappears_at = now() + disappear_after`
     - Nur der LETZTE Leser (bei Direktchats: der Empfänger) startet den Timer
     - Bei Gruppen: Timer startet wenn ALLE Teilnehmer gelesen haben (oder konfigurierbar: erster Leser)

4. **Lösch-Job:**
   - Neuer Job `PurgeDisappearedMessagesJob` — scheduled, läuft alle 30 Sekunden
   - Query: `ChatMessage::where('disappears_at', '<=', now())->each->forceDelete()`
   - Force-Delete (kein Soft-Delete — Nachrichten sollen wirklich weg sein)
   - Attachments mit löschen (Dateien vom Disk entfernen)
   - Dispatcht `MessageDisappeared` Broadcasting-Event pro gelöschter Nachricht

5. **Broadcasting:**
   - Neues Event `MessageDisappeared` an alle Teilnehmer
   - Payload: `{ conversationId, messageIds: [] }`
   - Event `DisappearTimerChanged` wenn Timer-Einstellung geändert wird
   - Payload: `{ conversationId, disappearAfter: int | null, changedBy: string }`

6. **API Endpoints:**
   - `POST /fcb/disappear-timer` — Body: `{ conversationId, seconds: 5|60|3600|86400|604800|null }`
   - Validierung: Teilnehmerschaft, gültige Timer-Werte
   - Response: `{ disappearAfter, label }`

7. **MessageSerializer erweitern:**
   - Neues Feld `disappearsAt: string | null` (ISO timestamp)
   - Neues Feld `isDisappearing: bool`

8. **Alpine Store erweitern:**
   - Neue Property `disappearTimers: {}` — Map `convId → disappearAfter`
   - Echo-Listener für `.MessageDisappeared`:
     - Entfernt Messages aus dem lokalen Store
     - Sanfte Fade-Out Animation vor dem Entfernen
   - Echo-Listener für `.DisappearTimerChanged`:
     - Aktualisiert `disappearTimers[convId]`
     - Zeigt System-Nachricht: "{Name} hat den Timer auf {Dauer} gesetzt"
   - Client-seitiger Countdown: `setInterval` aktualisiert `timeRemaining` für sichtbare Messages

9. **UI — Timer-Aktivierung:**
   - Im Chat-Header Drei-Punkte-Menü: "Verschwindende Nachrichten" Eintrag
   - Timer-Icon (Uhr mit Pfeil) — grau wenn deaktiviert, primary wenn aktiv
   - Auswahl-Dialog mit Timer-Optionen:
     - 5 Sekunden (für sensible Daten — Snap-Stil)
     - 1 Minute
     - 1 Stunde
     - 1 Tag
     - 1 Woche
     - Aus
   - System-Nachricht im Chat: "{Name} hat verschwindende Nachrichten auf {Dauer} gestellt"

10. **UI — Timer-Anzeige auf Nachrichten:**
    - In `message-alpine.blade.php`: Wenn `msg.isDisappearing`, kleines Timer-Icon neben Zeitstempel
    - Countdown-Ring-Animation (SVG Circle mit `stroke-dashoffset` Transition)
    - Letzte 5 Sekunden: Nachricht blinkt dezent / wird semi-transparent
    - Fade-Out Animation (500ms opacity → 0, dann height → 0 mit collapse)

11. **Scheduler-Integration:**
    - In `app/Console/Kernel.php` oder via Plugin-Service-Provider:
      - `$schedule->job(PurgeDisappearedMessagesJob::class)->everyThirtySeconds()`
    - Alternativ: Artisan Command `fcb:purge-disappeared` registrieren

---
