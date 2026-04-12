# Feature 30: End-to-End Verschlüsselung (E2EE) für Direktchats

**Beschreibung:**
Optionale clientseitige Verschlüsselung für Direktchats — der Server sieht nur Ciphertext. Basiert auf der Web Crypto API mit einem Diffie-Hellman-artigen Schlüsselaustausch (ECDH). Jeder User generiert ein Schlüsselpaar, öffentliche Schlüssel werden auf dem Server gespeichert, private Schlüssel bleiben im Browser (IndexedDB). Verschlüsselte Chats zeigen ein Schloss-Icon. Initial als Opt-in pro Conversation, langfristig als Default vorstellbar. Kein Schutz gegen den Admin (der könnte den Server manipulieren), aber Schutz gegen DB-Leaks und neugierige Augen.

**Umsetzungsplan:**

1. **Migration:**
   - Neue Tabelle `fcb_public_keys`: `id`, `user_id` (FK, unique), `public_key` (text — JWK format), `fingerprint` (string — SHA-256 des Keys, 16 Hex-Zeichen), `created_at`, `updated_at`
   - Neues Feld `is_encrypted` (bool, default false) auf `fcb_conversations`
   - Neues Feld `encrypted_body` (text, nullable) auf `fcb_messages` — Ciphertext, Base64
   - `php artisan make:migration add_e2ee_support_to_fcb_tables`

2. **Kryptografie-Architektur:**
   - Algorithmus: ECDH (P-256) für Schlüsselaustausch + AES-GCM (256-bit) für Nachrichtenverschlüsselung
   - Ablauf:
     1. Jeder User generiert ein ECDH Key-Pair (einmalig beim ersten Aktivieren)
     2. Public Key wird auf dem Server gespeichert (JWK Format)
     3. Beim Öffnen eines E2EE-Chats: Client leitet Shared Secret via ECDH ab
     4. Shared Secret → HKDF → AES-256-GCM Key
     5. Jede Nachricht: Neuer Random IV (12 Bytes), verschlüsselt Body mit AES-GCM
     6. Server speichert: `encrypted_body = base64(iv + ciphertext + authTag)`, `body = null`

3. **Client-seitige Crypto-Engine:**
   - Neue Utility `fcbCrypto` in `scripts.blade.php`:
     - `generateKeyPair(): { publicKey: JWK, privateKey: CryptoKey }` — ECDH P-256
     - `deriveSharedKey(privateKey, otherPublicJWK): CryptoKey` — ECDH + HKDF → AES Key
     - `encrypt(plaintext, sharedKey): string` — AES-GCM, gibt Base64 zurück
     - `decrypt(ciphertext, sharedKey): string` — AES-GCM, gibt Plaintext zurück
   - Web Crypto API: `crypto.subtle.generateKey()`, `crypto.subtle.deriveKey()`, `crypto.subtle.encrypt()`
   - Private Key Storage: `IndexedDB` via simple Wrapper (`fcbKeyStore`)

4. **Key-Management:**
   - API Endpoints:
     - `POST /fcb/keys` — Public Key registrieren (einmalig)
     - `GET /fcb/keys/{userId}` — Public Key eines Users abrufen (für Schlüsselaustausch)
     - `GET /fcb/keys/fingerprint/{userId}` — Fingerprint für manuelle Verifikation
   - Key-Rotation: Nicht in v1, aber Architektur vorbereiten (Versionsnummer auf Keys)
   - Device-Binding: Private Key ist an den Browser gebunden — neuer Browser = neues Key-Pair, alte Nachrichten nicht entschlüsselbar

5. **Message-Flow für verschlüsselte Chats:**
   - Senden: Client verschlüsselt Body → POST mit `encryptedBody` statt `body`
   - Server: Speichert `encrypted_body`, setzt `body = '[Verschlüsselte Nachricht]'` (Fallback für Suche/Export)
   - Broadcasting: `ChatMessageSent` Payload enthält `encryptedBody`
   - Empfang: Client entschlüsselt mit abgeleitetem Shared Key → zeigt Plaintext

6. **Alpine Store erweitern:**
   - Neue Properties:
     - `e2eeKeys: {}` — Map `convId → { sharedKey: CryptoKey, theirFingerprint }`
     - `myKeyPair: null` — eigenes Key-Pair (lazy loaded aus IndexedDB)
     - `e2eeSetupDone: bool` — ob Key-Pair existiert
   - Methode `setupE2EE()` — generiert Key-Pair, speichert Private in IndexedDB, POST Public an Server
   - Methode `deriveKeyForConversation(convId, otherUserId)` — holt Public Key, leitet Shared Key ab, cached
   - Methode `encryptMessage(convId, plaintext): string` — verschlüsselt
   - Methode `decryptMessage(convId, ciphertext): string` — entschlüsselt

7. **UI — E2EE aktivieren:**
   - Im Chat-Header Drei-Punkte-Menü: "Verschlüsselung aktivieren" (nur Direktchats)
   - Erster Klick: Key-Pair-Generierung wenn noch nicht vorhanden (kurzer Spinner)
   - Conversation wird als `is_encrypted` markiert (beide Seiten müssen zustimmen)
   - System-Nachricht: "🔒 Verschlüsselung wurde aktiviert"
   - Wenn Gegenüber noch keinen Public Key hat: Einladungs-Nachricht + Warte-Status

8. **UI — Verschlüsselungs-Indikator:**
   - Schloss-Icon (🔒) im Chat-Header neben dem Namen
   - Schloss-Icon auf jeder verschlüsselten Nachricht (klein, neben Zeitstempel)
   - Konversationsliste: Schloss-Badge neben verschlüsselten Chats
   - Farbe: Grün wenn verifiziert (Fingerprint verglichen), Grau wenn unverified

9. **UI — Fingerprint-Verifikation:**
   - Im Chat-Header: Klick auf Schloss → Sicherheits-Dialog
   - Zeigt: Eigener Fingerprint + Fingerprint des Gegenübers (hex, gruppiert in 4er-Blöcke)
   - QR-Code-Option: Generiert QR mit Fingerprint (scanbar für Out-of-Band-Verifikation)
   - "Als verifiziert markieren" Button — speichert lokal in IndexedDB

10. **Einschränkungen (v1):**
    - Nur Direktchats (Gruppen-E2EE ist signifikant komplexer — Sender Keys etc.)
    - Keine Suche in verschlüsselten Nachrichten (Server kennt Plaintext nicht)
    - Kein Export verschlüsselter Nachrichten (nur auf dem Gerät mit dem Key)
    - Key-Verlust = Nachrichtenverlust (kein Recovery in v1)
    - Attachments: Nicht verschlüsselt in v1 (nur Body) — als TODO für v2 markieren

11. **Config erweitern:**
    - `'e2ee.enabled'` → default `false` (opt-in auf Plugin-Ebene)
    - `'e2ee.algorithm'` → default `'ECDH-P256-AES256GCM'`
    - `'e2ee.force_for_new_conversations'` → default `false`

---
