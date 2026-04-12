# Feature 4: Datei- und Bild-Attachments

**Beschreibung:**
Nutzer können Bilder, PDFs, und andere Dateien direkt im Chat teilen. Bilder werden inline als Thumbnail-Preview angezeigt, Dokumente als Download-Karte mit Dateiname, Größe und Icon. Drag & Drop sowie ein Datei-Picker werden unterstützt. Uploads nutzen einen dedizierten Storage-Disk mit konfigurierbaren Limits.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_attachments`: `id`, `message_id` (FK), `disk`, `path`, `original_name`, `mime_type`, `size` (bytes), `created_at`
   - `php artisan make:migration create_fcb_attachments_table`
   - Index auf `message_id` für schnelle Joins

2. **Model:**
   - Neues Model `ChatAttachment` mit Relation `message()` (BelongsTo)
   - `ChatMessage`: Neue Relation `attachments()` (HasMany)
   - Accessor `url(): string` — generiert temporäre signed URL (private disk) oder public URL
   - Accessor `isImage(): bool` — prüft `mime_type` gegen `image/*`
   - Accessor `humanSize(): string` — formatiert Bytes (KB/MB)

3. **Config erweitern:**
   - `'attachments.disk'` → default `'local'`
   - `'attachments.max_size'` → default `10 * 1024 * 1024` (10 MB)
   - `'attachments.allowed_mimes'` → `['image/*', 'application/pdf', 'text/*', ...]`
   - `'attachments.max_per_message'` → default `5`

4. **API Endpoints:**
   - `POST /fcb/upload` — Multipart Upload, validiert Size/Mime/Teilnehmerschaft
     - Speichert auf konfiguriertem Disk unter `fcb-attachments/{conv_id}/{uuid}.{ext}`
     - Gibt `{ attachmentId, url, name, size, mime }` zurück
   - `GET /fcb/attachment/{id}` — Download/View mit Auth-Check (signed URL Fallback)
   - Upload erstellt zunächst nur das Attachment-Record, verknüpft mit Message beim Senden

5. **Message-Sending Flow anpassen:**
   - `POST /fcb/send-message` akzeptiert zusätzliches Feld `attachmentIds: []`
   - Nach Message-Erstellung: Attachments dem Message zuweisen
   - `ChatMessageSent` Event Payload um Attachments erweitern

6. **MessageSerializer erweitern:**
   - Neues Feld `attachments: [{ id, url, name, size, mime, isImage }]`
   - `withAttachments()` Methode für eager-loaded Serialisierung

7. **Alpine Integration:**
   - Neue Store-Properties: `pendingUploads: {}` (convId → [{ file, progress, id }])
   - `fcbUpload(file, convId)` — XMLHttpRequest mit Progress-Tracking
   - Drag & Drop Handler auf Chat-Container: `x-on:dragover.prevent`, `x-on:drop`
   - Paste-Handler für Clipboard-Bilder: `x-on:paste`

8. **UI-Komponenten:**
   - `attachment-preview.blade.php` — Inline-Bild (max 280px breit, Lightbox bei Klick) oder Dokument-Karte
   - `upload-progress.blade.php` — Progress-Bar während Upload
   - Datei-Picker Button neben Send-Button im `chat-input.blade.php`
   - Drag-Overlay: Halbtransparenter Bereich "Datei hier ablegen"
   - In `message-alpine.blade.php`: Attachments unter dem Body rendern

9. **Storage Cleanup:**
   - Artisan Command `fcb:cleanup-orphaned-attachments` — löscht Uploads ohne Message-Zuordnung (älter als 1h)
   - Optional: Event-Listener bei Message-Delete, der Attachments mit entfernt

---
