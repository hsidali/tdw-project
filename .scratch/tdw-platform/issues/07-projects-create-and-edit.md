# 07: Projects: create and edit

**What to build:** A holder records a project at draft or preparation with only the minimum fields, classifies it by scope and project type, links it to a funding program and optionally a call (or types the name of an unlisted call), and enters a budget estimate only when the program asks for one. They can convert an intention into a project, and edit the project freely while it is in draft or preparation.

**Blocked by:** 06

**Status:** ready-for-agent

- [ ] The schema has projects (holder, institution copied from the holder at creation, title, summary, scope, project type, optional program, optional call, other call name, state, budget estimate and currency, planned start and end dates, team note, cache columns for the submission and decision dates, archive columns)
- [ ] Creation needs only a title, scope and project type, and the project can start at `draft` or `preparation`. Creation adds a history row
- [ ] Choosing a program shows or hides the budget block through Ajax, according to the program's budget rule. A budget estimate sent for a "no budget" program is ignored or refused
- [ ] If a call is chosen, its program must match the project's program
- [ ] Converting an intention creates a project linked to it, pre-filled from the intention, and sets the intention to `converted`. An intention can be converted only once
- [ ] "My projects" lists only the holder's own projects, with an archived toggle
- [ ] Every write is audit-logged
- [ ] Tests cover minimal creation, budget handling for both program rules, refusal when the call and program don't match, conversion (including a second conversion being refused), and privacy between holders
