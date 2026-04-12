# Feature 6: Online-/Presence-Status

**Beschreibung:**
Echtzeit-Anzeige, ob ein Nutzer gerade online, abwesend (idle) oder offline ist. Ein farbiger Punkt am Avatar zeigt den Status an: grün = online, gelb = abwesend (>5 Min. Inaktivität), grau = offline. In der Konversationsliste und im Chat-Header wird „Online" oder „Zuletzt online vor X Min." angezeigt. Nutzt Laravel Echo Presence Channels, um den Status ohne Polling zu tracken.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `last_seen_at` (nullable timestamp) auf der User-Tabelle (oder konfigurierbar)
   - `php artisan make:migration add_last_seen_at_to_users_table`
   - Wird bei jeder Presence-Channel-Aktivität aktualisiert

2. **Presence Channel einrichten:**
   - Neuer Presence Channel `fcb.presence` in `ChatBubblesServiceProvider`
   - Authorization: Jeder authentifizierte User darf joinen
   - Channel liefert `{ id, name, avatar }` als Presence-Info
   - Events: `here` (initial list), `joining` (user kommt), `leaving` (user geht)

3. **Config erweitern:**
   - `'presence.enabled'` → default `true`
   - `'presence.idle_after'` → default `300` (Sekunden bis "away")
   - `'presence.last_seen_attribute'` → default `'last_seen_at'`

4. **API Endpoint:**
   - `POST /fcb/heartbeat` — aktualisiert `last_seen_at` des Auth-Users
   - Wird vom Client alle 60 Sekunden aufgerufen (nur wenn Tab aktiv)
   - Leichtgewichtig: ein einziger DB-Update, keine Response-Body

5. **Alpine Store erweitern:**
   - Neue Property `onlineUsers: new Set()` — IDs der online User
   - Neue Property `idleUsers: new Set()` — IDs der idle User
   - Methode `isOnline(userId): bool`
   - Methode `isIdle(userId): bool`
   - Methode `presenceStatus(userId): 'online' | 'idle' | 'offline'`

6. **Echo Presence Integration (scripts.blade.php):**
   - `Echo.join('fcb.presence')` bei Initialisierung
     - `.here(users => ...)` — initiale Online-Liste setzen
     - `.joining(user => ...)` — zur Set hinzufügen
     - `.leaving(user => ...)` — aus Set entfernen
   - Idle-Detection: `document.addEventListener('visibilitychange')` + Mouse/Keyboard-Events
   - Nach 5 Min. Inaktivität: Client sendet Whisper `.idle` an Presence Channel
   - Bei Aktivität: Whisper `.active`

7. **Heartbeat-Timer:**
   - `setInterval(fcbHeartbeat, 60000)` — POST an `/fcb/heartbeat`
   - Pausiert wenn Tab nicht sichtbar (`document.hidden`)
   - Sofortiger Beat bei Tab-Fokus

8. **UI-Komponenten:**
   - `presence-dot.blade.php` — Farbiger Punkt (8px), absolut positioniert auf Avatar
     - Grün (`bg-green-500`): online
     - Gelb (`bg-amber-400`): idle
     - Grau (`bg-gray-400`) oder unsichtbar: offline
     - Ring-Animation (pulse) bei Online
   - In `user-avatar.blade.php` und `group-avatar.blade.php` integrieren
   - In `slideover-header.blade.php`: Unter dem Chat-Namen „Online" / „Zuletzt online vor 5 Min." anzeigen
   - In `slideover-list.blade.php`: Presence-Dot auf jedem Konversations-Avatar

9. **Relative Zeitangabe:**
   - `fcbTimeAgo(lastSeenAt)` Utility — gibt "gerade eben", "vor 5 Min.", "vor 2 Std.", "gestern" zurück
   - Aktualisiert sich automatisch per `setInterval` alle 30 Sekunden

---
