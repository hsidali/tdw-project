# 08: Project declarations and history

**What to build:** A holder moves their project forward through its states by making declarations, each dated with the day it actually happened, and sees the project history as a timeline. This ticket introduces the project lifecycle module: from now on it is the only code allowed to change a project's state.

**Blocked by:** 07

**Status:** ready-for-agent

- [ ] Forward declarations among draft → preparation → submitted → evaluation work and may skip states (for example draft → submitted), as long as the order is respected. Submission itself is finished in ticket 09, so this ticket can stub the "submitted" target behind ticket 09's rules or leave it disabled until then
- [ ] The only backward move is preparation → draft; any other backward move is refused
- [ ] Each declaration takes an event date (today by default, refused if in the future) and an optional comment, and writes a history row with the declared date, the time it was entered, and who made it
- [ ] The project page shows a timeline of the history rows in order
- [ ] Controllers never change the state field directly; every change goes through the lifecycle module
- [ ] Every declaration is audit-logged
- [ ] Tests cover each allowed and refused move, future dates being refused, and the history rows
