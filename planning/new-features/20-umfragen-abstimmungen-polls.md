# Feature 20: Umfragen & Abstimmungen (Polls)

**Beschreibung:**
Inline-Umfragen direkt im Chat erstellen — wie bei Telegram. Der Ersteller gibt eine Frage und 2–10 Antwortoptionen ein. Teilnehmer stimmen per Klick ab, die Ergebnisse werden in Echtzeit als Balkendiagramm aktualisiert. Optionale Features: anonyme Abstimmung, Mehrfachauswahl, Quiz-Modus (eine richtige Antwort). Abgestimmt werden kann nur einmal (oder Stimme ändern). Umfragen können ein Ablaufdatum haben.

**Umsetzungsplan:**

1. **Migrationen:**
   - Tabelle `fcb_polls`: `id`, `message_id` (FK, unique), `question` (string), `type` (enum: `single`, `multiple`, `quiz`), `is_anonymous` (bool), `expires_at` (nullable timestamp), `correct_option_id` (nullable FK — für Quiz), `created_at`
   - Tabelle `fcb_poll_options`: `id`, `poll_id` (FK), `text` (string), `sort_order` (int)
   - Tabelle `fcb_poll_votes`: `id`, `poll_option_id` (FK), `user_id` (FK), `created_at`
   - Unique-Constraint auf `(poll_option_id, user_id)` für Single-Choice
   - `php artisan make:migration create_fcb_polls_tables` (alle 3 in einer Migration)

2. **Models:**
   - `ChatPoll`: Relations `message()`, `options()` (HasMany), `votes()` (HasManyThrough)
   - `ChatPoll`: Accessors `isExpired()`, `totalVotes()`, `isQuiz()`
   - `ChatPollOption`: Relations `poll()`, `votes()` (HasMany)
   - `ChatPollOption`: Accessor `voteCount()`, `percentage()`
   - `ChatPollVote`: Relations `option()`, `user()`
   - `ChatMessage`: Relation `poll()` (HasOne)

3. **API Endpoints:**
   - `POST /fcb/poll` — Erstellt Poll + Message
     - Body: `{ conversationId, question, options: [string], type, isAnonymous, expiresAt? }`
     - Erstellt `ChatMessage` (body = question), dann `ChatPoll` + `ChatPollOption`s
   - `POST /fcb/poll/{pollId}/vote` — Stimme abgeben
     - Body: `{ optionIds: [int] }` (Array für Mehrfachauswahl)
     - Validierung: Nicht abgelaufen, nicht bereits gestimmt (Single), Teilnehmerschaft
   - `DELETE /fcb/poll/{pollId}/vote` — Stimme zurückziehen
   - `GET /fcb/poll/{pollId}/results` — Detaillierte Ergebnisse (wer hat was gewählt — nur bei nicht-anonymen Polls)

4. **Broadcasting:**
   - Event `PollVoteReceived` an alle Teilnehmer
   - Payload: `{ conversationId, messageId, pollId, results: [{ optionId, count, percentage }] }`
   - Bei anonymen Polls: Kein Voter-Name im Payload
   - Bei Quiz: Zusätzlich `correct: bool` für den Voter (nur an ihn selbst)

5. **MessageSerializer erweitern:**
   - Neues Feld `poll: { id, question, type, isAnonymous, expiresAt, totalVotes, myVotes: [optionId], options: [{ id, text, votes, percentage, isCorrect? }] } | null`
   - `myVotes` enthält die Option-IDs für die der aktuelle User gestimmt hat

6. **Alpine Store erweitern:**
   - Methode `vote(pollId, optionIds)` — POST + optimistisches lokales Update
   - Methode `retractVote(pollId)` — DELETE + lokales Update
   - Echo-Listener für `.PollVoteReceived`: Aktualisiert Poll-Daten in der Message

7. **UI — Poll-Erstellung:**
   - Neuer View oder Inline-Dialog (über Chat-Input): Erreichbar über `+` Menü oder `/poll` Command
   - Formular: Frage (Textfeld) + Options-Liste (dynamisch, min 2, max 10, sortierbar)
   - Toggle-Buttons: Anonym, Mehrfachauswahl, Quiz-Modus
   - Quiz: Radio-Buttons neben Optionen um richtige Antwort zu markieren
   - Ablaufdatum: Optional, Date-Time-Picker
   - "Umfrage erstellen" Button

8. **UI — Poll-Anzeige in Nachrichten:**
   - In `message-alpine.blade.php`: Wenn `msg.poll`, Poll-Card statt Body rendern
   - Neue Blade-Komponente `poll-card.blade.php`
   - Card-Layout:
     - Frage oben (fett, größere Schrift)
     - Type-Badge: "Umfrage" / "Quiz" / "Mehrfachauswahl"
     - Optionen als klickbare Balken:
       - Vor Abstimmung: Outline-Buttons, Text zentriert
       - Nach Abstimmung: Gefüllte Balken mit Prozent-Anzeige, eigene Wahl markiert (Check)
       - Quiz nach Abstimmung: Richtige Option grün, falsche rot
     - Footer: "X Stimmen" + Ablaufdatum (wenn gesetzt) + "Stimme zurückziehen" Link
   - Animation: Balken füllen sich smooth von 0% auf den Wert (500ms ease-out)

9. **UI — Ergebnis-Detail:**
   - Bei nicht-anonymen Polls: Klick auf eine Option zeigt Voter-Liste (Avatar + Name)
   - Kleines expandierbares Panel unter der Option
   - Bei anonymen Polls: Nur Zahlen, keine Namen

10. **Abgelaufene Polls:**
    - Scheduler: `ExpirePollsJob` prüft `expires_at` und markiert als abgelaufen
    - UI: Graue Darstellung, "Beendet" Badge, keine Interaktion mehr möglich
    - Ergebnisse bleiben sichtbar

---
