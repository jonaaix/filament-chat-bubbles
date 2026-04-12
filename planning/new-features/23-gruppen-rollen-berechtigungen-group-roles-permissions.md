# Feature 23: Gruppen-Rollen & Berechtigungen (Group Roles & Permissions)

**Beschreibung:**
Erweitertes Rollen-System für Gruppenchats mit drei Stufen: Owner (Ersteller), Admin und Member. Admins können Mitglieder hinzufügen/entfernen, den Gruppennamen ändern und Nachrichten anderer löschen. Der Owner kann zusätzlich Admins ernennen/degradieren und die Gruppe löschen. Members können nur Nachrichten senden. Optionale Einschränkungen: "Nur Admins können senden" (Announcement-Modus), "Nur Admins können Umfragen erstellen". Ein übersichtliches Mitglieder-Panel zeigt Rollen mit farbigen Badges.

**Umsetzungsplan:**

1. **Migration:**
   - Neues Feld `role` (string, default `'member'`) auf `fcb_participants`
   - Neue Felder auf `fcb_conversations` (nur für Gruppen relevant):
     - `only_admins_send` (bool, default `false`) — Announcement-Modus
     - `only_admins_poll` (bool, default `false`)
     - `only_admins_pin` (bool, default `true`)
   - `php artisan make:migration add_roles_and_permissions_to_fcb_tables`

2. **Enum:**
   - Neues Enum `ChatRoleEnum`: `Owner`, `Admin`, `Member`
   - Methoden: `label(): string`, `icon(): Heroicon`, `color(): string`, `canManageMembers(): bool`, `canDeleteOthers(): bool`

3. **Model Update:**
   - `ChatParticipant`: Cast `role` als `ChatRoleEnum`
   - `ChatParticipant`: Accessors `isOwner()`, `isAdmin()`, `isAdminOrOwner()`
   - `ChatConversation`: Methode `owner(): ?ChatParticipant`
   - `ChatConversation`: Methode `admins(): Collection`
   - `ChatConversation`: Methode `canSend(int $userId): bool` — prüft Announcement-Modus
   - `ChatConversation`: Methode `canPerform(int $userId, string $action): bool` — zentrale Permission-Prüfung

4. **Permission-Checks in bestehenden Endpoints einbauen:**
   - `sendMessage()`: Prüft `canSend()` — blockiert Members im Announcement-Modus
   - `updateGroupName()`: Nur Owner/Admin
   - `addGroupMember()` / `removeGroupMember()`: Nur Owner/Admin, Owner kann nicht entfernt werden
   - `deleteMessage()` (Feature 3): Eigene Messages immer, fremde nur Owner/Admin
   - `pinMessage()` (Feature 12): Prüft `only_admins_pin`
   - `createPoll()` (Feature 20): Prüft `only_admins_poll`

5. **API Endpoints:**
   - `POST /fcb/group/{id}/role` — Body: `{ userId, role: 'admin' | 'member' }` — Rolle ändern (nur Owner)
   - `PATCH /fcb/group/{id}/settings` — Body: `{ onlyAdminsSend?, onlyAdminsPoll?, onlyAdminsPin? }` — nur Owner/Admin
   - `DELETE /fcb/group/{id}` — Gruppe auflösen (nur Owner)
   - `POST /fcb/group/{id}/leave` — Gruppe verlassen (Owner muss vorher neuen Owner benennen)
   - `POST /fcb/group/{id}/transfer-ownership` — Body: `{ userId }` — Ownership übertragen

6. **Broadcasting:**
   - Event `GroupRoleChanged`: `{ conversationId, userId, oldRole, newRole, changedBy }`
   - Event `GroupSettingsChanged`: `{ conversationId, settings, changedBy }`
   - System-Nachrichten im Chat: "{Name} hat {Name} zum Admin ernannt", "{Name} hat den Ankündigungs-Modus aktiviert"

7. **SerializesData erweitern:**
   - `fetchConversations()`: Neues Feld `myRole: 'owner' | 'admin' | 'member'` pro Gruppe
   - `fetchGroupMembers()`: Neues Feld `role` pro Mitglied, sortiert nach Rolle (Owner → Admin → Member)

8. **Alpine Store erweitern:**
   - Neue Property `myRoles: {}` — Map `convId → role`
   - Methode `canISend(convId): bool` — prüft lokale Rolle + Conversation-Settings
   - Methode `amIAdmin(convId): bool`
   - Methode `changeRole(convId, userId, role)` — POST + lokales Update
   - Methode `updateGroupSettings(convId, settings)` — PATCH
   - Echo-Listener für Role/Settings-Changes

9. **UI — Mitglieder-Panel erweitern:**
   - In `slideover-group-form.blade.php` / neuem `slideover-members.blade.php`:
   - Mitglieder-Liste gruppiert nach Rolle mit farbigen Badges:
     - Owner: Kronen-Icon, Gold-Badge
     - Admin: Schild-Icon, Primary-Badge
     - Member: kein Badge
   - Long-Press / Rechtsklick auf Mitglied: Kontext-Menü
     - "Zum Admin machen" / "Admin-Rechte entziehen" (nur Owner)
     - "Entfernen" (Owner/Admin, nicht sich selbst, nicht den Owner)
     - "Nachricht senden" (öffnet Direktchat)

10. **UI — Announcement-Modus:**
    - Wenn `only_admins_send` aktiv und User ist Member:
      - Chat-Input deaktiviert, Placeholder: "Nur Admins können Nachrichten senden"
      - Grauer Hintergrund auf Input-Bereich
    - Info-Banner oben: "Dies ist ein Ankündigungs-Kanal"

11. **UI — Gruppen-Einstellungen:**
    - Neuer Abschnitt in `slideover-group-form.blade.php`:
    - Toggle-Switches für die Permissions
    - Nur sichtbar für Owner/Admin

---
