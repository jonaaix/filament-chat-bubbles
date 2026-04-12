# Feature 16: Nachrichtenvorlagen / Quick Replies (Message Templates)

**Beschreibung:**
Vordefinierte Nachrichtenvorlagen, die mit einem Shortcut eingefügt werden können. Nutzer tippen `/` im Chat-Input, um eine Liste verfügbarer Vorlagen zu sehen (Slash-Commands-Stil wie Discord/Slack). Es gibt persönliche Vorlagen (vom Nutzer selbst erstellt) und globale Vorlagen (vom Admin definiert). Vorlagen können Platzhalter enthalten (`{name}`, `{date}`), die beim Einfügen automatisch befüllt werden.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_message_templates`: `id`, `user_id` (nullable FK — null = global), `shortcut` (string, unique per user), `label` (string), `body` (text), `sort_order` (int), `created_at`, `updated_at`
   - `php artisan make:migration create_fcb_message_templates_table`
   - Unique-Constraint auf `(user_id, shortcut)` — gleicher Shortcut für verschiedene User möglich

2. **Model:**
   - Neues Model `ChatMessageTemplate`
   - Relations: `user()` (BelongsTo, nullable)
   - Scope `global()` — `where('user_id', null)`
   - Scope `forUser(int $userId)` — `where('user_id', $userId)->orWhereNull('user_id')`
   - Methode `resolve(array $variables = []): string` — ersetzt Platzhalter im Body

3. **Platzhalter-System:**
   - Neue Klasse `Support/TemplatePlaceholderResolver`
   - Eingebaute Platzhalter:
     - `{name}` → Auth-User's Name
     - `{date}` → Heutiges Datum (lokalisiert)
     - `{time}` → Aktuelle Uhrzeit
     - `{recipient}` → Name des Gesprächspartners (bei Direktchats)
     - `{group}` → Name der Gruppe (bei Gruppenchats)
   - Methode `resolve(string $body, array $context): string`
   - Erweiterbar: Config-Option für Custom-Platzhalter via Callback

4. **API Endpoints:**
   - `GET /fcb/templates` — alle Templates für den Auth-User (persönliche + globale)
   - `POST /fcb/templates` — neues persönliches Template erstellen
   - `PATCH /fcb/templates/{id}` — Template bearbeiten (nur eigene)
   - `DELETE /fcb/templates/{id}` — Template löschen (nur eigene)
   - Response: `[{ id, shortcut, label, body, isGlobal }]`

5. **Alpine Store erweitern:**
   - Neue Properties:
     - `templates: []` — alle verfügbaren Templates
     - `templateQuery: ''` — aktuelle Suche
     - `templatePickerOpen: false`
     - `templatePickerIndex: 0` — Keyboard-Navigation
   - Methode `loadTemplates()` — einmalig bei Init fetchen und cachen
   - Methode `filterTemplates(q)` — filtert nach Shortcut oder Label
   - Methode `insertTemplate(template)` — resolved Platzhalter, setzt Text ins Input

6. **Slash-Command Trigger:**
   - In `chat-input.blade.php`: `x-on:input` Handler prüft ob Text mit `/` beginnt
   - Wenn `/` am Anfang: Öffne Template-Picker mit Filter auf den Text nach `/`
   - Beispiel: User tippt `/greet` → Picker zeigt Templates deren Shortcut mit "greet" beginnt
   - Enter oder Klick: Template einfügen, `/`-Prefix entfernen
   - Escape: Picker schließen
   - Wenn kein Match: Picker zeigt "Keine Vorlagen gefunden" + Link zu "Vorlage erstellen"

7. **UI — Template-Picker:**
   - Neue Blade-Komponente `template-picker.blade.php`
   - Erscheint über dem Chat-Input (wie Autocomplete-Dropdown)
   - Jeder Eintrag: `/{shortcut}` (fett) + Label (grau) + Preview des Body (1 Zeile)
   - Keyboard-Navigation: Pfeil hoch/runter + Enter
   - Maximale Höhe: 200px, scrollbar

8. **UI — Template-Verwaltung:**
   - Neuer View `$store.fcb.view = 'templates'` (erreichbar aus Settings)
   - Neues Partial `slideover-templates.blade.php`
   - Liste aller persönlichen Templates mit Edit/Delete
   - Globale Templates: Nur anzeigen (kein Edit/Delete), Badge "Global"
   - "Neue Vorlage" Button oben
   - Formular: Shortcut (ohne `/`), Label, Body (Textarea mit Platzhalter-Hilfe)

9. **Config erweitern:**
   - `'templates.enabled'` → default `true`
   - `'templates.max_per_user'` → default `20`
   - `'templates.custom_placeholders'` → `[]` (Array von `['key' => 'resolver_callback']`)

---
