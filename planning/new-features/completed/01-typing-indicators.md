# Feature 1: Typing Indicators

**Beschreibung:**
Echtzeit-Anzeige, wenn ein Gesprächspartner gerade tippt. Im Chat-Fenster erscheint eine animierte "tippt…"-Anzeige unterhalb der letzten Nachricht. In der Konversationsliste wird neben dem letzten Nachrichtentext ein dezenter Hinweis angezeigt. Die Anzeige verschwindet automatisch nach 3 Sekunden Inaktivität oder wenn eine Nachricht gesendet wird.

**Umsetzungsplan:**

1. **Broadcasting Event erstellen:**
   - Neue Event-Klasse `UserTyping` mit `ShouldBroadcastNow`
   - Broadcast auf dem bestehenden Private Channel `fcb.user.{id}` an alle anderen Teilnehmer
   - Payload: `{ conversationId, userId, userName }`
   - Event-Name: `.UserTyping`

2. **Throttling auf Client-Seite:**
   - Im `chat-input.blade.php` einen `x-on:input` Handler hinzufügen
   - Throttle auf max. 1 Event pro 2 Sekunden via `fcbThrottleTyping(convId)`
   - POST an neuen API-Endpoint `/fcb/typing` mit `conversation_id`

3. **API Endpoint:**
   - Neuer Endpoint `POST /fcb/typing` in `ChatApiController`
   - Validiert Teilnehmerschaft, dispatcht `UserTyping` Event
   - Kein DB-Write — reines Echtzeit-Event

4. **Alpine Store erweitern:**
   - Neue Property `typingUsers: {}` — Map von `convId → [{ userId, name, timeout }]`
   - Methode `setTyping(convId, userId, name)` — setzt Timeout auf 3s
   - Methode `clearTyping(convId, userId)` — entfernt nach Timeout
   - Echo-Listener in `scripts.blade.php` registrieren

5. **UI-Komponente:**
   - Neue Blade-Komponente `typing-indicator.blade.php`
   - Drei animierte Punkte (CSS bounce animation)
   - Text: „{Name} tippt…" oder „{Name} und {Name} tippen…"
   - Einbindung in `slideover-chat.blade.php` und `floating-bubble.blade.php`

6. **Konversationsliste:**
   - In `slideover-list.blade.php`: Wenn jemand tippt, letzten Nachrichtentext durch „tippt…" ersetzen
   - Grüne/Primary-Farbe für den Typing-Text

---
