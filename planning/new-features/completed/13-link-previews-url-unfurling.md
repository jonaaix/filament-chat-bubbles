# Feature 13: Link-Previews (URL Unfurling)

**Beschreibung:**
Wenn eine Nachricht eine URL enthält, wird automatisch eine Rich-Preview-Karte generiert — ähnlich wie bei Slack oder iMessage. Die Karte zeigt Titel, Beschreibung, Vorschaubild und Domain der verlinkten Seite (Open Graph / Twitter Card Metadaten). Previews werden serverseitig gecached, um wiederholte Fetches zu vermeiden. YouTube-Links zeigen ein eingebettetes Video-Thumbnail mit Play-Overlay, Twitter/X-Links zeigen den Tweet-Text.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_link_previews`: `id`, `url` (string, unique index), `title`, `description` (nullable text), `image_url` (nullable), `site_name` (nullable), `favicon_url` (nullable), `fetched_at` (timestamp), `created_at`
   - `php artisan make:migration create_fcb_link_previews_table`
   - Pivot-Tabelle `fcb_message_link_preview`: `message_id`, `link_preview_id` (eine Nachricht kann mehrere URLs enthalten)

2. **Model:**
   - Neues Model `ChatLinkPreview`
   - `ChatMessage`: Neue Relation `linkPreviews()` (BelongsToMany via Pivot)
   - `ChatLinkPreview`: Accessor `isYouTube(): bool`, `isTwitter(): bool` etc. für spezielle Renderer
   - `ChatLinkPreview`: Accessor `domain(): string` — extrahiert Domain aus URL

3. **URL-Extraction Service:**
   - Neue Klasse `Support/LinkPreviewService`
   - Methode `extractUrls(string $body): array` — Regex-basierte URL-Extraktion
   - Methode `fetch(string $url): ?ChatLinkPreview` — HTTP GET mit Timeout (3s), parst `<meta og:*>` und `<meta twitter:*>` Tags
   - Methode `fetchOrCached(string $url): ?ChatLinkPreview` — prüft DB-Cache zuerst (TTL: 7 Tage)
   - Uses `Illuminate\Support\Facades\Http` mit User-Agent Header
   - Graceful Failure: Bei Timeout/Fehler → kein Preview, kein Retry

4. **Job für asynchrones Fetching:**
   - `FetchLinkPreviewsJob` — queued, wird nach Message-Erstellung dispatcht
   - Extrahiert URLs aus Body, fetcht Previews für neue URLs
   - Erstellt Pivot-Einträge
   - Dispatcht `LinkPreviewsReady` Broadcasting-Event wenn fertig

5. **Integration in Message-Flow:**
   - `ChatApiController::sendMessage()`: Nach Erstellung → `FetchLinkPreviewsJob::dispatch($message)`
   - Job läuft asynchron, Nachricht wird sofort zugestellt (Preview kommt nach)

6. **Broadcasting:**
   - Neues Event `LinkPreviewsReady` an alle Teilnehmer
   - Payload: `{ conversationId, messageId, previews: [{ url, title, description, image, siteName, favicon }] }`

7. **MessageSerializer erweitern:**
   - Neues Feld `linkPreviews: [{ url, title, description, image, siteName, favicon, domain, type }]`
   - `type`: `'generic' | 'youtube' | 'twitter' | 'github'` für spezialisierte Renderer
   - Eager-Loading der `linkPreviews` Relation in `QueriesData::getChatMessages()`

8. **Alpine Integration:**
   - Echo-Listener für `.LinkPreviewsReady`
   - Update der Message im Store: `msg.linkPreviews = data.previews`
   - Kein eigener Store-State nötig — Previews leben direkt am Message-Objekt

9. **UI — Preview-Karte:**
   - Neue Blade-Komponente `link-preview.blade.php`
   - In `message-alpine.blade.php`: Unter dem Body, für jede `msg.linkPreviews` Eintrag
   - Standard-Layout: Bild oben (max-height 160px, object-cover) + Titel (fett, 1 Zeile) + Beschreibung (grau, max 2 Zeilen, ellipsis) + Domain mit Favicon (klein, unten)
   - Klick auf Karte: Öffnet URL in neuem Tab
   - Abgerundete Ecken, dezenter Border, Dark-Mode Variante

10. **Spezialisierte Renderer:**
    - YouTube: Thumbnail-Bild mit Play-Button-Overlay, Video-Titel, Kanal-Name
    - GitHub: Repo-Name, Beschreibung, Sterne-Count, Sprache-Badge
    - Twitter/X: Tweet-Text, Autor-Name + Handle, Avatar
    - Fallback: Standard-Karte für alles andere

11. **Config erweitern:**
    - `'link_previews.enabled'` → default `true`
    - `'link_previews.max_per_message'` → default `3`
    - `'link_previews.cache_days'` → default `7`
    - `'link_previews.timeout'` → default `3` (Sekunden)
    - `'link_previews.blocked_domains'` → `[]` (Blacklist)

---
