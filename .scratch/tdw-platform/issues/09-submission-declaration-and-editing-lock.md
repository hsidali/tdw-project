# 09: Submission declaration and editing lock

**What to build:** A holder declares that their project was submitted to the funder (or creates a project directly at "submitted"), after a confirmation dialog. From then on the project's core content is frozen. If the declaration was a mistake, the holder can cancel it while the project is still "submitted".

**Blocked by:** 08

**Status:** ready-for-agent

- [ ] "Declare submitted" opens a confirmation dialog warning that the project will no longer be editable, and requires a funding program on the project
- [ ] A project can also be created directly at `submitted` (with a program), producing the same history row
- [ ] Declaring a submission fills in the submission-date cache column from the declared event date
- [ ] After submission, the title, scope, type, program, call, budget and the core fields stay read-only (the server refuses changes, not only the form). Partners and submitted documents are locked once tickets 11 and 12 exist
- [ ] Moving from submitted to evaluation works as a declaration
- [ ] Cancelling a declaration is allowed only while the project is `submitted`. It requires a reason, sends the project back to `preparation`, clears the submission date and writes a "cancelled declaration" history row, so it stays visible
- [ ] Every action is audit-logged
- [ ] Tests cover the program being required, the lock (a refused edit after submission), creating directly at submitted, cancelling a declaration with and without a reason, and refusal to cancel once in evaluation
