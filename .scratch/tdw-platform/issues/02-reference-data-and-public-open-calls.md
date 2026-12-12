# 02: Reference data and public open calls

**What to build:** The platform's reference data exists and is visible to the public. A visitor opens an "Open calls" page and sees every open call with its funding program and deadline. A closed call disappears from it the day after its deadline, and a call with no deadline is always listed.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] The schema has regions, wilayas, institutions (each with its own region and its own wilaya, a validation mode, coordinates and a logo), countries (with a continent and centre coordinates), funding programs (with a budget rule: no budget or estimate), calls, project types and failure causes (with flags for abandonment, non-submission and refusal, and an "Other" entry)
- [ ] All of these tables have logical deletion columns
- [ ] The seed data has meaningful rows for each table: real Algerian institutions spread across at least three regions, real programs (Erasmus+ KA171/ICM, Erasmus Mundus, PHC Tassili, PRFU, Horizon Europe), a mix of open, closed and no-deadline calls, and the six failure causes from the brief plus "Other"
- [ ] The public "Open calls" page lists only open calls, worked out from the clock, sorted by nearest deadline, and never shows logically deleted calls
- [ ] Tests set the fake clock either side of a deadline and check that the call appears, then disappears
