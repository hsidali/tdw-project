# 23: Superadmin: audit log, Trash and corrections

**What to build:** The superadmin, and only the superadmin, reads the audit log with filters, restores logically deleted records from a Trash page per table, and corrects a project's history when someone made a mistake nobody else can undo.

**Blocked by:** 21, 08

**Status:** ready-for-agent

- [x] The audit log page is filterable by account, action, record type and ID, and date range, paginated, and shows old and new values side by side
- [x] A Trash page per table lists logically deleted records with who deleted them and when, and a Restore button
- [x] A correction tool lets the superadmin change a project's state, with a required reason. It writes a "correction" history row through the lifecycle module (bypassing its usual move rules) and is audit-logged
- [x] The admin, managers, ministry users and holders get 403 on every one of these routes, and the pages never appear in their menus
- [x] The superadmin's own actions are audit-logged
- [x] Tests cover access refusal for every other role, restoring a record (it reappears in lists), the filters, and a correction producing both a history row and an audit log row
