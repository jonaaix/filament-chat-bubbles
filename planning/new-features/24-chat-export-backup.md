# Feature 24: Chat-Export & Backup

**Beschreibung:**
Nutzer können einzelne Konversationen oder den gesamten Chat-Verlauf exportieren — als PDF, HTML oder JSON. Der Export enthält alle Nachrichten, Absendernamen, Zeitstempel, Reaktionen und optional Bilder/Attachments. Das PDF ist schön formatiert mit Chat-Bubble-Darstellung. Ideal für Dokumentation, Compliance-Anforderungen oder persönliche Backups. Große Exporte werden als Hintergrund-Job verarbeitet und als Download bereitgestellt.

**Umsetzungsplan:**

1. **Export-Service:**
   - Neue Klasse `Support/ChatExportService`
   - Methode `export(int $conversationId, int $userId, string $format, array $options = []): string`
   - Formate: `'json'`, `'html'`, `'pdf'`
   - Options: `includeAttachments: bool`, `dateFrom?: Carbon`, `dateTo?: Carbon`
   - Returns: Pfad zur generierten Datei auf dem `local` Disk

2. **JSON-Export:**
   - Strukturiertes JSON mit allen Messages, Reactions, Attachments-Metadaten
   - Schema: `{ conversation: { id, name, type, participants }, messages: [{ id, body, user, time, reactions, attachments, replyTo }] }`
   - Streaming-Write für große Conversations (JsonStreamWriter)

3. **HTML-Export:**
   - Eigenständige HTML-Datei mit eingebettetem CSS (keine externen Dependencies)
   - Chat-Bubble-Layout ähnlich dem echten Chat-UI
   - Dark/Light-Toggle im HTML-Dokument
   - Inline-Bilder als Base64 (wenn `includeAttachments`)
   - Blade-View `exports/chat-html.blade.php` als Template

4. **PDF-Export:**
   - Abhängigkeit: `spatie/laravel-pdf` (bereits im Projekt)
   - Nutzt das HTML-Template als Grundlage, rendered via Browser/DOMPDF
   - Seitenumbrüche zwischen Tagen
   - Header: Conversation-Name + Exportdatum, Footer: Seitenzahl
   - Bilder eingebettet (auf max 400px skaliert für Dateigröße)

5. **Hintergrund-Job für große Exporte:**
   - `ExportChatJob` — queued, verarbeitet Export im Hintergrund
   - Schwelle: > 500 Nachrichten oder Attachments eingeschlossen → Job
   - Speichert Ergebnis auf Disk unter `fcb-exports/{userId}/{uuid}.{ext}`
   - Benachrichtigt User via Broadcasting wenn fertig

6. **API Endpoints:**
   - `POST /fcb/export` — Body: `{ conversationId, format, includeAttachments, dateFrom?, dateTo? }`
   - Kleine Exporte (≤ 500 Messages, keine Attachments): Synchron, gibt Datei direkt als Download zurück
   - Große Exporte: Gibt `{ jobId, status: 'processing' }` zurück
   - `GET /fcb/export/{jobId}` — Status prüfen + Download-Link wenn fertig
   - `GET /fcb/export/{jobId}/download` — Streamed File-Download (signed URL, 1h gültig)

7. **Broadcasting:**
   - Event `ChatExportReady` an den anfordernden User
   - Payload: `{ jobId, conversationId, format, downloadUrl, fileSize }`

8. **Alpine Store erweitern:**
   - Methode `exportChat(convId, format, options)` — POST, startet Export
   - Methode `downloadExport(jobId)` — öffnet Download-URL in neuem Tab
   - Echo-Listener für `.ChatExportReady`: Toast-Notification mit "Download bereit" + Link

9. **UI — Export-Dialog:**
   - Erreichbar aus Chat-Header Drei-Punkte-Menü: "Chat exportieren"
   - Dialog mit Optionen:
     - Format: Radio-Buttons (PDF / HTML / JSON)
     - Zeitraum: "Alles" / "Letzter Monat" / "Benutzerdefiniert" (Date-Range-Picker)
     - Checkbox: "Bilder und Dateien einschließen" (mit Größenschätzung)
   - "Exportieren" Button
   - Progress-Feedback: Spinner bei synchronem Export, Toast bei asynchronem

10. **Cleanup:**
    - Artisan Command `fcb:cleanup-exports` — löscht Exports älter als 24h
    - Scheduler: Täglich um 03:00 Uhr

---
