# TDW-2CSSIL: Design decisions

Source of truth: the meeting notes with the teacher (DELLYS_NOTES), then the PDF spec. Where they conflict, the notes win.
Guiding principle: **the platform supervises projects and collects statistics. It does not manage projects, and it is not where projects get submitted.**

---

## 1. Decision log

### Roles and permissions
| # | Decision |
|---|---|
| D1 | There are five roles: **holder**, **manager**, **ministry**, **admin**, **superadmin**. |
| D2 | **Holder:** signs up publicly and belongs to one institution. Sees and edits only their own intentions and projects. Declares every state, records the decision and evaluator feedback, and can archive at any stage. |
| D3 | **Manager:** exactly one per institution, created by the admin. Scope is their own institution: approves holder accounts (if the institution requires it), sets the validation mode, fills in information or decisions when a holder stays silent, archives and unarchives, handles help requests, creates calls, and sees the institution's dashboard and table. |
| D4 | **Ministry:** strictly read-only, nationwide (national table, dashboard, failure analysis, partners, map, project pages). |
| D5 | **Admin:** the account given to the ministry's engineer. Manages reference data and users. Can only delete **logically**, cannot see deleted rows, cannot open the audit log. |
| D6 | **Superadmin:** the developers. Has everything the admin has, plus the audit log, a Trash page with restore, and corrections to status history. Its credentials are kept private. |
| D7 | Evaluators have no account. Their comments and recommendations are text that the holder enters. |
| D8 | Whoever helps a holder (help request) can be anyone. The platform records only the request and its status, plus an optional free-text note. |

### Audit and deletion
| # | Decision |
|---|---|
| D9 | **Audit log:** append-only. Records every write action and security event (login, failed login, logout, account validated, rejected or deleted). Page views are **not** logged. Only the superadmin can read it. Written from one central helper in the model layer. |
| D10 | **Nothing is hard-deleted from the UI.** Reference data, users and documents are deleted logically (`deleted_at`, `deleted_by`). Only the superadmin can see and restore them. |
| D11 | **Projects are never deleted, only archived.** Archiving (`archived_at`) is separate from logical deletion. Archived projects stay in the statistics. The holder can archive at any stage, and so can the manager. Unarchiving is for the manager, admin or superadmin. |
| D12 | Archiving a project that was never submitted, or abandoning an intention, **requires at least one failure cause**. Archiving a decided project needs none. |
| D13 | A reference row (institution, program, call…) can't be logically deleted while active projects use it. It can only be deactivated. |
| D14 | **The one hard-delete exception:** accounts whose email isn't confirmed within 24 hours are physically deleted, and the deletion is recorded in the audit log. |

### Intentions vs projects
| # | Decision |
|---|---|
| D15 | **Intention** = "I have an idea and need help". **Project** = "I have a project", which can be entered at any stage, including directly as submitted. Each is stored in **its own table**. |
| D16 | Converting an intention creates a project with `project.intention_id` set. A project declared directly has `intention_id = NULL`. |
| D17 | An intention's status is `open` → `converted` \| `abandoned`. |
| D18 | A **help request** can be attached to an intention **or** a project (exactly one of the two). Status: `open` → `contacted` → `closed`. |
| D19 | Conversion rate = intentions whose linked project reached `submitted` ÷ all intentions. |
| D20 | Required fields: the **minimum** at creation, the rest added later. The exact list will be adjusted once the teacher replies. |

### Project lifecycle
| # | Decision |
|---|---|
| D21 | States: `draft` → `preparation` → `submitted` → `evaluation` → `accepted` \| `refused`. Archiving is a separate flag that can be set at any stage. |
| D22 | A project can be **created** at `draft`, `preparation` or `submitted`. |
| D23 | Moves go forward and **may skip states**, for example draft → submitted or submitted → accepted. The only backward move is `preparation → draft`. |
| D24 | "Declare submitted" shows a **confirmation dialog**. A program (D33) is required to declare `submitted`. |
| D25 | **Cancel declaration:** only from `submitted`, not from evaluation or a decision. It moves the project back to `preparation`, requires a reason, and is visible in the history and the audit log. Any other correction is done by the superadmin. |
| D26 | `evaluation` is a separate state that the holder declares. |
| D27 | The **Record decision** button is available from `submitted` or `evaluation`. Its form holds the result, the decision date, failure causes (required if refused), a comment, and evaluator feedback. The holder fills it in, or the manager if the holder doesn't. |
| D28 | **Editing lock:** after `submitted`, the core fields (title, type, scope, program, call, partners, budget, the submitted documents) are read-only. Only the state, the decision, feedback, decision documents and archiving can still change. |
| D29 | Every state change, cancellation, archive or unarchive writes a row to the status history. The history is the source of truth for the timeline, the pipeline chart and dates. |
| D30 | **Pending** on the dashboard = `submitted` + `evaluation`. |
| D31 | A late declaration carries the **actual event date**: today by default, never in the future. The time it was entered is stored separately. |

### Calls, programs, classification, budget
| # | Decision |
|---|---|
| D32 | `funding_program` → `call`. Calls are national. Both the **admin and managers** create them, and `created_by` is recorded. The admin merges duplicates. |
| D33 | `project.program_id` is a direct foreign key, required to declare submitted. `project.call_id` is **optional**. If a call is set, its program must match the project's. A holder who can't find their call uses "Other" (free-text `other_call_name`). |
| D34 | A call is **closed** when its deadline has passed (computed, never stored). A call with no deadline is always open. |
| D35 | **National table ordering:** open calls first, then the current year. Older closed calls appear only after ticking a box (reloaded through Ajax). |
| D36 | Classification uses **two separate fields**: `scope` (national or international) and `project_type` (a reference table: research, cooperation, mobility, training…). |
| D37 | **The budget rule belongs to the program:** `funding_program.budget_mode` is `none` (ICM / Erasmus+ KA171, Erasmus Mundus, and other programs where the amounts are fixed) or `estimate` (research and the like). The estimate is a decimal plus a currency. The form shows or hides the budget block through Ajax. |

### Accounts
| # | Decision |
|---|---|
| D38 | Only **holders** sign up publicly, choosing their institution. All other roles are created by the admin or seeded. |
| D39 | Account status: `pending_email` → (`pending_manager`) → `active`. The manager can also set `rejected` (with a reason) or `suspended`. |
| D40 | Email confirmation: a random token, stored hashed, valid 24 hours. Sent with **PHPMailer over SMTP** (approved). |
| D41 | Unconfirmed accounts are cleaned up **at each sign-up**: one indexed `DELETE`. |
| D42 | `institution.validation_mode` is `auto` or `manager`, chosen by the manager, and applies **to new accounts only**. |
| D43 | Seeded accounts: `admin/admin`, `user/user` (holder), `manager/manager` (the manager of user's institution), `ministry/ministry`, and a superadmin with private credentials. |

### Dates and statistics
| # | Decision |
|---|---|
| D44 | **Each event counts in its own year:** intentions by creation date, submissions by submission date, decisions by decision date. |
| D45 | The "period" filter chooses its date column (created / submitted / decided). |
| D46 | `project` keeps copies of `submitted_at` and `decision_date` (a cache for fast filtering). The history stays the source of truth. |

### Institutions, regions, ownership
| # | Decision |
|---|---|
| D47 | `region` (Centre, Est, Ouest…, likely the CRU) is linked to the **institution directly**. One wilaya can contain institutions in different regions. `wilaya` is kept for location only. |
| D48 | `project.institution_id` is a **copy taken at creation** from the holder. The region comes from the institution. |
| D49 | **One holder per project.** No team table. An optional free-text `team_note`. |

### Partners and map
| # | Decision |
|---|---|
| D50 | A `country` reference table (ISO code, plus the latitude and longitude of the centre) with a `continent` ENUM column. There is no continent table: the 6 continents never change and have no data of their own. Continent display names and map zoom positions live in one PHP/JS constant. |
| D51 | `partner`: name, `normalized_name`, country, city, type, and optional coordinates (otherwise the country's centre is used). `UNIQUE(normalized_name, country_id)`, plus an Ajax autocomplete, prevent duplicates. |
| D52 | `project_partner` has a role (coordinator or partner). The partner's link to an Algerian institution comes through its projects. |
| D53 | National partners are allowed (Algeria). The map hides them by default. |
| D54 | The map uses **Leaflet + OpenStreetMap** and charts use **Chart.js** (both approved). Drill-down: continent → country → partners, institutions and projects. |

### Failure causes and feedback
| # | Decision |
|---|---|
| D55 | A `failure_cause` reference table that the **admin can add to**, seeded with eligibility, lack of partners, deadlines, budget, scientific quality, evaluation criteria and Other. `applies_to` flags: abandon, non-submission, refusal. |
| D56 | Several causes per case, with one **primary** cause, plus free text for "Other". |
| D57 | **No separate outcome table.** The decision is stored on `project` (status, `decision_date`, `decision_comment`). Causes go in the join tables `project_failure_cause` and `intention_failure_cause`. |
| D58 | `evaluation_feedback`: several rows per project (comment or recommendation). |

### Documents
| # | Decision |
|---|---|
| D59 | Documents are **optional**. PDF, DOCX, XLSX, JPG and PNG up to 10 MB, with the real file type checked. Stored under `uploads/projects/{id}/` with random names and served through a controller that checks permissions (no `.htaccess`). |
| D60 | Before submission, the holder can remove a document (logically). After submission, only decision-related documents can be added, and nothing can be removed. |

### Interfaces
| # | Decision |
|---|---|
| D61 | **Public pages:** the **open calls**, the "how it works" page, and login and sign-up. No national statistic, individual project or holder is exposed. |
| D62 | The national table and dashboard are **one reusable component with a scope parameter**: national for ministry, admin and superadmin, institution-only for the manager. |
| D63 | The manager has a **"Needs follow-up"** list: no update for more than 60 days in draft or preparation, the call's deadline passed without submission, and more than 6 months submitted or in evaluation without a decision. The thresholds live in a `setting` table. |

---

## 2. Open questions for the teacher

1. When a project is declared directly as **submitted**, which fields are required? (For now: the minimum.)
2. Should yearly statistics count **each event in its own year** (current choice), or tie the whole project to one year (for example its call's year)?
3. Does "region" mean the **CRU** (Centre, Est, Ouest) or something else? Is the region attached to the institution, as currently designed?
4. Which project types or programs need **no budget**? What exactly does "ICM" cover in his view?
5. Are "national/international" and "research/cooperation/mobility/training" two separate dimensions (current choice) or one list?
6. Can a project be archived **after** a decision only to hide old data, or does archiving always mean failure? (Currently: the holder can archive at any stage. A reason is needed only before submission.)
7. ~~Should anonymous visitors see global **statistics**, or only open calls?~~ Decided on 2026-12-24: only the open calls (D61).
8. Should **cancel declaration** exist at all, or is the confirmation dialog enough?
9. The manager "Needs follow-up" thresholds (60 days / 6 months): are they acceptable?

---

## 3. Draft entity list (MySQL, database `TDW`, collation `utf8mb4_bin`)

Convention: `id INT UNSIGNED AUTO_INCREMENT PK`, `created_at`/`updated_at DATETIME`. "SD" = soft delete columns `deleted_at DATETIME NULL, deleted_by INT NULL → user`.

### Reference / geography
| Table | Columns |
|---|---|
| `country` | id, iso2 UNIQUE, name, continent ENUM(AF, EU, AS, NA, SA, OC), lat, lng. INDEX(continent) |
| `region` | id, name (Centre, Est, Ouest…), code, SD |
| `wilaya` | id, code (01–58) UNIQUE, name |
| `institution` | id, name, acronym, type ENUM(university, school, research_center, other), region_id → region, wilaya_id → wilaya, city, address, lat, lng, logo_path, validation_mode ENUM(auto, manager), manager_id → user NULL **UNIQUE**, is_active, SD |

### Users & security
| Table | Columns |
|---|---|
| `user` | id, username UNIQUE, email UNIQUE, password_hash, full_name, phone NULL, role ENUM(holder, manager, ministry, admin, superadmin), institution_id → institution NULL, status ENUM(pending_email, pending_manager, active, rejected, suspended), rejection_reason NULL, email_verified_at NULL, approved_by → user NULL, approved_at NULL, last_login_at, created_at, updated_at, SD. INDEX(status, created_at) |
| `email_verification` | id, user_id → user, token_hash CHAR(64), expires_at, used_at NULL |
| `audit_log` | id BIGINT, user_id → user NULL, user_role, action VARCHAR (login, login_failed, create, update, status_change, archive, soft_delete, restore, account_validate…), entity_type, entity_id, old_values JSON NULL, new_values JSON NULL, ip, user_agent, created_at. INDEX(entity_type, entity_id), INDEX(user_id), INDEX(created_at) |
| `setting` | key PK, value, description |

### Programs & classification
| Table | Columns |
|---|---|
| `funding_program` | id, name, acronym, description, funder, scope_hint ENUM(national, international) NULL, budget_mode ENUM(none, estimate), website, logo_path, created_by → user, SD |
| `call` | id, program_id → funding_program, title, year, opens_at NULL, deadline NULL (NULL = always open), results_expected_at NULL, description, created_by → user, SD. INDEX(deadline) |
| `project_type` | id, label, description, SD |
| `failure_cause` | id, code UNIQUE, label, description, applies_abandon BOOL, applies_non_submission BOOL, applies_refusal BOOL, is_other BOOL, SD |

### Intentions & projects
| Table | Columns |
|---|---|
| `intention` | id, holder_id → user, institution_id → institution, title, idea TEXT, scope NULL, project_type_id NULL, program_id NULL, call_id NULL, status ENUM(open, converted, abandoned), abandoned_at NULL, abandon_note NULL, archived_at NULL, created_at, updated_at |
| `project` | id, intention_id → intention NULL UNIQUE, holder_id → user, institution_id → institution, title, summary TEXT, scope ENUM(national, international), project_type_id → project_type, program_id NULL, call_id NULL, other_call_name NULL, status ENUM(draft, preparation, submitted, evaluation, accepted, refused), estimated_budget DECIMAL(14,2) NULL, currency ENUM(DZD, EUR, USD) NULL, start_date NULL, end_date NULL, submitted_at NULL, decision_date NULL, decision_comment NULL, team_note NULL, archived_at NULL, archived_by → user NULL, archive_note NULL, created_at, updated_at. INDEX(status), INDEX(institution_id), INDEX(program_id), INDEX(submitted_at) |
| `status_history` | id, project_id NULL, intention_id NULL (exactly one), action ENUM(create, transition, cancel_declaration, archive, unarchive, convert, abandon, correction), from_status NULL, to_status NULL, event_date DATE (the date declared), recorded_at DATETIME, recorded_by → user, comment NULL |
| `help_request` | id, intention_id NULL, project_id NULL (exactly one), requested_by → user, help_type ENUM(find_partners, write_application, budget, find_call, other), message TEXT, status ENUM(open, contacted, closed), handler_note NULL, created_at, closed_at NULL |
| `project_failure_cause` | project_id, cause_id → failure_cause, context ENUM(refusal, non_submission), is_primary BOOL, other_text NULL. PK(project_id, cause_id, context) |
| `intention_failure_cause` | intention_id, cause_id, is_primary BOOL, other_text NULL. PK(intention_id, cause_id) |
| `evaluation_feedback` | id, project_id, kind ENUM(comment, recommendation), text TEXT, received_at DATE NULL, recorded_by → user, created_at |
| `project_document` | id, project_id, doc_type ENUM(application, budget, partner_letter, evaluation_report, decision_letter, other), original_name, stored_name, mime, size, uploaded_by → user, uploaded_at, SD |

### Partners
| Table | Columns |
|---|---|
| `partner` | id, name, normalized_name, country_id → country, city, type ENUM(university, research_center, company, ngo, government, other), website NULL, lat NULL, lng NULL, logo_path NULL, created_by → user, SD. UNIQUE(normalized_name, country_id) |
| `project_partner` | project_id, partner_id, role ENUM(coordinator, partner). PK(project_id, partner_id) |

### Integrity rules enforced in PHP (MySQL can't express them cleanly)
- "Exactly one of intention_id and project_id" on `status_history` and `help_request`.
- `call.program_id = project.program_id` when a call is set.
- The editing lock after `submitted`, and the allowed state moves (D22–D25).
- The required failure cause on refusal, on non-submission archiving, and on abandoning an intention.
- The user's role must match their account (managers have an institution, the ministry has none…).

### Seed data (at least 3 rows per table, meaningful)
- Accounts from D43, plus several holders across at least 3 institutions in different regions.
- Real Algerian institutions (USTHB, ESI, Université d'Oran 1, Université de Constantine 1…), real programs (Erasmus+ KA171 / ICM, Erasmus Mundus, PHC Tassili, PRFU, Horizon Europe), real partner universities in several countries and continents.
- Projects in every state, including archived and abandoned ones with causes, so every chart has data.
