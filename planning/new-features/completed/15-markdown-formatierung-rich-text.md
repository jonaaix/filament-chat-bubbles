# Feature 15: Markdown-Formatierung & Rich Text

**Beschreibung:**
Unterstützung für einfache Textformatierung in Nachrichten — Fettschrift, Kursiv, Durchgestrichen, Inline-Code und Code-Blöcke. Die Syntax orientiert sich an WhatsApp/Slack: `*fett*`, `_kursiv_`, `~durchgestrichen~`, `` `code` ``, ` ```codeblock``` `. Die Eingabe erfolgt weiterhin als Plain-Text, die Formatierung wird beim Rendern angewendet. Eine kleine Formatierungsleiste unter dem Eingabefeld bietet Buttons als Shortcut. Code-Blöcke erhalten Syntax-Highlighting mit konfigurierbarem Theme.

**Umsetzungsplan:**

1. **Parser-Klasse:**
   - Neue Klasse `Support/MarkdownParser`
   - Kein vollständiger Markdown-Parser — nur Subset (kein HTML, keine Headings, keine Listen)
   - Methode `parse(string $body): string` — gibt sanitized HTML zurück
   - Regeln (in Reihenfolge, greedy-safe):
     - ` ```lang\n...\n``` ` → `<pre><code class="language-{lang}">...</code></pre>`
     - `` `...` `` → `<code>...</code>`
     - `*...*` → `<strong>...</strong>`
     - `_..._` → `<em>...</em>`
     - `~...~` → `<s>...</s>`
   - XSS-Schutz: HTML-Entities escapen VOR dem Parsen, dann nur eigene Tags einfügen
   - Unit-Tests für Edge Cases (verschachtelt, leer, multi-line)

2. **Server-seitige Verarbeitung:**
   - `MessageSerializer::single()`: Body durch `MarkdownParser::parse()` laufen lassen
   - Neues Feld `bodyHtml: string` im Serializer-Output (zusätzlich zum rohen `body`)
   - Roher `body` bleibt für Edit-Funktion und Suche erhalten

3. **Client-seitige Darstellung:**
   - In `message-alpine.blade.php`: `x-html="msg.bodyHtml"` statt `x-text="msg.body"`
   - Nur wenn `bodyHtml` vorhanden, sonst Fallback auf `x-text` (Abwärtskompatibilität)
   - CSP-kompatibel: Kein inline Script in den generierten HTML-Tags

4. **CSS für formatierte Nachrichten:**
   - In `chat-bubbles.css` Styles für die generierten Tags:
     - `strong` — font-weight 600
     - `em` — italic
     - `s` — line-through, leicht transparent
     - `code` (inline) — `bg-gray-100 dark:bg-gray-800`, monospace, `px-1 py-0.5 rounded`
     - `pre > code` (Block) — volle Breite, `bg-gray-900 text-gray-100`, Padding, abgerundete Ecken, horizontaler Scroll
   - Dark-Mode Varianten

5. **Code-Block Syntax-Highlighting:**
   - Leichtgewichtiger Client-seitiger Highlighter: `highlight.js` (nur Core + Top-10 Sprachen)
   - Oder: Server-seitige Highlighting via `league/commonmark` mit Shiki-Extension (falls bereits als Dependency vorhanden)
   - Lazy-Loading: Highlight.js nur laden wenn Code-Block im Viewport
   - Sprach-Badge oben rechts im Code-Block (z.B. "php", "js")
   - Copy-Button oben rechts zum Kopieren des gesamten Code-Blocks

6. **Formatierungsleiste (optional):**
   - Kleine Toolbar unter dem Textarea in `chat-input.blade.php`
   - Buttons: **B**, *I*, ~~S~~, `</>`, ` ``` `
   - Klick: Wraps die aktuelle Selektion im Textarea mit den entsprechenden Zeichen
   - Wenn keine Selektion: Fügt Platzhalter ein und selektiert ihn
   - Alpine-Methode `fcbWrapSelection(prefix, suffix)` — nutzt `selectionStart`/`selectionEnd`
   - Toggle: Leiste ein-/ausblendbar mit kleinem Pfeil-Button

7. **Optimistic Rendering (Client):**
   - Beim Senden: Lokale Message sofort mit Client-seitigem Parsing rendern
   - `fcbParseMarkdown(text)` — JavaScript-Mirror des PHP-Parsers (identische Regex)
   - Server-Response ersetzt dann die lokale Version (sollte identisch sein)

8. **Config erweitern:**
   - `'markdown.enabled'` → default `true`
   - `'markdown.code_highlighting'` → default `true`
   - `'markdown.formatting_bar'` → default `true`

---
