# 02: Reference data and public open calls

**What to build:** The platform's reference data exists and is visible to the public. A visitor opens an "Open calls" page and sees every open call with its funding program and deadline. A closed call disappears from it the day after its deadline, and a call with no deadline is always listed.

**Blocked by:** 01

**Status:** ready-for-agent

- [x] The schema has regions, wilayas, institutions (each with its own region and its own wilaya, a validation mode, coordinates and a logo), countries (with a continent and centre coordinates), funding programs (with a budget rule: no budget or estimate), calls, project types and failure causes (with flags for abandonment, non-submission and refusal, and an "Other" entry)
- [x] All of these tables have logical deletion columns
- [x] The seed data has meaningful rows for each table: real Algerian institutions spread across at least three regions, real programs (Erasmus+ KA171/ICM, Erasmus Mundus, PHC Tassili, PRFU, Horizon Europe), a mix of open, closed and no-deadline calls, and the six failure causes from the brief plus "Other"
- [x] The public "Open calls" page lists only open calls, worked out from the clock, sorted by nearest deadline, and never shows logically deleted calls
- [x] Tests set the fake clock either side of a deadline and check that the call appears, then disappears

## Comments

Implemented on branch `ticket-02-reference-data`. Notes for later tickets:

- **03 (accounts):** `created_by` and `deleted_by` on the reference tables are plain `INT UNSIGNED NULL` columns with no foreign key yet; add the FKs to the account table when it exists. `institution` has no `manager_id` yet: decide there whether the single manager is `institution.manager_id UNIQUE` or a rule on the account. The seeded `user`/`manager` should belong to ESI (institution 1, validation mode `manager`).
- `call` is a reserved word in MySQL: always backtick it.
- A call's deadline is a `DATE`; open means `deadline IS NULL OR deadline >= today`, where today comes from the clock (`Call::openOn()`). `app/bootstrap.php` now sets `Africa/Algiers`, since XAMPP's php.ini says Europe/Berlin.
- Calls of a logically deleted program are hidden too.
- Seed: only the 14 wilayas used are seeded (21 should add the rest through the admin or the seed), and no logo files exist yet (`logo_path` is NULL).
- The page intro is the `open_calls_intro` setting.
