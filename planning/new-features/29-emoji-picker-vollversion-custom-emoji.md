# Feature 29: Emoji-Picker Vollversion & Custom Emoji

**Beschreibung:**
Der bestehende 6-Emoji-Quick-Picker wird durch einen vollständigen, kategorisierten Emoji-Picker ersetzt — vergleichbar mit Discord oder Slack. Kategorien wie Smileys, Personen, Tiere, Essen, Reise, Objekte, Symbole und Flaggen sind per Tab erreichbar. Kürzlich verwendete Emojis erscheinen ganz oben. Eine Suchfunktion durchsucht Emojis nach Namen (auch in Deutsch). Zusätzlich können Admins Custom-Emojis hochladen, die wie bei Discord als eigene Kategorie verfügbar sind. Hautfarben-Modifikator wird unterstützt.

**Umsetzungsplan:**

1. **Emoji-Datenbank (Client-seitig):**
   - Statische JSON-Datei `emoji-data.json` im Asset-Bundle (~150 KB gzipped)
   - Struktur: `[{ emoji, name, nameDE, category, keywords, skinTones? }]`
   - Generiert aus Unicode CLDR + manueller deutscher Übersetzung der Top-500
   - Lazy-Load: JSON erst laden wenn Picker erstmals geöffnet wird

2. **Migration — Custom Emojis:**
   - Neue Tabelle `fcb_custom_emojis`: `id`, `name` (string, unique), `image_path` (string), `uploaded_by` (FK), `created_at`
   - `php artisan make:migration create_fcb_custom_emojis_table`

3. **Model:**
   - Neues Model `ChatCustomEmoji`
   - Relations: `uploadedBy()`
   - Accessor `url(): string` — public URL zum Bild
   - Scope `ordered()` — sortiert nach Name

4. **API Endpoints:**
   - `GET /fcb/custom-emojis` — Liste aller Custom-Emojis (cached)
     - Response: `[{ id, name, url }]`
   - `POST /fcb/custom-emojis` — Upload (nur Admins/Moderatoren)
     - Multipart: `name` (alphanumerisch + Underscore, unique), `image` (PNG/GIF/WebP, max 256KB, max 128x128px)
   - `DELETE /fcb/custom-emojis/{id}` — Entfernen (nur Admins)
   - `GET /fcb/emoji-recent` — Kürzlich verwendete Emojis des Users (aus localStorage, optional Server-Sync)

5. **Alpine Store erweitern:**
   - Neue Properties:
     - `emojiPickerOpen: false`
     - `emojiData: null` — wird lazy geladen
     - `emojiSearch: ''`
     - `emojiCategory: 'recent'` — aktive Kategorie-Tab
     - `emojiRecent: []` — aus localStorage, max 32
     - `emojiSkinTone: 0` — 0=default, 1-5=Modifikator
     - `customEmojis: []`
   - Methode `loadEmojiData()` — fetcht JSON einmalig
   - Methode `searchEmoji(q)` — filtert `emojiData` nach Name/Keywords (DE + EN)
   - Methode `insertEmoji(emoji)` — fügt in Textarea ein, aktualisiert `emojiRecent`
   - Methode `insertCustomEmoji(name)` — fügt `:name:` Syntax in Body ein

6. **Custom-Emoji-Rendering:**
   - Syntax in Message-Body: `:custom_name:` — wird beim Serialisieren zu `<img>` Tag
   - `Support/CustomEmojiParser`:
     - Methode `parse(string $body): string` — ersetzt `:name:` mit `<img>` Tags
     - Cache: Custom-Emoji-Liste gecached (5 Min TTL)
   - Integration in `MarkdownParser` (Feature 15) oder standalone in `MessageSerializer`

7. **UI — Emoji-Picker Komponente:**
   - Neue Blade-Komponente `emoji-picker-full.blade.php`
   - Erscheint über dem Chat-Input (320px breit, 360px hoch)
   - Layout:
     - Suchfeld oben (Lupe-Icon, autofocus)
     - Kategorie-Tabs darunter (Icons: 🕐 Recent, 😀 Smileys, 👋 People, 🐻 Animals, 🍔 Food, ✈️ Travel, ⚽ Activities, 💡 Objects, ❤️ Symbols, 🏁 Flags, ⭐ Custom)
     - Emoji-Grid: 8 Spalten, virtualisiert (nur sichtbare rendern — Performance bei 3000+ Emojis)
     - Hautfarben-Selektor: Long-Press auf Emoji mit Skin-Tone-Support → 6 Varianten-Popup

8. **UI — Recent-Emojis:**
   - "Kürzlich verwendet" Kategorie ganz oben (max 32 Emojis)
   - Gespeichert in `localStorage` unter `fcb_emoji_recent`
   - LIFO-Reihenfolge: Neueste zuerst, Duplikate entfernt

9. **UI — Custom-Emojis in Nachrichten:**
   - Custom-Emojis rendern als inline `<img>` (24px × 24px, vertical-align middle)
   - Bei Hover: Tooltip mit `:name:`
   - In Reactions: Custom-Emojis als Reaction-Badge (Bild statt Unicode)

10. **UI — Custom-Emoji-Verwaltung (Admin):**
    - Filament Page oder eigene View im Settings-Bereich
    - Upload-Formular: Name + Bild-Upload (Preview, Validierung)
    - Liste: Grid-Ansicht aller Custom-Emojis mit Delete-Button
    - Live-Preview: Wie das Emoji in einer Nachricht aussehen wird

11. **Bestehenden Quick-Picker beibehalten:**
    - Der 6-Emoji-Quick-Picker auf dem Hover-Menü (Reactions) bleibt als Shortcut
    - Zusätzlich: "+" Button im Quick-Picker öffnet den vollständigen Picker für Reactions
    - Vollständiger Picker: Emoji-Auswahl führt zu `toggleReaction()` statt Text-Insert

12. **Config erweitern:**
    - `'emoji.picker_enabled'` → default `true`
    - `'emoji.custom_enabled'` → default `false`
    - `'emoji.skin_tones'` → default `true`
    - `'emoji.recent_limit'` → default `32`

---
