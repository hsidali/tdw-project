# 25: Demo seed data

**What to build:** A believable data set for the final demo. Importing the seed file gives a platform where every chart, the failure analysis and the map tell a coherent story about Algerian institutions collaborating with partners around the world.

**Blocked by:** 14, 18, 20, 22, 23, 24

**Status:** ready-for-agent

- [ ] At least 3 meaningful rows in every table, with no placeholder text
- [ ] Several holders across at least three institutions in different regions, each with intentions and projects
- [ ] Projects in every state (draft, preparation, submitted, evaluation, accepted, refused), including archived ones, cancelled declarations, abandoned intentions and intentions archived without a reason
- [ ] Refusals and non-submissions with varied failure causes and evaluator feedback, so the rankings are meaningful
- [ ] Partners on at least four continents, including several in one country (for example Sweden) to show the map's drill-down example
- [ ] Event dates spread over at least three years, so the yearly charts have a trend
- [ ] Help requests in every status, and audit log rows created by actually running the actions rather than written by hand, where practical
- [ ] The seed imports cleanly into an empty `TDW` database through phpMyAdmin, and the full test suite still passes
- [ ] A checklist in the README walks through the demo scenario with the seeded accounts
