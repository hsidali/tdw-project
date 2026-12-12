# 14: Manager stand-in and "Needs follow-up"

**What to build:** A manager works on behalf of silent holders: they open any intention or project of their own institution and can do everything the holder can (edit, declare, record the decision, archive), and they can unarchive. A "Needs follow-up" list tells them which projects have gone quiet. Managers can also create calls.

**Blocked by:** 10

**Status:** ready-for-agent

- [ ] The access policy lets the manager act on any intention or project of their institution, and never on another institution's
- [ ] History and audit log rows record the manager as the person who acted
- [ ] The manager (as well as the admin and superadmin) can unarchive; a holder cannot
- [ ] The "Needs follow-up" list shows the institution's projects that have had no update for longer than the draft/preparation threshold, whose call deadline has passed without submission, or that have been submitted or in evaluation without a decision for longer than the decision threshold. The thresholds are read from a settings table (seeded with 60 days and 6 months)
- [ ] The list is computed by a query, not stored, and uses the clock
- [ ] The manager can create a call (program, title, year, opening date, deadline or none); calls are national, record who created them, and are audit-logged
- [ ] Tests cover the manager acting on their own institution's project, refusal on another's, each follow-up rule (using the fake clock), and call creation
