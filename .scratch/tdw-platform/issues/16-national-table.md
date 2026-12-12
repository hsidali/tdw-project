# 16: National table

**What to build:** Ministry users (and the admin and superadmin) see a national table of projects; a manager sees the same table limited to their institution. Users can search by title, institution, holder or program; combine filters for project type, scope, state, period, region, institution, program and decision; and choose which date the period filter uses. Projects from open calls come first, and older closed calls appear only on request. Each row opens the project page.

**Blocked by:** 10, 15

**Status:** ready-for-agent

- [ ] One table component takes a scope (national, or one institution); the manager's scope can't be widened by changing the request
- [ ] Search and every filter work alone and combined, through Ajax, with pagination
- [ ] The period filter chooses its date: created, submitted or decided
- [ ] Default order: projects of open calls first, then those of the current year; projects of calls closed in earlier years appear only when "show previous years' closed calls" is ticked. Projects without a call are treated as current if their event year is the current year
- [ ] Archived projects are included only when a toggle is ticked; logically deleted reference data is never offered as a filter value
- [ ] The table component is generic (columns and rows passed in), so it can be reused by other lists
- [ ] Tests cover each filter, combined filters, the ordering rule with the fake clock, the closed-calls toggle, the archived toggle, and a manager's scope being enforced
