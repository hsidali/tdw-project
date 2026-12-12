# 03: Login, roles and the audit log

**What to build:** Every role can log in and sees a menu suited to its role. The required accounts exist. From now on, every security event is written to the audit log through one central recorder that every later ticket uses for its writes.

**Blocked by:** 01

**Status:** ready-for-agent

- [x] The schema has accounts (a role among holder, manager, ministry, admin and superadmin, an account status, an institution for holders and managers, and logical deletion columns) and the audit log (who, role, action, record type and ID, old and new values, IP address, time)
- [x] The seed has `admin/admin` (admin), `user/user` (a holder), `manager/manager` (the manager of user's institution), `ministry/ministry` (ministry user), and a superadmin whose credentials are documented privately and not in the README
- [x] Logging in with valid credentials on an active account works, and the session ID is regenerated. Logging out ends the session
- [x] Wrong credentials, or an account that isn't active, are refused with a message that doesn't reveal which part was wrong (a rejected account shows its rejection reason)
- [x] Logins, failed logins and logouts are written to the audit log
- [x] One access policy answers "can this account do this action on this record?". Controllers ask it and never compare roles themselves
- [x] The menu changes with the role (holder, manager, ministry, admin, superadmin)
- [x] Profile page: an account can change its name, phone and password (the current password is required), and the change is audit-logged
- [x] Tests cover logging in for each seeded role, refused logins, the audit log entries, and a holder being refused an admin-only route

## Comments

Implemented on branch `ticket-03-login-roles-audit-log`. Choices and hand-offs for later tickets:

- **Table name:** accounts live in `account` (CONTEXT.md avoids "user"). The FKs `created_by`/`deleted_by` of the reference tables point to it (added at the end of `sql/schema.sql`).
- **Superadmin:** username and password are in `docs/superadmin.local.md` (gitignored, `*.local.md`); only the hash is in the seed. Its login test sets a temporary password inside the test transaction.
- **Access policy:** `App\Core\AccessPolicy::allows($account, $ability, $record)`. Each route names an ability, the menu entries too (`MenuView::ENTRIES`), and controllers use `$this->can()` / `$this->forbidden()`. Unknown abilities are refused. `audit.read` is declared for ticket 23.
- **Menu by role:** each entry is shown only if the policy grants its ability, and the menu shows the role's name. Today only Administration differs (admin, superadmin); every later ticket adds its page to `MenuView::ENTRIES` with its ability, which is what makes the five menus diverge.
- **Audit recorder:** `App\Models\AuditLog::record($action, $entityType, $entityId, $old, $new)`, obtained with `$this->auditLog()` and passed to the model that writes (see `Account::updateProfile`). `Model::transaction()` joins an open transaction, so a write and its audit entry commit together (and tests can roll back).
- **No `user_agent` column** in `audit_log`: the ticket lists who, role, action, record, old/new values, IP and time only.
- **05 (suspension):** the session keeps the account's role and institution from login; nothing re-reads the account on later requests. A suspended or deleted account keeps its open session until logout. Ticket 05 should re-check the account's status on each request (or end its sessions) if that matters.
- **04 (sign-up):** `Account::validateProfile` holds the 8-character password rule; reuse it (or move it to the shared validation helper) for sign-up.
