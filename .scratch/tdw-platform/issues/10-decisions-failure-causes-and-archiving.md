# 10: Decisions, failure causes and archiving

**What to build:** A holder records the funder's decision on a submitted or evaluated project through a "Record decision" button: accepted or refused, the decision date, failure causes when refused, a comment, and any number of evaluator comments and recommendations. Holders can also archive or unarchive projects at any stage; archiving a never-submitted project requires failure causes.

**Blocked by:** 09

**Status:** ready-for-agent

- [ ] The schema has project failure causes (with a context: refusal or non-submission, exactly one primary, free text for "Other") and evaluator feedback (comment or recommendation, text, date received, who recorded it)
- [ ] "Record decision" appears only on `submitted` or `evaluation` projects. It sets the state to `accepted` or `refused`, fills in the decision date and comment, and writes a history row
- [ ] A refusal requires at least one cause valid for refusal, with exactly one primary; an acceptance takes no causes
- [ ] Evaluator feedback can be added in the same form and afterwards, several rows per project
- [ ] Archiving is open to the holder at any stage. For a project in draft or preparation it requires at least one non-submission cause; for any other state no cause is needed. Archiving and unarchiving write history rows
- [ ] An archived project still counts in every statistic
- [ ] Every action is audit-logged
- [ ] Tests cover refusal without a cause being refused, a primary cause being required, decisions refused from draft, archiving rules in each state, and the feedback rows
