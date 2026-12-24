# TDW National Project Tracking

A national platform where Algerian university staff declare where their cooperation and research projects stand, so the Ministry of Higher Education can supervise them and understand why they succeed or fail. It records declarations. It is neither a project-management tool nor a submission portal.

## Language

### People and roles

**Holder**:
The person who carries an intention or a project and is the only one who declares its progress. Each project has exactly one holder.
_Avoid_: Porteur (in code), owner, applicant, member, user (when the person is meant)

**Manager**:
The single person responsible for one institution on the platform. Approves its new holders and stands in for holders who stay silent.
_Avoid_: Gestionnaire (in code), institution admin, supervisor

**Ministry user**:
A read-only consumer of national data.
_Avoid_: Ministry admin, decision-maker

**Admin**:
The account handed to the ministry's platform engineer. Maintains reference data and accounts, but can only delete logically.
_Avoid_: Administrator (as a synonym for superadmin)

**Superadmin**:
The developers' own account, above the admin. The only role that can read the audit log and restore deleted records.
_Avoid_: Root, developer account

**Account**:
A login on the platform, with one role and one account status.
_Avoid_: User (as a domain concept), profile

**Evaluator**:
The funder's reviewer of a submitted project. Exists only through the feedback the holder records, and never has an account.
_Avoid_: Reviewer, jury

### Work being tracked

**Intention**:
An idea a holder has but doesn't yet know how to turn into an application. Mainly a signal that help may be needed.
_Avoid_: Idea, pre-project, draft

**Project**:
A piece of work a holder intends to submit, or has submitted, to a funder. It may or may not come from an intention.
_Avoid_: Application, candidature, submission (for the whole project)

**Project state**:
Where a project stands: draft, preparation, submitted, evaluation, accepted or refused.
_Avoid_: Phase, step, status (in prose)

**Declaration**:
A holder's statement that a project has reached a state, dated with the day it actually happened.
_Avoid_: Update, transition (in prose)

**Submission**:
The act, done outside the platform, of sending a project to a funder. The platform only records its declaration.
_Avoid_: Upload, filing

**Cancelled declaration**:
A submission declaration withdrawn by the holder because it was made by mistake, with a stated reason.
_Avoid_: Withdrawal, rollback, undo

**Decision**:
The funder's final verdict on a submitted project: accepted or refused.
_Avoid_: Outcome, result, verdict

**Evaluator feedback**:
A comment or recommendation from an evaluator, recorded as text by the holder.
_Avoid_: Review, remarks

**Help request**:
A holder's request for support on an intention or project, which anyone outside the platform may answer.
_Avoid_: Support ticket, accompaniment request

**Help need**:
The kind of support a help request asks for, such as finding partners, writing the application, budget or finding a call.
_Avoid_: Help type, need category

### Failure

**Failure cause**:
A reason from a shared, admin-maintained list explaining why an intention was abandoned, a project was never submitted, or a project was refused.
_Avoid_: Rejection reason, motive, failure reason

**Primary cause**:
The one failure cause marked as the main reason when several apply.
_Avoid_: Main reason, top cause

**Abandoned intention**:
An intention the holder declared they will not pursue, explained by failure causes. It is a statement about the idea, independent of whether it is archived.
_Avoid_: Dropped intention, failed intention, archived intention (as a synonym)

**Unrealised intention**:
An intention that never became a submitted project: abandoned, archived without explanation, or simply left open.
_Avoid_: Dead intention

**Never-submitted project**:
A project that was archived, or is still sitting, in draft or preparation.
_Avoid_: Failed draft, abandoned project

### Keeping records

**Archived**:
An intention or project set aside by the holder or manager so it no longer appears by default, while still counting in every statistic. The only way either one leaves the lists. Archiving says nothing about why. For an intention, that is what abandoning is for.
_Avoid_: Deleted, closed, hidden, abandoned (as a synonym)

**Logically deleted**:
Hidden from everyone but the superadmin, and excluded from statistics. Applies only to reference data, accounts, partners and documents, never to projects.
_Avoid_: Soft-deleted (in prose), removed, trashed

**Deactivated**:
An institution no longer offered to new holders, while its accounts, projects and statistics stay as they are. The way out when it can't be logically deleted.
_Avoid_: Disabled, suspended (that word belongs to accounts), archived

**Merge**:
Joining two records of the same call, or of the same partner: the projects (and, for a call, the intentions) of the duplicate move to the one that is kept, and the duplicate is logically deleted.
_Avoid_: Deduplication, fusion (in code), replace

**Audit log**:
The superadmin-only record of every change and security event, with who did it and when.
_Avoid_: History (that word belongs to project history), activity log

**Trash**:
Where the superadmin finds the logically deleted records of each table, and restores them.
_Avoid_: Recycle bin, archive

**Correction**:
A change of a project's state, dates or refusal causes by the superadmin, with a reason, after a mistake that neither the holder nor the manager can undo. It ignores the usual order of the states.
_Avoid_: Edit, cancelled declaration (the holder's own way back from "submitted")

**Project history**:
The dated sequence of a project's declarations, cancelled declarations, archivings and corrections, shown to its holder.
_Avoid_: Audit log, timeline (in code)

### Funding

**Funding program**:
A funder's scheme that projects are funded under, such as Erasmus+ KA171 or PHC Tassili. It decides whether a budget estimate is asked for.
_Avoid_: Programme, scheme, funder

**Call**:
One round of a funding program, with a deadline, that projects are submitted to.
_Avoid_: Appel (in code), tender, campaign

**Open call**:
A call whose deadline hasn't passed, or which has no deadline.
_Avoid_: Active call, current call

**Closed call**:
A call whose deadline has passed.
_Avoid_: Expired call, past call

**Unlisted call**:
A call a holder couldn't find in the list, given as free text on the project until the admin links it to a real call.
_Avoid_: Other call (in prose), custom call, unknown call

**Budget estimate**:
An approximate amount the holder expects to ask for. Only requested when the funding program doesn't fix the amounts itself.
_Avoid_: Budget (alone), funding amount

**ICM**:
International Credit Mobility (Erasmus+ KA171): exchanges funded by fixed unit costs, so no budget estimate is asked for.
_Avoid_: Mobility (as a synonym)

### Classification

**Scope**:
Whether a project is national or international.
_Avoid_: Type (for this dimension), level

**Project type**:
The nature of a project, such as research, cooperation, mobility or training. Independent of scope.
_Avoid_: Category, kind, nature

### Places and organisations

**Institution**:
An Algerian higher-education establishment that holders belong to and projects are counted under.
_Avoid_: Établissement (in code), university (as a synonym), school

**Region**:
The administrative grouping an institution belongs to, such as Centre, East or West, independent of its wilaya.
_Avoid_: Zone, area

**Wilaya**:
The province where an institution is located. Used for its address only, never for grouping.
_Avoid_: Province, region

**Partner**:
An outside organisation, usually foreign, that collaborates on projects. Recorded once and shared across all projects.
_Avoid_: Collaborator, partner institution (ambiguous with institution)

**Coordinator**:
The partner leading a project, as opposed to a regular partner on it.
_Avoid_: Lead partner

**Collaboration**:
A partner taking part in a project, counted per country, continent or partner in the statistics.
_Avoid_: Partnership, link

### Supervision

**Needs follow-up**:
A project that has gone quiet long enough that its manager should contact the holder.
_Avoid_: Stale project, late project, inactive project

**Conversion rate**:
The share of intentions whose project reached submission.
_Avoid_: Transformation rate (in code), success rate

**Acceptance rate**:
The share of decided projects that were accepted.
_Avoid_: Success rate

**Pending**:
A project that is submitted or in evaluation, waiting for a decision.
_Avoid_: In progress, waiting

**Event year**:
The year in which a declaration or decision happened. Each statistic is counted in its own event's year.
_Avoid_: Project year, academic year
