# 25: Demo seed data

**What to build:** A believable data set for the final demo. Importing the seed file gives a platform where every chart, the failure analysis and the map tell a coherent story about Algerian institutions collaborating with partners around the world.

**Blocked by:** 14, 18, 20, 22, 23, 24

**Status:** ready-for-agent

- [x] At least 3 meaningful rows in every table, with no placeholder text
- [x] Several holders across at least three institutions in different regions, each with intentions and projects
- [x] Projects in every state (draft, preparation, submitted, evaluation, accepted, refused), including archived ones, cancelled declarations, abandoned intentions and intentions archived without a reason
- [x] Refusals and non-submissions with varied failure causes and evaluator feedback, so the rankings are meaningful
- [x] Partners on at least four continents, including several in one country (for example Sweden) to show the map's drill-down example
- [x] Event dates spread over at least three years, so the yearly charts have a trend
- [x] Help requests in every status, and audit log rows created by actually running the actions rather than written by hand, where practical
- [x] The seed imports cleanly into an empty `TDW` database through phpMyAdmin, and the full test suite still passes
- [x] A checklist in the README walks through the demo scenario with the seeded accounts

## Comments

Implemented on branch `ticket-25-demo-seed-data`.

- `sql/seed.sql` has two parts. The reference data and the first five accounts are written by hand; everything after the `-- DEMO DATA` line is written by `tests/demo/build.php`, which plays `tests/demo/story.php` through the application with the clock set to each event's day. History and audit rows therefore come from real actions.
- The tests' baseline stops at that line, so they still start without any project. Only `SeedDataTest` loads the demo data, inside its transaction.
- The first accounts now date from January 2024, so that three years of declarations make sense. The four audit rows written by hand are gone.
- The superadmin's actions are played without a login, since the password is private: the audit log has no login entry for that account.
- The files of the demo documents are committed in `storage/uploads/projects/` (`git add -f`); `.gitattributes` keeps their bytes unchanged.
- Imported through phpMyAdmin into an empty MariaDB server, without errors.
- Dates on the pages of projects, intentions and help requests are now written `d/m/Y` with the new `DateView`; a test in `SeedDataTest` refuses the database format on those pages.
