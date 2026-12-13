# 06: Intentions

**What to build:** A holder declares an intention with just a title and a short description of the idea (optionally a type, program or call), sees their own intentions, and can abandon one by explaining it with failure causes, or archive one. Each of these events appears in the intention's project history.

**Blocked by:** 02, 03

**Status:** done

- [x] The schema has intentions (status: open, converted, abandoned; an archive flag), the project history table (which serves both intentions and projects, with exactly one of the two set) and the intention failure causes (several per intention, exactly one primary, free text for "Other")
- [x] A holder can create an intention with a title and an idea; type, scope, program and call are optional
- [x] "My intentions" lists only the holder's own intentions, with archived ones hidden unless a toggle is ticked
- [x] Abandoning requires at least one failure cause valid for abandonment, with exactly one primary. It sets the status to `abandoned` and adds a history row
- [x] Archiving is independent of abandoning, needs no cause, and adds a history row. An archived intention still counts in every statistic
- [x] Every write is audit-logged
- [x] Tests cover creation, privacy between holders, abandoning without a cause being refused, archiving without a cause being accepted, and the history rows
