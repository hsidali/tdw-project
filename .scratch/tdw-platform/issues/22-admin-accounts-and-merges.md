# 22: Admin: accounts and merges

**What to build:** The admin creates manager and ministry accounts and assigns each institution its single manager, manages every account, merges duplicate calls and duplicate partners, and reviews the "Other" entries (unlisted call names, "Other" failure causes) to turn repeated ones into real reference entries.

**Blocked by:** 21, 05, 11

**Status:** ready-for-agent

- [ ] The admin can create manager and ministry accounts. Assigning a manager to an institution that already has one is refused until the current one is replaced
- [ ] The admin can list, filter, activate, suspend and logically delete any account (except the superadmin, which the admin never sees)
- [ ] Merging two calls moves every project to the call that is kept and logically deletes the other; merging two partners does the same for project–partner links, without creating duplicate links
- [ ] An "Other" review screen groups the free-text call names and "Other" cause texts by frequency, and lets the admin create a reference entry and relink the matching records
- [ ] Every action is audit-logged
- [ ] Tests cover the one-manager-per-institution rule, both merges (including a project linked to both partners), the superadmin being invisible to the admin, and the "Other" relinking
