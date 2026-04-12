# Feature 14: GIF-Suche und -Versand (Giphy/Tenor Integration)

**Beschreibung:**
Integrierter GIF-Picker direkt im Chat — wie bei Discord oder Telegram. Ein GIF-Button neben dem Emoji-Picker öffnet ein Suchfeld mit Trending-GIFs und Suchergebnissen. GIFs werden als animierte Inline-Bilder in der Nachricht angezeigt (kein Attachment-Upload, nur URL-Referenz). Nutzt die Tenor oder Giphy API für die Suche. Lazy-Loading und Autoplay-Steuerung für Performance.

**Umsetzungsplan:**

1. **Config:**
   - `'gif.enabled'` → default `false` (opt-in, braucht API-Key)
   - `'gif.provider'` → `'tenor'` oder `'giphy'`
   - `'gif.api_key'` → aus `.env` via `env('FCB_GIF_API_KEY')`
   - `'gif.rating'` → `'g'` (Safe-for-work Filter)
   - `'gif.columns'` → default `2` (Grid-Spalten)

2. **GIF-Service:**
   - Neue Klasse `Support/GifSearchService`
   - Methode `trending(int $limit = 20, ?string $offset = null): GifSearchResult`
   - Methode `search(string $query, int $limit = 20, ?string $offset = null): GifSearchResult`
   - `GifSearchResult` DTO: `items: [{ id, url, previewUrl, width, height, title }]`, `nextOffset`
   - Provider-agnostisch: `TenorProvider` und `GiphyProvider` implementieren `GifProviderInterface`
   - HTTP-Client mit Cache (Trending: 5 Min., Suchergebnisse: 1 Stunde)

3. **API Endpoints:**
   - `GET /fcb/gifs/trending?offset=` — Trending GIFs (proxy zum Provider)
   - `GET /fcb/gifs/search?q={query}&offset=` — GIF-Suche
   - Response: `{ items: [{ id, url, preview, width, height }], nextOffset }`
   - Proxy statt direkter Client-Zugriff → API-Key bleibt serverseitig

4. **Message-Integration:**
   - GIF wird als spezielle Nachricht gesendet: `body = ''`, neues Feld `gif_url` auf `fcb_messages`
   - `php artisan make:migration add_gif_url_to_fcb_messages`
   - Alternativ: Body enthält spezielle Syntax `[gif:URL]` — einfacher, kein Schema-Change
   - Entscheidung: Dediziertes Feld bevorzugt (sauberer, queryable)

5. **Model Update:**
   - `ChatMessage`: Accessor `isGif(): bool` — `gif_url !== null`
   - `ChatMessage`: Cast `gif_url` als String

6. **MessageSerializer erweitern:**
   - Neues Feld `gifUrl: string | null`
   - Neues Feld `isGif: bool`

7. **Alpine Store erweitern:**
   - Neue Properties:
     - `gifPickerOpen: false`
     - `gifQuery: ''`
     - `gifResults: []`
     - `gifTrending: []`
     - `gifLoading: false`
     - `gifNextOffset: null`
   - Methode `openGifPicker()` — lädt Trending, zeigt Picker
   - Methode `searchGifs(q)` — Debounced (400ms), ersetzt Ergebnisse
   - Methode `loadMoreGifs()` — Infinite Scroll mit Offset
   - Methode `sendGif(url)` — POST an `/fcb/send-message` mit `gifUrl`, schließt Picker

8. **UI — GIF-Button:**
   - Neben dem Emoji-Picker im `chat-input.blade.php`
   - Icon: "GIF" Text-Badge oder Film-Icon
   - Klick togglet den GIF-Picker

9. **UI — GIF-Picker:**
   - Neue Blade-Komponente `gif-picker.blade.php`
   - Erscheint über dem Chat-Input (absolute, 320px hoch)
   - Suchfeld oben (autofocus bei Öffnen)
   - Masonry/Grid-Layout (2 Spalten) mit GIF-Previews
   - Previews: Kleine WebP/GIF-Thumbnails (statisch bis Hover, dann animiert — Performance)
   - Infinite Scroll für Paginierung
   - Klick auf GIF: Sofort senden + Picker schließen
   - "Powered by Tenor/Giphy" Attribution (API-Pflicht)

10. **UI — GIF in Nachricht:**
    - In `message-alpine.blade.php`: Wenn `msg.isGif`, Bild statt Body rendern
    - Darstellung: Abgerundetes Bild, max 280px breit, aspect-ratio beibehalten
    - Lazy-Loading: `loading="lazy"` Attribut
    - Klick: Fullscreen-Lightbox mit Animation
    - Kein Body-Text bei GIF-Nachrichten (nur das Bild)

---
