# Feature 9: Sprachnachrichten (Voice Messages)

**Beschreibung:**
Nutzer können Audio-Nachrichten direkt im Chat aufnehmen und versenden — wie bei WhatsApp oder Telegram. Ein Mikrofon-Button neben dem Sende-Button startet die Aufnahme, während der Aufnahme wird eine Wellenform-Animation und ein Timer angezeigt. Empfänger sehen einen kompakten Audioplayer mit Play/Pause, Wellenform-Vorschau, Dauer und Abspielgeschwindigkeits-Toggle (1x/1.5x/2x). Die Aufnahme nutzt die MediaRecorder Web-API und speichert als Opus/WebM.

**Umsetzungsplan:**

1. **Abhängigkeit von Feature 4 (Attachments):**
   - Voice Messages sind spezielle Attachments mit `mime_type = 'audio/webm'`
   - Nutzt die `fcb_attachments` Tabelle und den Upload-Flow
   - Zusätzliches Feld `duration` (int, Millisekunden) auf `fcb_attachments`
   - `php artisan make:migration add_duration_to_fcb_attachments`

2. **Model Update:**
   - `ChatAttachment`: Accessor `isVoice(): bool` — prüft `mime_type` gegen `audio/*`
   - `ChatAttachment`: Accessor `durationFormatted(): string` — `"0:42"`, `"1:23"`
   - `ChatMessage`: Methode `isVoiceMessage(): bool` — hat genau 1 Audio-Attachment und leeren Body

3. **Recording-API (Client):**
   - Neue Utility `fcbVoiceRecorder` in `scripts.blade.php`:
     - `start()` — `navigator.mediaDevices.getUserMedia({ audio: true })` → `MediaRecorder`
     - `stop(): Promise<Blob>` — stoppt Aufnahme, gibt WebM-Blob zurück
     - `cancel()` — bricht ab, verwirft Daten
     - `getAmplitude(): number` — liest `AnalyserNode` für Live-Wellenform
   - Permission-Handling: Prüft `navigator.permissions.query({ name: 'microphone' })`
   - Fallback-Meldung wenn Browser kein MediaRecorder unterstützt

4. **Alpine Store erweitern:**
   - Neue Properties:
     - `recording: false` — Aufnahme-Status
     - `recordingConvId: null` — welche Conversation
     - `recordingDuration: 0` — Sekunden-Timer
     - `recordingAmplitudes: []` — Array für Wellenform-Visualisierung
   - Methode `startRecording(convId)` — startet MediaRecorder + Timer
   - Methode `stopRecording()` — stoppt, uploaded Blob, sendet Message
   - Methode `cancelRecording()` — verwirft

5. **Upload-Flow:**
   - Nach `stopRecording()`: Blob als File wrappen, via `fcbUpload()` hochladen (Feature 4)
   - Temporärer Dateiname: `voice-{timestamp}.webm`
   - Nach Upload: `POST /fcb/send-message` mit `attachmentIds` und leerem Body
   - Duration wird beim Upload aus dem MediaRecorder-Daten extrahiert

6. **UI — Aufnahme-Modus:**
   - Mikrofon-Icon neben dem Send-Button im `chat-input.blade.php`
   - Bei Klick: Textarea wird durch Aufnahme-UI ersetzt (Slide-Transition)
   - Aufnahme-UI: Roter pulsierender Punkt + Timer (`0:00` aufwärts) + Wellenform-Balken
   - Slide nach links zum Abbrechen (Touch-Geste wie WhatsApp) oder X-Button
   - Loslassen / Klick auf Send: Beendet und sendet
   - Lock-Mechanismus: Nach oben swipen = Aufnahme fixieren (Hände frei)

7. **UI — Voice-Player in Nachrichten:**
   - Neue Blade-Komponente `voice-player.blade.php`
   - In `message-alpine.blade.php`: Wenn `msg.isVoice`, Player statt Body rendern
   - Player-Layout: Play/Pause-Button (rund) + Wellenform-Balken + Dauer
   - Wellenform: Canvas-Element oder CSS-Balken (statisch generiert aus serverseitigen Peaks)
   - Progress-Indikator: Wellenform füllt sich von links nach rechts während Wiedergabe
   - Geschwindigkeits-Badge: Tap zum Wechseln zwischen 1x → 1.5x → 2x
   - Nur ein Player gleichzeitig aktiv (pausiert andere)

8. **Audio-Wellenform-Generierung (Server):**
   - Artisan Command oder Job `GenerateWaveformJob`
   - Liest Audio-Datei, extrahiert Amplituden-Peaks (z.B. 40 Werte)
   - Speichert als JSON-Array in neuem Feld `waveform` auf `fcb_attachments`
   - Alternativ: Client-seitige Generierung mit Web Audio API beim Upload

9. **Config erweitern:**
   - `'voice.enabled'` → default `true`
   - `'voice.max_duration'` → default `120` (Sekunden)
   - `'voice.format'` → default `'audio/webm;codecs=opus'`

---
