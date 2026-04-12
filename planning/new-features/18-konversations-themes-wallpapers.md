# Feature 18: Konversations-Themes & Wallpapers

**Beschreibung:**
Nutzer können individuelle Farb-Themes und Hintergrundbilder pro Konversation setzen — wie bei Telegram. Auswahl aus vordefinierten Themes (z.B. "Ocean", "Sunset", "Forest") oder Custom-Farbe via Color-Picker. Hintergrundbilder können aus einer Galerie gewählt oder selbst hochgeladen werden. Die Einstellung gilt nur für den jeweiligen Nutzer und beeinflusst die Message-Bubbles, den Chat-Hintergrund und die Akzentfarben.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_conversation_settings`: `id`, `conversation_id` (FK), `user_id` (FK), `theme` (nullable string), `accent_color` (nullable string, hex), `wallpaper` (nullable string, Pfad oder Preset-Key), `created_at`, `updated_at`
   - Unique-Constraint auf `(conversation_id, user_id)` — jeder User hat eigene Settings
   - `php artisan make:migration create_fcb_conversation_settings_table`

2. **Model:**
   - Neues Model `ChatConversationSetting`
   - Relations: `conversation()`, `user()`
   - `ChatConversation`: Neue Relation `settings()` (HasMany), `settingFor(int $userId)` Helper

3. **Preset-Themes:**
   - Neue Klasse `Support/ChatTheme` (oder PHP Enum)
   - Vordefinierte Themes als Backed Enum mit `label()`, `colors()`, `wallpaper()` Methoden:
     - `Default` — Standard-Filament-Farben
     - `Ocean` — Blau-Türkis Töne, Wellen-Wallpaper
     - `Sunset` — Orange-Rot Gradient, warmer Hintergrund
     - `Forest` — Grün-Dunkelgrün, Blätter-Pattern
     - `Midnight` — Tiefes Dunkelblau, Sternenhimmel
     - `Minimal` — Graustufen, kein Wallpaper
   - Jedes Theme definiert: `ownBubbleBg`, `otherBubbleBg`, `ownBubbleText`, `otherBubbleText`, `chatBg`, `accentColor`

4. **API Endpoints:**
   - `GET /fcb/conversation-settings/{conversationId}` — aktuelle Settings des Users
   - `PATCH /fcb/conversation-settings/{conversationId}` — Settings aktualisieren
     - Body: `{ theme?: string, accentColor?: string, wallpaper?: string }`
   - `POST /fcb/upload-wallpaper` — Custom-Wallpaper hochladen (max 2MB, image/*)
   - `GET /fcb/wallpaper-presets` — Liste der vordefinierten Wallpapers

5. **SerializesData erweitern:**
   - `fetchConversations()`: Neues Feld `theme: { name, accentColor, wallpaper } | null` pro Conversation
   - Lazy-Loading: Theme-Details nur fetchen wenn Chat geöffnet wird

6. **Alpine Store erweitern:**
   - Neue Property `conversationThemes: {}` — Map `convId → { theme, accentColor, wallpaper, cssVars }`
   - Methode `applyTheme(convId)` — setzt CSS Custom Properties auf den Chat-Container
   - Methode `setTheme(convId, theme)` — PATCH API + lokales Update
   - Methode `setAccentColor(convId, hex)` — PATCH API
   - Methode `setWallpaper(convId, key)` — PATCH API

7. **CSS Custom Properties Approach:**
   - Themes werden via CSS Variables auf dem Chat-Container angewendet:
     ```
     --fcb-own-bubble-bg, --fcb-other-bubble-bg
     --fcb-own-bubble-text, --fcb-other-bubble-text
     --fcb-chat-bg, --fcb-chat-bg-image
     --fcb-accent
     ```
   - In `message-alpine.blade.php`: Bubble-Styles nutzen `var(--fcb-own-bubble-bg)` statt fester Tailwind-Klassen
   - Fallback auf Standard-Filament-Farben wenn keine Custom Properties gesetzt

8. **UI — Theme-Auswahl:**
   - Neuer View `$store.fcb.view = 'theme'` (erreichbar aus Chat-Header Drei-Punkte-Menü)
   - Neues Partial `slideover-theme.blade.php`
   - Theme-Grid: Runde Preview-Kreise für jedes Preset (Gradient als Vorschau)
   - Aktives Theme: Check-Mark Overlay
   - Custom Color-Picker: Hex-Input + Farbrad (nativer `<input type="color">`)
   - Live-Preview: Änderungen sofort sichtbar im Hintergrund (bevor gespeichert wird)

9. **UI — Wallpaper-Galerie:**
   - Unter den Themes: Wallpaper-Sektion mit Grid aus Thumbnail-Previews
   - Vordefinierte Wallpapers: Subtle Patterns (Geometrisch, Natur, Abstrakt)
   - "Eigenes Bild hochladen" Button mit Crop-/Positionierungs-Funktionalität
   - "Kein Hintergrund" Option

10. **Chat-Background Rendering:**
    - In `slideover-chat.blade.php` und `floating-bubble.blade.php`:
      - `background-image: var(--fcb-chat-bg-image)` mit `opacity: 0.1` Overlay
      - Pattern-Repeat für Patterns, Cover für Fotos
    - Semi-transparente Message-Bubbles wenn Wallpaper aktiv (damit Hintergrund durchscheint)

---
