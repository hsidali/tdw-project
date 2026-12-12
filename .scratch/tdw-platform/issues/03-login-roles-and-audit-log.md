# 03: Login, roles and the audit log

**What to build:** Every role can log in and sees a menu suited to its role. The required accounts exist. From now on, every security event is written to the audit log through one central recorder that every later ticket uses for its writes.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] The schema has accounts (a role among holder, manager, ministry, admin and superadmin, an account status, an institution for holders and managers, and logical deletion columns) and the audit log (who, role, action, record type and ID, old and new values, IP address, time)
- [ ] The seed has `admin/admin` (admin), `user/user` (a holder), `manager/manager` (the manager of user's institution), `ministry/ministry` (ministry user), and a superadmin whose credentials are documented privately and not in the README
- [ ] Logging in with valid credentials on an active account works, and the session ID is regenerated. Logging out ends the session
- [ ] Wrong credentials, or an account that isn't active, are refused with a message that doesn't reveal which part was wrong (a rejected account shows its rejection reason)
- [ ] Logins, failed logins and logouts are written to the audit log
- [ ] One access policy answers "can this account do this action on this record?". Controllers ask it and never compare roles themselves
- [ ] The menu changes with the role (holder, manager, ministry, admin, superadmin)
- [ ] Profile page: an account can change its name, phone and password (the current password is required), and the change is audit-logged
- [ ] Tests cover logging in for each seeded role, refused logins, the audit log entries, and a holder being refused an admin-only route
