# Feature 28: Admin-Dashboard & Moderation

**Beschreibung:**
Filament-basiertes Admin-Panel für Chat-Moderation und Statistiken. Admins können alle Konversationen einsehen, Nachrichten löschen, Nutzer temporär vom Chat ausschließen (Chat-Ban), und Statistiken wie Nachrichtenvolumen, aktivste Nutzer und Peak-Zeiten sehen. Ein Audit-Log protokolliert moderative Eingriffe. Integriert sich nahtlos in bestehende Filament-Panels als eigene Resource-Sektion.

**Umsetzungsplan:**

1. **Filament Resource — Conversations:**
   - `php artisan make:filament-resource ChatConversation --no-interaction`
   - Pfad: `Filament/Resources/ChatConversations/`
   - Table: ID, Type (Badge), Name, Participants (Count), Messages (Count), Last Activity, Created
   - Filter: Type (direct/group), Activity (active/inactive 30d), Has Reports
   - Actions: View Messages, Delete Conversation, Ban Participant

2. **Filament Resource — Messages (Read-Only):**
   - Custom Page oder Relation Manager auf ChatConversation
   - Table: ID, User (Avatar + Name), Body (truncated), Reactions (count), Reports (count), Created
   - Actions: Delete Message (Soft-Delete), View Full, View Thread
   - Bulk-Actions: Delete Selected, Export

3. **Migration — Moderation:**
   - Neue Tabelle `fcb_reports`: `id`, `message_id` (FK), `reporter_id` (FK), `reason` (enum: spam, harassment, inappropriate, other), `description` (nullable text), `status` (enum: pending, reviewed, dismissed), `reviewed_by` (nullable FK), `reviewed_at`, `created_at`
   - Neue Tabelle `fcb_chat_bans`: `id`, `user_id` (FK), `banned_by` (FK), `reason` (text), `banned_until` (nullable timestamp — null = permanent), `created_at`
   - Neue Tabelle `fcb_moderation_log`: `id`, `moderator_id` (FK), `action` (string), `target_type` (string), `target_id` (int), `metadata` (json), `created_at`
   - `php artisan make:migration create_fcb_moderation_tables`

4. **Models:**
   - `ChatReport`: Relations `message()`, `reporter()`, `reviewer()`
   - `ChatBan`: Relations `user()`, `bannedBy()`. Accessor `isActive(): bool`
   - `ChatModerationLog`: Relations `moderator()`. Polymorphic `target()`

5. **Ban-System Integration:**
   - `Support/BanService`:
     - `isBanned(int $userId): bool` — cached, prüft aktive Bans
     - `ban(int $userId, int $moderatorId, string $reason, ?Carbon $until)` — erstellt Ban + Log
     - `unban(int $userId, int $moderatorId)` — soft-delete Ban + Log
   - Alle Chat-Endpoints: Middleware-Check `fcb.not-banned` oder im Controller
   - Gebannte User: Chat-Input deaktiviert, Banner "Du wurdest vom Chat ausgeschlossen"

6. **Report-System:**
   - API Endpoint `POST /fcb/report` — Body: `{ messageId, reason, description? }`
   - Validierung: Teilnehmerschaft, Message existiert, nicht eigene Nachricht
   - Im Hover-Menü auf Nachrichten: "Melden" (Flag-Icon)
   - Dialog: Grund auswählen (Spam, Belästigung, Unangemessen, Sonstiges) + optionale Beschreibung

7. **Filament — Report-Queue:**
   - Custom Filament Page: `PendingReports`
   - Liste aller offenen Reports mit Kontext (Message-Body, Conversation, Reporter)
   - Actions: "Nachricht löschen", "User bannen", "Abweisen"
   - Badge im Sidebar: Anzahl offener Reports

8. **Filament — Statistik-Dashboard:**
   - Custom Filament Page: `ChatStatistics`
   - Widgets:
     - Messages per Day (Line-Chart, letzte 30 Tage)
     - Active Users per Day (Line-Chart)
     - Top 10 aktivste Nutzer (Bar-Chart)
     - Messages by Hour (Heatmap — Peak-Zeiten identifizieren)
     - Conversations by Type (Pie-Chart: direct vs. group)
     - Average Response Time (Stat-Card)
   - Date-Range-Filter oben
   - Filament Widgets mit `Chart.js` via `filament/widgets`

9. **Audit-Log:**
   - Jede moderative Aktion wird in `fcb_moderation_log` protokolliert
   - Actions: `message_deleted`, `user_banned`, `user_unbanned`, `report_reviewed`, `conversation_deleted`
   - Filament Page: `ModerationLog` — sortierbare, filterbare Tabelle
   - Metadata-JSON für Details (z.B. gelöschter Message-Body, Ban-Dauer)

10. **Config erweitern:**
    - `'moderation.enabled'` → default `false`
    - `'moderation.report_reasons'` → Array der verfügbaren Gründe
    - `'moderation.auto_ban_threshold'` → default `null` (Anzahl Reports bis Auto-Ban, optional)
    - `'moderation.gate'` → `'moderate-chat'` (Laravel Gate für Admin-Zugriff)

---
