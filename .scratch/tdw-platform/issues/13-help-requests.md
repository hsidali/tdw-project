# 13: Help requests

**What to build:** A holder asks for help on an intention or a project by choosing the help need and writing a message, and follows its status. The holder's manager sees the institution's help requests and marks them contacted or closed, with an optional note on who helped.

**Blocked by:** 06, 07

**Status:** ready-for-agent

- [ ] The schema has help requests (exactly one of an intention or a project, who asked, help need: finding partners, writing the application, budget, finding a call or other; message; status: open, contacted, closed; optional handler note; created and closed dates)
- [ ] A holder can create a help request on their own intention or project, and sees its status on the intention or project page
- [ ] The manager sees their institution's help requests, filtered by status, and can move them forward with an optional note
- [ ] A help request can't point at both an intention and a project, or at neither
- [ ] Every write is audit-logged
- [ ] Tests cover creation on each kind of parent, the exactly-one-parent rule, status changes by the manager, and a manager being refused another institution's requests
