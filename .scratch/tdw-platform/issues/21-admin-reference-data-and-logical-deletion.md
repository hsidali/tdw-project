# 21: Admin: reference data and logical deletion

**What to build:** The admin manages every reference table (regions, wilayas, institutions, countries, funding programs with their budget rule, calls, project types, failure causes, settings) through screens built from one shared table and form pattern. "Delete" is always logical, and it is refused while active projects still use the record.

**Blocked by:** 02, 03

**Status:** ready-for-agent

- [x] Create, edit and list screens for each reference table, built from shared components rather than copied code
- [x] Logical delete hides the record from every list, form and statistic, and is refused when active projects or intentions reference it (the screen offers "deactivate" instead, where the table supports it)
- [x] The admin never sees logically deleted records
- [x] Institution logos and partner logos upload through the same checked storage as documents
- [x] Follow-up thresholds can be changed in settings
- [x] Every write is audit-logged with old and new values
- [x] Tests cover create, edit and delete for one representative table, refusal of a delete while the record is in use, deleted records disappearing from public and holder screens, and audit log rows
