# Feature 25: Kontakte & Favoriten-Liste (Contacts & Favorites)

**Beschreibung:**
Nutzer können andere User als Favoriten-Kontakte markieren — diese erscheinen in einer priorisierten Sektion ganz oben in der "Neuer Chat"-Ansicht und in einem schnellen Zugriffs-Karussell. Häufig kontaktierte Personen werden automatisch als "Vorgeschlagen" angezeigt (basierend auf Nachrichtenfrequenz). Favoriten bekommen einen Stern am Avatar in der gesamten UI. Ideal um in Unternehmen mit vielen Nutzern die wichtigsten Ansprechpartner schnell zu erreichen.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_contacts`: `id`, `user_id` (FK), `contact_user_id` (FK), `is_favorite` (bool, default false), `nickname` (nullable string), `created_at`
   - Unique-Constraint auf `(user_id, contact_user_id)`
   - `php artisan make:migration create_fcb_contacts_table`

2. **Model:**
   - Neues Model `ChatContact` mit Relations: `user()`, `contactUser()`
   - User-Model (via `HasChatBubbles` Trait): `chatContacts()` (HasMany), `favoriteContacts()` (scope `where is_favorite`)
   - `ChatContact`: Scope `favorites()` — `where('is_favorite', true)`

3. **Frequent-Contacts-Berechnung:**
   - Neue Klasse `Support/FrequentContactsCalculator`
   - Methode `forUser(int $userId, int $limit = 5): Collection`
   - Query: Zählt gesendete Nachrichten pro Conversation-Partner in den letzten 30 Tagen
   - Ergebnis: Top-N User-IDs sortiert nach Nachrichtenfrequenz
   - Caching: 1 Stunde TTL, Cache-Key `fcb_frequent_{userId}`

4. **API Endpoints:**
   - `POST /fcb/contacts/favorite` — Body: `{ userId }` — als Favorit markieren
   - `DELETE /fcb/contacts/favorite/{userId}` — Favorit entfernen
   - `PATCH /fcb/contacts/{userId}` — Nickname setzen/ändern: `{ nickname }`
   - `GET /fcb/contacts` — Alle Kontakte: Favoriten + Häufige + Rest
     - Response: `{ favorites: [...], frequent: [...], all: [...] }`
     - Jeder Eintrag: `{ userId, name, nickname, avatar, initials, isFavorite, isOnline, lastMessageAt }`

5. **SerializesData erweitern:**
   - `fetchUsers()`: Sortierung anpassen — Favoriten zuerst, dann Häufige, dann alphabetisch
   - Neues Feld `isFavorite: bool` pro User
   - Neues Feld `nickname: string | null` pro User
   - Nickname überschreibt Anzeigename wo gesetzt

6. **Alpine Store erweitern:**
   - Neue Properties:
     - `favoriteUserIds: new Set()`
     - `frequentUserIds: []`
     - `nicknames: {}` — Map `userId → nickname`
   - Methode `toggleFavorite(userId)` — POST/DELETE + lokales Set-Update
   - Methode `setNickname(userId, name)` — PATCH + lokales Update
   - Methode `displayName(user)` — gibt `nicknames[userId] || user.name` zurück

7. **UI — Favoriten-Karussell:**
   - In `slideover-list.blade.php`: Oberhalb der Conversation-Liste
   - Horizontaler Scroll-Strip mit runden Avataren (48px) + Name darunter
   - Nur Favoriten (max ~8 sichtbar, horizontal scrollbar)
   - Klick: Öffnet oder erstellt Direktchat mit diesem User
   - Long-Press: "Aus Favoriten entfernen" Option
   - Wenn keine Favoriten: Strip ausgeblendet

8. **UI — Neuer-Chat-Ansicht erweitern:**
   - In `slideover-new-chat.blade.php`: Drei Sektionen
     - "Favoriten" (★-Icon) — mit Stern-Badge
     - "Häufig kontaktiert" (Uhr-Icon) — automatisch berechnet
     - "Alle Nutzer" — Rest alphabetisch
   - Stern-Toggle direkt neben jedem User-Eintrag (Klick togglet Favorit)
   - Nickname anzeigen wenn gesetzt: "{Nickname} ({Echter Name})"

9. **UI — Nickname-Vergabe:**
   - Long-Press auf User in der Kontakt-Liste: "Spitzname vergeben"
   - Inline-Edit-Feld oder kleiner Dialog
   - Nickname erscheint überall in der UI statt des echten Namens
   - Kleines Tooltip bei Hover: Zeigt echten Namen

10. **UI — Favorit-Indikator:**
    - Kleiner goldener Stern (★) am Avatar von Favoriten-Kontakten
    - Sichtbar in: Conversation-Liste, Chat-Header, Mitglieder-Listen
    - Stern ist nur für den eigenen User sichtbar (privat)

---
