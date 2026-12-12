# Spec: National platform for tracking university cooperation and research projects

Status: ready-for-agent

Source documents: the teacher's PDF brief (Projet TDW-2CSSIL 2026/2027), the meeting notes with the teacher, and `docs/design-decisions.md` (decisions D1–D63, referenced below as Dxx). Where the meeting notes and the PDF conflict, the notes win.

## Problem Statement

The Ministry of Higher Education cannot see what happens to university projects (research, international cooperation, mobility, training) between the moment someone has an idea and the moment a funder accepts or refuses it. Ideas die without anyone knowing why. Drafts are never submitted. Refusals are never analysed. Collaborations with foreign partners are scattered across institutions. Nobody can answer simple questions such as "how many projects were submitted this year?", "why do projects fail?", or "which countries do we collaborate with most?".

Holders (porteurs) have no single place to record where their project stands or to ask for help when they have an idea but don't know how to build an application. Institution managers can't follow their institution's activity. The ministry has no consolidated data to base decisions on.

The platform must **not** become a project-management or submission tool. Submission happens elsewhere, on funders' portals. The platform only **records declarations** and turns them into national statistics.

## Solution

A PHP MVC web application on XAMPP and MySQL (database `TDW`, collation `utf8mb4_bin`), with jQuery and Ajax, Chart.js for charts and Leaflet with OpenStreetMap for the map. It has five roles:

- **Holders** sign up publicly, confirm their email, and record **intentions** ("I have an idea and need help") and **projects** ("I have a project"). They declare each stage of a project themselves (draft, preparation, submitted, evaluation, decision), record the funder's decision, the failure causes and the evaluator feedback, attach partners and optional documents, and archive whenever they want. Nothing is ever deleted.
- **Managers** (one per institution) approve new accounts if their institution requires it, fill in information when holders go silent, follow help requests, create calls, and see their institution's table and dashboard.
- **The ministry** consults everything, read-only: a national table with search and combined filters, a dashboard, failure analysis, partner analysis, and an interactive world map of collaborations.
- **The admin** (the account given to the ministry's engineer) maintains reference data and users, and can only delete logically.
- **The superadmin** (the developers) also sees the audit log of every write action and can restore anything logically deleted.

Anonymous visitors see a public site with key national figures, the list of open calls, and an explanation of how the platform works.

## User Stories

### Public visitor
1. As a visitor, I want to see the list of currently open calls with their program and deadline, so that I know what I can apply to.
2. As a visitor, I want to see a few key national figures (projects submitted and accepted this year, number of partner countries), so that I understand what the platform tracks.
3. As a visitor, I want a "how it works" page explaining the difference between an intention and a project, so that I know which one to declare.
4. As a visitor, I want the public pages to never show an individual project or holder, so that private data stays private.
5. As a visitor, I want to sign up as a holder by choosing my institution, so that I can start recording my projects.
6. As a visitor signing up, I want clear errors when my username or email is already taken, so that I can fix them immediately.

### Account lifecycle
7. As a new holder, I want to receive a confirmation email with a link, so that I can prove my email address is real.
8. As a new holder, I want the confirmation link to stop working after 24 hours, so that stale links can't be abused.
9. As a new holder who never confirmed, I want my unconfirmed account to be removed after 24 hours, so that I can sign up again with the same email.
10. As a new holder whose institution requires approval, I want to see that my account is waiting for the manager after I confirm my email, so that I know why I can't log in yet.
11. As a new holder whose institution doesn't require approval, I want my account to be active as soon as I confirm my email, so that I can start right away.
12. As a holder whose account was rejected, I want to see the reason when I try to log in, so that I know what to fix.
13. As any user, I want to log in and log out securely, so that my account is protected.
14. As any user, I want repeated failed logins to be recorded, so that suspicious activity can be traced.
15. As any user, I want to edit my profile (name, phone, password), so that my information stays current.

### Intentions and help
16. As a holder, I want to declare an intention with just a title, a short description of my idea and optionally a type, program or call, so that I can signal an idea without filling in a full application.
17. As a holder, I want to ask for help on an intention by choosing the kind of help I need (finding partners, writing the application, budget, finding a call, other) and writing a message, so that someone can contact me.
18. As a holder, I want to ask for help on an existing project too, so that I'm not left alone at a later stage.
19. As a holder, I want to see the status of my help requests (open, contacted, closed), so that I know whether someone is handling them.
20. As a holder, I want to convert an intention into a project, so that my idea's history continues in the project.
21. As a holder, I want to abandon an intention by choosing one or more failure causes (one marked as primary) and an optional note, so that the ministry learns why ideas don't go further.
22. As a holder, I want to archive an intention, so that it no longer clutters my list.

### Projects: creation and editing
23. As a holder, I want to create a project directly at draft, preparation or submitted, so that I can record a project at whatever stage it already is.
24. As a holder, I want to fill in only the minimum fields at creation (title, scope, type) and add the rest later, so that recording a project is quick.
25. As a holder, I want to classify my project by scope (national or international) and by type (research, cooperation, mobility, training…), so that it is counted correctly.
26. As a holder, I want to pick a funding program and optionally a call, so that my project is linked to its funding source.
27. As a holder, I want to type the name of a call that isn't listed ("Other"), so that I'm never blocked by missing reference data.
28. As a holder, I want the budget block to appear only when my program requires an estimate, so that I don't enter amounts that the program already fixes (for example ICM or Erasmus Mundus).
29. As a holder, I want to enter an estimated budget and a currency, so that the ministry has an order of magnitude.
30. As a holder, I want to enter planned start and end dates and a free-text team note, so that the project page is complete.
31. As a holder, I want to search for a partner by name as I type, filtered by country, so that I reuse an existing partner instead of creating a duplicate.
32. As a holder, I want to add a new partner (name, country, city, type) only when none matches, so that the partner list stays clean.
33. As a holder, I want to mark each partner as coordinator or partner, so that roles are clear.
34. As a holder, I want to upload optional documents (PDF, DOCX, XLSX, JPG, PNG, up to 10 MB) with a document type, so that the project page keeps its key files.
35. As a holder, I want to remove a document before submission, so that I can fix a wrong upload.
36. As a holder, I want to edit any field of my project while it is in draft or preparation, so that I can refine it.

### Projects: lifecycle
37. As a holder, I want to move my project forward through draft, preparation, submitted, evaluation and the decision, skipping stages when needed, so that I only report what matters.
38. As a holder, I want to move a project from preparation back to draft, so that I can reflect a step back in my work.
39. As a holder, I want to enter the real date of each event (defaulting to today, never in the future), so that late declarations stay accurate.
40. As a holder declaring a submission, I want a confirmation dialog warning me that the project will become read-only, so that I don't declare it by mistake.
41. As a holder, I want declaring "submitted" to require a funding program, so that every submitted project can be counted by program.
42. As a holder, I want to cancel a submission declared by mistake (only while the project is still "submitted"), with a required reason, so that I can fix an error without help.
43. As a holder, I want the core fields of my project (title, scope, type, program, call, partners, budget, submitted documents) to become read-only once it is submitted, so that the submitted version is preserved.
44. As a holder, I want to declare that my project is under evaluation, so that the pipeline is accurate.
45. As a holder, I want a "Record decision" button on submitted or evaluated projects, so that I can record the result in one place.
46. As a holder recording a refusal, I want to be required to choose at least one failure cause (one primary, "Other" with text allowed), so that refusals can be analysed.
47. As a holder recording a decision, I want to add the decision date, a comment, and any number of evaluator comments and recommendations, so that the feedback is kept.
48. As a holder, I want to add an evaluation report or decision letter after submission, so that the decision documents are attached.
49. As a holder, I want to archive my project at any stage, so that I control my own list.
50. As a holder archiving a project that was never submitted, I want to be required to give at least one failure cause, so that non-submission can be explained.
51. As a holder, I want to see a timeline of every state change, cancellation and archive of my project (who, when, the declared date, the comment), so that I can follow its history.
52. As a holder, I want to list my intentions and projects with archived ones hidden by default, so that my list stays focused.
53. As a holder, I want to only ever see my own intentions and projects, so that other holders' data stays private.

### Manager
54. As a manager, I want to choose whether new holder accounts in my institution need my approval, so that I control who joins.
55. As a manager, I want a list of accounts waiting for approval, where I can approve or reject them with a reason, so that only legitimate holders join.
56. As a manager, I want to suspend a holder account in my institution, so that I can block misuse.
57. As a manager, I want to see and edit my institution's projects and intentions just like the holder, so that I can fill in information when the holder stays silent.
58. As a manager, I want to record a decision on behalf of a holder, so that outcomes are never missing.
59. As a manager, I want to archive and unarchive my institution's projects, so that I can tidy them up.
60. As a manager, I want a "Needs follow-up" list (no update for over 60 days in draft or preparation; the call's deadline passed without submission; submitted or in evaluation for over 6 months without a decision), so that I know whom to contact.
61. As a manager, I want to see my institution's help requests and mark them contacted or closed with a note, so that requests are followed up.
62. As a manager, I want to create calls (program, title, year, opening date, deadline), so that holders find their calls in the list.
63. As a manager, I want to see the national table and the dashboard limited to my institution, so that I can follow its activity.
64. As a manager, I want to never see or edit other institutions' data, so that each institution's data stays separate.

### Ministry (read-only)
65. As a ministry user, I want a national table of all projects with pagination, so that I can browse the country's activity.
66. As a ministry user, I want to search by title, institution, holder or program, so that I can find a project quickly.
67. As a ministry user, I want to filter by type, scope, status, period, region, institution, program and result, and combine filters, so that I can narrow the results.
68. As a ministry user, I want to choose which date the period filter uses (created, submitted, decided), so that each question uses the right date.
69. As a ministry user, I want projects from open calls shown first and old closed calls shown only when I tick a box, so that current activity comes first.
70. As a ministry user, I want to include or exclude archived projects in the table, so that I can see everything when needed.
71. As a ministry user, I want to open a project's detail page with its timeline, partners, documents, failure causes and evaluator feedback, so that I understand its story.
72. As a ministry user, I want a dashboard with the number of intentions, drafts in preparation or never submitted, submitted projects, and accepted, refused and pending projects, so that I see the pipeline at a glance.
73. As a ministry user, I want the conversion rate from intentions to submissions and the acceptance rate of evaluated projects, so that I can measure performance.
74. As a ministry user, I want breakdowns by program, institution, region and year, plus partners by region and by country, so that I can compare.
75. As a ministry user, I want each statistic counted in the year its event happened, so that the yearly figures are accurate.
76. As a ministry user, I want to see the dashboard for the whole country or for one institution, so that I can zoom in.
77. As a ministry user, I want charts (statistic cards, histograms, pie charts, trend lines, a pipeline funnel), so that the data is easy to read.
78. As a ministry user, I want a failure-analysis page ranking the causes of abandonment, non-submission and refusal, so that I know the most frequent reasons.
79. As a ministry user, I want to compare failure causes across programs and institutions, so that I can see where support is needed.
80. As a ministry user, I want to see the help needs that holders have expressed, grouped by kind, so that I can plan support.
81. As a ministry user, I want to read evaluator comments and recommendations in one place, so that I can spot recurring feedback.
82. As a ministry user, I want collaboration counts by country and continent, so that I know where our partners are.
83. As a ministry user, I want the most active partners ranked by number of shared projects, so that I can identify key relationships.
84. As a ministry user, I want to tell apart collaborations that led to submitted or accepted projects, so that I can judge their value.
85. As a ministry user, I want to filter partners by country, program, institution and period, so that I can answer specific questions.
86. As a ministry user, I want a world map with zoom and pan showing the number of partners or projects per continent and per country, so that I can see collaborations geographically.
87. As a ministry user, I want to click a continent to zoom into its countries, then click a country to list its partners, the Algerian institutions involved and the shared projects, so that I can drill down (for example Europe, then Sweden, then Swedish partner universities).
88. As a ministry user, I want each partner or project in the map popup to link to its detail page, so that I can go from the map to the full information.
89. As a ministry user, I want national (Algerian) partners hidden on the map by default but shown on request, so that the map focuses on international work.
90. As a ministry user, I want to never be able to modify anything, so that consulting is safe.

### Admin
91. As an admin, I want to manage institutions (name, acronym, type, region, wilaya, city, coordinates, logo) and assign each institution's single manager, so that the institution list is correct.
92. As an admin, I want to manage regions, wilayas, funding programs (including their budget rule), calls, project types, failure causes and countries, so that all reference data is dynamic.
93. As an admin, I want to create manager and ministry accounts, so that every role is staffed.
94. As an admin, I want to manage all user accounts (activate, suspend, delete logically), so that I can handle any account issue.
95. As an admin, I want "delete" to hide a record without destroying it, and to be refused while active projects still use the record, so that mistakes never lose data.
96. As an admin, I want to merge duplicate calls and duplicate partners, so that the statistics stay clean.
97. As an admin, I want to review "Other" failure causes and "Other" call names, so that I can turn repeated ones into real reference entries.
98. As an admin, I want to change the follow-up thresholds in the settings, so that the "Needs follow-up" list can be tuned.
99. As an admin, I want to unarchive any project, so that I can fix a wrong archive.
100. As an admin, I want to see the same national table, dashboard, analyses and map as the ministry, so that I can support ministry users.

### Superadmin
101. As the superadmin, I want an audit log of every write and security event (who, role, action, record, old and new values, IP address, time), filterable by user, action, record and date, so that I can prove what happened.
102. As the superadmin, I want a Trash page per table listing logically deleted records, with a Restore button, so that I can undo any deletion.
103. As the superadmin, I want to correct a project's status history when someone made a mistake that no one else can undo, so that the data can always be fixed.
104. As the superadmin, I want my own actions (restores, corrections) to be recorded in the audit log too, so that the log is complete.
105. As the superadmin, I want the audit log and the Trash to be invisible to everyone else, including the admin, so that the admin stays a safe, limited account.

### Cross-cutting
106. As any user, I want every list, image and label to come from the database, so that the content is fully dynamic.
107. As any user, I want forms that validate on the server and show clear errors without losing my input, so that I never retype everything.
108. As any user, I want filtering, autocomplete and status changes to happen with Ajax without full page reloads, so that the interface feels quick.
109. As any user, I want the interface to work on a laptop and a phone, so that I can use it anywhere.
110. As any user, I want protection against CSRF, XSS and SQL injection, so that the platform is secure.

## Implementation Decisions

### Architecture
- A strict MVC structure built from classes, including the views. The PDF requires it.
- A single front controller builds a request object from the PHP superglobals and the session, hands it to the application object, and sends back the response object it returns. The application object resolves the route, runs authentication and role checks, calls the controller action, and returns a response (HTML, JSON for Ajax, a redirect, or a file download). **This is the one test seam.**
- The application object receives its dependencies when it is built: the database connection (PDO), the mailer, the clock, the file storage root, and configuration. Production wiring uses MySQL `TDW`, PHPMailer over SMTP, the system clock and the uploads folder. Tests use `TDW_test`, an in-memory fake mailer, a clock that can be set to any time, and a temporary folder.
- Routing uses query-string parameters (controller and action), so no `.htaccess` is needed. The PDF advises against it.
- **Shared building blocks** (the PDF scores reuse):
  - a base Model with soft-delete-aware queries;
  - one central audit-log recorder that every write goes through;
  - a reusable table view that takes columns, rows, pagination and filters;
  - a reusable layout (header, menu by role, footer);
  - one validation helper;
  - one partner-name normaliser.
- Permissions are checked in **one place**: an access policy that answers "can this user perform this action on this record?" from the role, the user's institution and the record's owner. Controllers ask the policy and never hard-code role checks.
- **The project lifecycle is one domain module** (a state machine). It owns the allowed moves (D21–D31): which states a project may be created at, forward moves with skipping, the single backward move (preparation to draft), cancelling a declaration (only from submitted, back to preparation, reason required), the editing lock after submission, required failure causes on refusal and on non-submission archiving, the program required to declare submitted, event dates not in the future, and writing one status-history row per event. Controllers never change `status` directly.
- The national table and the dashboard are each **one component with a scope parameter**: national, or one institution. The ministry, admin and superadmin get the national scope; the manager is locked to their institution.
- Statistics count each event in **the year it happened** (D44): intentions by creation date, submissions by submission date, decisions by decision date. The period filter chooses which date column to use.
- A call's open or closed state is **computed** (deadline passed or not, and no deadline means always open), never stored.
- Charts use **Chart.js** and the map uses **Leaflet + OpenStreetMap**, both approved by the teacher. Both read JSON endpoints that go through the same request handler.
- Emails use **PHPMailer over SMTP** (approved), wrapped in a mailer interface.

### Schema (database `TDW`, every table `utf8mb4_bin`)
24 tables, as listed in `docs/design-decisions.md` §3:
- **Geography:** `country` (with a `continent` ENUM; there is no continent table), `region`, `wilaya`, `institution` (with `region_id` and `wilaya_id` as separate keys, `validation_mode`, and a unique `manager_id`).
- **Accounts:** `user` (a role ENUM and a status ENUM), `email_verification` (the token stored hashed), `audit_log` (append-only, old and new values as JSON), `setting`.
- **Programs:** `funding_program` (with `budget_mode` set to `none` or `estimate`), `call`, `project_type`, `failure_cause` (with `applies_to` flags).
- **Work:**
  - `intention`;
  - `project` (with `intention_id` nullable and unique, an optional `call_id`, `other_call_name`, a status ENUM, the budget estimate, `submitted_at` and `decision_date` as cache columns, and the archive columns);
  - `status_history` (covers intentions and projects, with exactly one of the two filled in);
  - `help_request` (also exactly one of the two);
  - `project_failure_cause` and `intention_failure_cause` (several causes, one primary);
  - `evaluation_feedback`;
  - `project_document`.
- **Partners:** `partner` (unique on normalised name plus country), `project_partner` (with a role).
- **Deletion:** logical deletion columns (`deleted_at`, `deleted_by`) on reference data, users, partners and documents. Projects are archived, never deleted. The only physical delete is the unconfirmed-account cleanup.
- **Rules MySQL can't express** are enforced by the domain modules: exactly one parent on history and help-request rows, a call's program matching the project's program, the lifecycle rules, the required causes, and each user's role matching their account.
- **Install files:** one schema SQL file and one seed SQL file importable through phpMyAdmin. The tests rebuild `TDW_test` from the same schema file.

### Accounts and security
- Holders sign up publicly. Managers and ministry users are created by the admin. Seeded accounts: `admin/admin`, `user/user` (a holder), `manager/manager` (the manager of `user`'s institution), `ministry/ministry`, and a superadmin with private credentials.
- Account status moves `pending_email` → `pending_manager` (only if the institution's `validation_mode` is `manager`) → `active`. The manager can also set `rejected` (with a reason) or `suspended`.
- The email token is 32 random bytes stored as a SHA-256 hash, valid 24 hours and single use.
- The unconfirmed-account cleanup runs at the start of every sign-up request. It is a single indexed delete of `pending_email` accounts older than 24 hours, and the deletion is recorded in the audit log.
- Passwords use `password_hash` and `password_verify`. The session ID is regenerated at login. Every form that changes data carries a CSRF token. All output is escaped. All SQL uses prepared statements.
- Uploads are checked with `finfo`, stored under random names in a folder that can't be reached directly, and served by a download action that checks permissions.

### The audit log
- It records every create, update, status change, archive, unarchive, logical delete, restore, account action, login, failed login and logout. It does not record page views.
- Only the superadmin can read it.

## Testing Decisions

- **One seam: the application's request handler.** A test builds a request (method, route, parameters, uploaded files, the logged-in user), calls the handler, and then checks only what can be observed from outside:
  - the response: status, redirect target, JSON body, or key HTML content;
  - the database afterwards;
  - the emails captured by the fake mailer.

  No test calls models, repositories or private methods directly.
- **What makes a good test here:** it describes a behaviour from a user story, for example "a holder cannot edit a submitted project's title", "refusing without a cause is rejected", or "a manager cannot see another institution's project". It sets up data through seeding helpers or earlier requests, and it would still pass after any internal refactor.
- **Real MySQL.** `TDW_test` is dropped and rebuilt from the schema file at the start of a run, and each test starts from a known baseline (truncate and reseed the minimum, or wrap the test in a transaction that is rolled back). The production `TDW` database is never touched.
- **Fakes only at the edges:** the mailer (to read confirmation links), the clock (for the 24-hour cleanup, follow-up thresholds, open and closed calls, and yearly statistics), and the upload folder (a temporary directory).
- **Areas covered:**
  - access rules for each role (the policy, through real requests);
  - every lifecycle move and refusal from the state machine;
  - the editing lock;
  - required failure causes;
  - sign-up, confirmation and validation modes, with the 24-hour expiry;
  - logical deletion and restore;
  - audit log entries for writes;
  - partner duplicate prevention;
  - national-table filters and ordering;
  - dashboard counts and rates per year;
  - the failure-analysis rankings;
  - map JSON aggregation by continent and country;
  - upload type and size checks, and download permissions.
- **Not tested automatically:** how Chart.js and Leaflet draw in the browser, CSS, and the look of the layout. These are checked by hand in the browser.
- **Test runner:** a small runner script written for the project (assertion helpers, test discovery, a red/green summary), run with XAMPP's own PHP so the version matches the web server. Tests are written so they can move to PHPUnit unchanged in spirit if the teacher approves it.
- **Prior art:** none. The repository is empty, so the first ticket establishes the test harness and the first request-level test.

## Out of Scope

- Submitting applications to funders. The platform only records declarations.
- Managing projects day to day: tasks, milestones, team collaboration, and accounts for team members.
- Accounts for evaluators. Their feedback is text that the holder or manager enters.
- Recording who actually helped a holder, beyond an optional free-text note on the help request.
- Editing approval on each project or intention. Configurable validation applies to new accounts only.
- Hard deletion from any user interface (except the automatic cleanup of unconfirmed accounts).
- Logging page views.
- Internationalisation beyond the interface language chosen for the demo.
- Real-time notifications, and email notifications other than account confirmation.

## Further Notes

- **Open questions for the teacher** (defaults are already chosen in this spec; see `docs/design-decisions.md` §2):
  1. the required fields when a project is declared directly as submitted;
  2. event years versus one year per project for statistics;
  3. whether "region" means the CRU groupings;
  4. which programs need no budget;
  5. two classification dimensions versus one list;
  6. the meaning of archiving after a decision;
  7. public statistics;
  8. whether cancel declaration should exist;
  9. the follow-up thresholds;
  10. **approval for PHPUnit** (new).
- **Requirements from the PDF that cost a point each if missed:** the database named `TDW` (user `root`, empty password), `utf8mb4_bin` collation everywhere, the `admin/admin` and `user/user` accounts, at least 3 meaningful seed rows per table, and MVC with classes, including the views.
- **Seed data must tell a believable story:**
  - real Algerian institutions spread across the regions;
  - real programs (Erasmus+ KA171/ICM, Erasmus Mundus, PHC Tassili, PRFU, Horizon Europe);
  - real foreign partner universities on several continents;
  - projects in every state, including abandoned intentions and refused projects with causes and evaluator feedback, so that every chart and the map have data for the demo.
- **The deadline is 17/01/2027.** The full mark for each feature requires being able to explain its code, so implementation slices should stay small and readable.
- **1 point of the grade rewards initiative.** Possible extras for that point: the "Needs follow-up" list, the Trash page, and the scope-parameter components.
