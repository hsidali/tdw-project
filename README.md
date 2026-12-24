# TDW: national platform for tracking university projects

PHP MVC application (classes for models, views and controllers), MySQL and no `.htaccess`. The only libraries are the local copies of Bootstrap, jQuery, Chart.js and Leaflet in `assets/vendor/`, and PHPMailer when installed (see below).

## Installation (XAMPP)

1. Put the project folder in `C:\xampp\htdocs\` (for example `C:\xampp\htdocs\TDW-Project`).
2. Start Apache and MySQL from the XAMPP control panel.
3. In phpMyAdmin, import `sql/schema.sql` (it creates the `TDW` database, `utf8mb4_bin` collation), then `sql/seed.sql` (the reference data and the demo data).
4. Open <http://localhost/TDW-Project/>.

The connection uses database `TDW`, user `root`, empty password (`config/config.php`). To change a value on one machine only, such as the MySQL port, create `config/config.local.php`:

```php
<?php
return ['db' => ['port' => 3307]];
```

## Routes

Every page goes through `index.php`, with the route in the query string: `index.php?controller=admin&action=index`. With no parameters, the home page is shown.

## Public pages

Without logging in, a visitor gets the home page and the open calls (`call/open`), an explanation of intentions, projects, declarations and help requests (`home/how`), the sign-up and login pages, and the logos of the institutions. Every other route sends them to the login page.

No public page shows a project, an intention, a partner, a person or a statistic about them. `tests/PublicPagesTest.php` holds the list of public routes: it fails when a route becomes public without being added there, when a public page contains the title of a project or an intention, or the name of a partner or an account holder, and when a public page changes after a project is declared. The figures on the home page only count the open calls, the funding programs and the institutions.

## Demo accounts

| Username | Password | Role |
|---|---|---|
| `admin` | `admin` | Admin |
| `user` | `user` | Holder (ESI) |
| `manager` | `manager` | Manager of ESI, `user`'s institution |
| `ministry` | `ministry` | Ministry user (read-only) |

The other accounts of the demo data all have the password `demo-2027`:

| Username | Role |
|---|---|
| `h.saidi`, `d.merabet`, `z.belhadj` | Managers of USTHB, Constantine 1 and Oran 1 |
| `l.cherif` | Holder (ESI) |
| `y.hamidi`, `r.belkacem` | Holders (USTHB) |
| `s.mansouri`, `i.zerrouki` | Holders (Constantine 1) |
| `f.ouali`, `m.tahri` | Holders (Oran 1) |
| `k.bensalem`, `n.slimani` | Holders (Sétif 1 and Ouargla, which have no manager) |
| `h.larbi`, `w.kaci`, `t.guerfi` | Holders who can't log in: waiting for approval, rejected, suspended |

The superadmin account exists too; its credentials are kept by the developers.

## Demo data

`sql/seed.sql` tells the story of ten holders from January 2024 to December 2026. The institutions, the programs and the partners are real; the people and their projects are invented. The files of the demo documents are in `storage/uploads/projects/`, so copy the whole project folder.

The part of the seed after the `-- DEMO DATA` line is not written by hand. `tests/demo/build.php` plays `tests/demo/story.php` through the application, in `TDW_test`: each declaration is a real request on its own day, so the states, the history and the audit log come from the application's own rules. To change the story, edit `story.php`, then run (about a minute):

```
C:\xampp\php\php.exe tests\demo\build.php
```

It rewrites that part of the seed and the demo documents. Git ignores uploads: add the new documents with `git add -A -f storage/uploads/projects`, from a copy where nobody has uploaded anything else.

### Demo checklist

Import `sql/schema.sql` then `sql/seed.sql` again just before the demo: the steps below change the data.

**Visitor**

- [ ] Home page, "Appels ouverts" and "Comment ça marche": open calls, and no project, partner or statistic

**Holder: `user` / `user`**

- [ ] "Mes intentions": open "Observatoire des compétences numériques des étudiants" and its help request still open; "Covoiturage entre universités" was abandoned, with its causes
- [ ] "Mes projets": one project or more in each state; tick "Afficher les projets archivés" to see "Stages en cybersécurité à Toronto"
- [ ] Open "Mobilité d'étudiants et d'enseignants avec Milan et Lisbonne": its history has a submission cancelled by mistake, then the real one, then the acceptance. It follows "Mobilité d'étudiants en informatique avec Milan", refused the year before, with the evaluator's feedback
- [ ] Open "Master conjoint en science des données pour la santé": partners, document, then declare it submitted; it can't be edited any more

**Manager: `manager` / `manager`**

- [ ] "À relancer": a project whose call has closed, projects waiting for a decision for more than six months, a draft left untouched
- [ ] "Comptes à valider": approve Hichem Larbi (`h.larbi`), who can then log in
- [ ] "Demandes d'aide": move an open request to "contactée", with a note
- [ ] "Tableau de bord": the figures of ESI only

**Ministry: `ministry` / `ministry`**

- [ ] "Tableau des projets": search, filters, and the box for the calls of earlier years
- [ ] "Tableau de bord": activity grows from 2024 to 2026; change the year and the institution
- [ ] "Analyse des échecs": intentions are abandoned mostly for lack of partners, projects are not submitted because of deadlines, and refused on the evaluation criteria and the scientific quality; then the evaluators' feedback
- [ ] "Partenaires", then "Carte": click Europe, then Sweden, to see its four partners (Lund, Uppsala, KTH, Chalmers) and their projects

**Admin: `admin` / `admin`**

- [ ] "Données de référence": add a call, and see that a program in use can't be deleted
- [ ] "Saisies « Autre »": link the unlisted call "Programme bilatéral Algérie-Tunisie 2026" to a call, or create it
- [ ] "Fusion des doublons": "TU München" is gone from the list, merged into "Technische Universität München" in 2025

**Superadmin** (developers' credentials)

- [ ] "Journal d'audit": filter on the action "Correction" to find the decision date corrected on "Blé dur tolérant à la sécheresse"
- [ ] "Corbeille": restore the deleted call "Erasmus+ KA171 : appel 2027 (doublon)"

## Sign-up and emails

Holders sign up at `index.php?controller=auth&action=signup` and confirm their address with the link in the email (valid 24 hours, single use). Accounts still unconfirmed after 24 hours are deleted at the start of every sign-up request: the only physical delete of the platform, audit-logged.

The email link starts with `base_url` and the mail goes through `app/Core/SmtpMailer.php` (PHPMailer) when `smtp.host` is set in `config/config.php` (override it in `config/config.local.php`) **and** a local copy of PHPMailer's `Exception.php`, `PHPMailer.php` and `SMTP.php` sits in `app/Lib/PHPMailer/`. Otherwise each email is written to `storage/logs/mail.log.php`, where the link can be copied during a demo.

## Permissions and audit log

- `app/Core/AccessPolicy.php` is the only place that decides who may do what: `allows($account, $ability, $record)`. Each route in `app/routes.php` names the ability it needs, the menu shows an entry only if its ability is granted, and controllers call `$this->can($ability, $record)` for record-level checks. No other PHP code compares roles: `tests/RoleChecksTest.php` reads the code and fails, naming the file and line, when some does.
- `app/Models/AuditLog.php` is the only writer of the `audit_log` table. Every write and security event goes through `record($action, $entityType, $entityId, $old, $new)`; the acting account, its role, the IP address and the time are added by the recorder. Controllers get it with `$this->auditLog()` and pass it to the model that writes; security events that change no record (login, failed login, logout) are recorded by the controller directly.

## Table of projects

`index.php?controller=table&action=index`: every project for the ministry and admin roles, the institution's own for a manager. Open calls come first, then the current year; calls closed in earlier years (and, without a call, projects with nothing declared this year) and archived projects appear only when their box is ticked.

## Dashboard

`index.php?controller=dashboard&action=index`: the figures of the whole country or of one institution (a manager only gets their own), for one year or all of them. The page holds empty charts; `assets/js/dashboard.js` fills them with Chart.js 4.5.1 (local copy in `assets/vendor/chartjs/`) from three JSON routes taking `institution` and `year`:

| Route | Gives |
|---|---|
| `dashboard/figures` | the cards, the two rates, the projects by state, the funnel |
| `dashboard/breakdowns` | by program, institution, region and year |
| `dashboard/partners` | different partners by region and by country |

`app/Models/Dashboard.php` counts everything from one list of dated events:

- Each event counts in its own year: intentions and never-submitted projects by creation date, submitted and pending projects by submission date, decisions by decision date.
- Conversion rate: among the intentions created in the period, those whose project has been submitted, even in a later year. A rate with nothing to divide by is `null`, shown as a dash.
- A partnership has no date, so it counts in the year its project was created.
- The yearly charts always show every year.
- Archived projects count. A logically deleted program, institution, region, partner or country has no row, but the projects behind it stay in the totals.

## Failure and help-need analysis

`index.php?controller=analysis&action=index`: why intentions are abandoned, projects never submitted and projects refused, for the whole country or, for a manager, their institution. Three tabs share the filters `program`, `region`, `institution`, `from` and `to`; the charts add `causes=primary` (the primary cause of each case only).

| Route | Gives |
|---|---|
| `analysis/causes` | the number of cases, and the ranked causes of each context |
| `analysis/comparisons` | the causes by program and by institution, in each context and in all of them |
| `analysis/needs` | help requests by need and status |
| `analysis/help` (+ `help_results`) | the help requests one by one, read-only: ability `help.read`, ministry and admin roles. A manager has their own list, `help/index`, with the actions |
| `analysis/feedback` (+ `feedback_results`) | the evaluators' comments and recommendations, with their project |

- A case counts on the day of the abandonment, of the archiving (never-submitted projects, and intentions archived without a reason) or of the decision. A help request counts on the day it was made, feedback on the day it was received.
- "Archived without reason" is an intention archived while still open. One abandoned, then archived, stays an abandoned one.
- A help request has the program of the intention or project it is about.
- A logically deleted cause, program or institution has no row; its cases stay in the number of cases.

The models are `FailureAnalysis`, `HelpNeedAnalysis` and `FeedbackAnalysis`; their scope and filters are applied in one place, `AnalysisModel::conditions()`. `assets/js/charts.js` holds what this page and the dashboard share.

## Partner analysis

`index.php?controller=partner&action=index`: who the institutions collaborate with, for the whole country or, for a manager, their institution (ability `partner.view`). The filters `country`, `program`, `region`, `institution`, `from` and `to` apply to the cards, the charts and the ranking.

| Route | Gives |
|---|---|
| `partner/figures` | the cards: different partners, and their collaborations |
| `partner/places` | the collaborations by continent and by country |
| `partner/results` | the ranking of the partners by number of shared projects (HTML, paginated) |
| `partner/show&id=` | one partner: details, Algerian institutions involved, projects. The filters do not apply here |

- A collaboration is one partner in one project: two French partners in a project are two collaborations with France. National (Algerian) partners count too.
- Each count is split into all, submitted and accepted; each is part of the one before.
- A collaboration has no date, so it counts on the day its project was created, as on the dashboard.
- Archived projects count. A logically deleted partner does not count and has no page; a logically deleted country has no row, but its collaborations stay in the other counts.

The model is `PartnerAnalysis`, on the same scope and filters as the failure analysis (`AnalysisModel::conditions()`).

## World map

`index.php?controller=map&action=index`: the collaborations on a map, for the ministry and admin roles only (ability `map.view`). `assets/js/map.js` draws it with Leaflet 1.9.4 (local copy in `assets/vendor/leaflet/`); the background images come from OpenStreetMap, so they need an Internet connection. Without one, the bubbles and pop-ups still work on a grey background.

| Route | Gives |
|---|---|
| `map/places` | different partners and different projects by continent and by country; `algeria=1` adds the Algerian partners |
| `map/country&id=` | the pop-up of a country: partners, Algerian institutions, projects, with the addresses of their pages |
| `map/partner&id=` | the same for one partner, shown on its own marker when it has coordinates |

- The map counts partners and projects, not collaborations: a project with two French partners is one project in France.
- A project with partners on two continents counts once on each, so the bubbles do not add up to the number of projects.
- Archived projects count. A logically deleted country has no marker, but its partners stay in the count of its continent.
- The position and zoom of each continent are in `Country::CONTINENT_POSITIONS`; the script gets them from `map/places`.

The model is `CollaborationMap`.

## Administration: reference data, settings, logos

`index.php?controller=reference&action=index&table=region`: the lists behind every form and filter, for the admin roles (ability `admin.panel`). `table` is `institution`, `region`, `wilaya`, `country`, `program`, `call`, `type` or `cause`. All eight share one controller (`ReferenceController`), one list (`ReferenceListView`) and one form (`RecordFormView`).

What differs between tables is in their models, which extend `ReferenceModel`:

- `fields()` describes the form with `Field` objects: the same description draws the field, checks what was typed and shows the value in the list.
- `conflicts()` holds the checks between fields or with other records (a call's dates, its program once a project has chosen it).
- `usages()` counts what still uses a record.

To add a reference table: a model with its constants, `fields()` and `usages()`, and one line in `ReferenceController::TABLES`.

Deleting is always logical (`deleted_at`, `deleted_by`), and the record disappears from the admin's lists too. It is refused (409) while something uses the record:

| Record | Kept by |
|---|---|
| program, call, project type, failure cause | active projects and intentions |
| institution | active projects and intentions, its accounts |
| region, wilaya | institutions |
| country | partners |

Active means not archived; a converted intention does not count, its project does. The "Autre" cause is never deleted. An institution can be deactivated instead: it leaves the sign-up form and the home page, and everything else stays. An archived project's own page still names the program, call or type it had, even once deleted; the lists show a dash, and the project can't be unarchived while it uses a deleted one. A deleted record keeps its unique code.

The settings (`admin/index`, then "Modifier") include the two thresholds of the "À relancer" list. Logos of institutions and partners go through `logo/upload` and `logo/show`: JPG or PNG, checked on their content and stored by `app/Core/FileStorage.php`, the same class as the documents. An institution's logo is public, a partner's needs `partner.view`.

## Administration: accounts, merges, "Other" entries

All three are for the admin roles (ability `admin.panel`), and every change is audit-logged.

**Accounts** (`account/index`): every account, with a search and the filters `role`, `status` and `institution`. The admin never sees the superadmin's account: it is in no list, and its address answers 404 (abilities `account.see` and `account.administer`).

- The admin creates managers and ministry users; holders sign up themselves.
- An institution has one manager, and a manager always has an institution. Giving an institution a second manager is refused (422) until the first one is moved to another institution or deleted; a suspended manager keeps the place. The unique key on `account.managed_institution_id`, a column the database computes, refuses it too.
- Deleting a holder with active projects or intentions is refused (409): suspend the account instead. The archived projects of a deleted holder stay archived; the lists no longer name the holder, only the project's own page does.
- A suspended or deleted account is logged out at its next request. Nobody can suspend or delete their own account.

**Merging duplicates** (`merge/index`, `kind=call` or `kind=partner`): the projects of the duplicate (and, for a call, the intentions) move to the record that is kept, then the duplicate is logically deleted. `Call` and `Partner` implement `Mergeable`. Two calls must be of the same program. A project that had both partners keeps one of them once, as coordinator if either was. A holder who later types the duplicate's name is offered the partner that was kept (`partner.merged_into_id`).

**"Other" entries** (`other/index`, `kind=call` or `kind=cause`): the unlisted call names and the texts of the "Autre" cause, grouped whatever their case, accents and punctuation (`Text::words()`), the most frequent first. For a group, the admin creates the missing call or cause, or picks an existing one, and the records are linked to it. A record is left as it was when the call is of another program than its own, or when the cause does not apply to its situation. The rules are in `OtherCallNames` and `OtherCauseTexts`, what they share in `OtherEntries`.

Neither a merge nor a link counts as work by the holder: `project.updated_at`, which the "À relancer" list reads, does not change.

## Superadmin: audit log, Trash, corrections

For the superadmin alone (abilities `audit.read`, `trash.restore` and `project.correct`): every other role gets a 403, and neither their menu nor their project pages show a link to them.

**Audit log** (`audit/index`): the entries of `audit_log`, the latest first, 25 per page, with the values before and after side by side. Filters: `q` (username or full name), `event` (the action), `type` and `record` (the record type and its number), `from` and `to` (both days included). `AuditLog` writes the table and `AuditTable` reads it. A new action or record type gets its French name in `AuditTable::ACTIONS` or `AuditTable::TYPES`; without one, the page shows the code.

**Trash** (`trash/index`, `table=`): the logically deleted records of each table, who deleted them and when. "Restaurer" puts one back as it was. It is refused (409):

- while a record it belongs to is still deleted: the institution of an account, the region or the wilaya of an institution, the program of a call, the country of a partner;
- for a manager whose institution has another manager by now.

A partner that had been merged is its own partner again, and its projects stay with the partner that was kept. The same goes for a merged call. A new table with `deleted_at` needs an entry in `Trash::TABLES` (`tests/TrashTest.php` fails without it).

**Corrections** (`correction/new`, from the button on a project's page): for a mistake neither the holder nor the manager can undo. `ProjectLifecycle::correct()` gives the project any state, whatever the usual order, or other dates or refusal causes in the state it has, always with a reason. It writes a `correction` row in the history, which the holder can read, and an audit entry. Since the statistics count from them, the rest must fit the state:

- past preparation, a project has a program and a submission date;
- once decided, it has a decision date;
- once refused, it has its causes.

What the new state has no use for is erased from the project (the audit log keeps it). A correction doesn't count as work by the holder either: `project.updated_at` does not change. An archived project is unarchived first.

## Front-end style guide

Bootstrap 5.3.9 is a local copy in `assets/vendor/bootstrap/` (no CDN). `assets/css/style.css` gives the platform its look on top of it, with the Inter Tight font (`assets/vendor/inter-tight/`, SIL Open Font License, a local copy too).

The look in five rules:

- **A cool paper background, white sheets, black buttons.** Green is an accent, never a large surface, except the folder of the home page.
- **Colour has a meaning.** Each project state has one colour, the same in the pills, on the line and in the charts. The colours are variables at the top of `style.css`; `charts.js` reads them there.
- **The line** (`<ol class="route">`) shows anything that goes through stages; **the folder and its tabs** show the calls.
- **No capitals, no gradients, no boxes in boxes.** A list of facts or of names uses hairlines, not cards.
- **Light and dark.** Every colour comes from a variable, so both themes work. `assets/js/theme.js` follows the computer's setting until the visitor presses the round button.

Build every page from these pieces instead of writing new CSS:

| Need | Use |
|---|---|
| Page title (+ intro line) | `new PageHeaderView('Titre', $intro)` |
| A short form on its own (login, profile, sign-up) | the controller wraps the form view: `new NarrowCardView($formView)` |
| A form field with label, hint and error | `new FormFieldView('phone', 'Téléphone', 'tel', $value, $errors['phone'] ?? null, ['maxlength' => 32], hint: '…')`; a password field gets no value; `id: 'x'` when the same field repeats on a page |
| A page that is only a form | `<h1 class="page-title">`, an introduction `<p>`, then the `<form method="post">` directly: the form becomes a sheet by itself |
| Where a project stands | `new ProjectLineView($status, $history)` for the whole line with its dates; `new TrackView($status)` under the pill in a table |
| Submit button | `<button type="submit" class="btn btn-primary">Action</button>`; secondary: `btn btn-outline-primary` |
| Refusal or confirmation message | `new AlertView('error', $message)` / `new AlertView('success', $message)`; after a redirect use `$session->flash($message)`, which the layout shows once |
| A critical action: it removes or hides something, takes away someone's access, or can't be taken back | it asks first, in a pop-up: `data-confirm="Question ?"` on the form (or the last argument of `PostButtonView`), and `new ConfirmModalView()` once on the page. `data-confirm-field` and `data-confirm-value` ask only for some answers. `tests/ConfirmationsTest.php` fails for a new POST route that neither asks nor is listed as harmless |
| Data table | `new TableView($headers, $rowViews, $caption, $emptyMessage)`; each row view renders a `<tr>` of plain `<td>`; a date is `new DateView($row['created_at'])`, written `d/m/Y` and never cut |
| A grid of cards (calls on the home page and on "Appels ouverts") | `new CardGridView($cardViews)`; a call card is `new CallCardView($call, $today)` |
| An account, intention or project status | `new StatusPillView('active')`: a coloured pill that always writes the status in words |
| A list given as data (columns and rows) | `new DataTableView(['Nom' => fn(array $r) => $r['name']], $rows, $caption, $emptyMessage)`; page links with `new PaginationView($page, $pages, $url)`. The two together, with the count, for what `Model::paginate()` finds: `new PagedTableView($columns, $found, ['projet', 'projets'], $caption, $emptyMessage, $url)` |
| A row of tabs or of ready-made filters | `new TabLinkView($href, $label, $current)` in a `<nav class="d-flex flex-wrap gap-2 mb-3">` |
| A plain link, a checkbox | `new LinkView($href, $label)`, `new CheckboxFieldView('archived', 'Inclure…', $checked)` |
| A dashboard figure, a chart | `new StatCardView('submitted', 'Soumis', $hint, $tone)`; `new RateCardView(…)` for a rate, above the chart of the rates, whose legend it is; `new ChartCardView('chart-x', 'Titre', $note, 'col-lg-6', [new SwitchView('group', 'Répartir par', $choices)])`; the script fills them. Every chart has a "Tableau" button showing its numbers. The cards sit in a `<div class="figures">`. One colour per thing counted: the `.tone-*` classes and `COLORS` in `charts.js` read the same variables |
| Nothing to list | `new EmptyStateView('Aucun …')` |
| A new menu entry | one line in a group of `MenuView::ENTRIES`: label, controller, action, ability. Managers and admins see the groups in a sidebar; visitors, holders and the ministry see their entries in a bar, in the order of `MenuView::BAR` |

Every value still goes through `fill()`, so it is escaped; an HTML attribute list is built with `AttributeView`. Pages are checked by hand at 375 px (phone) and 1280 px wide: below 1200 px the sidebar or the bar's menu is behind a button, and wide tables scroll sideways inside their frame.

## Tests

The tests run against a separate database, `TDW_test`, which the runner drops and rebuilds from `sql/schema.sql` and `sql/seed.sql` on every run, without the demo data: the tests start from the reference data and the first five accounts, and only `SeedDataTest` loads the rest. The `TDW` database is never touched.

Run them with XAMPP's own PHP from the project folder:

```
C:\xampp\php\php.exe tests\run.php
```

To run only the files whose name contains a word:

```
C:\xampp\php\php.exe tests\run.php Home
```

The runner prints PASS or FAIL for each test, then a summary. It exits with code 0 when everything passes and 1 otherwise.

If MySQL is not on `127.0.0.1:3306`, set `TDW_DB_HOST` and `TDW_DB_PORT` first, for example in PowerShell: `$env:TDW_DB_PORT = 3307`.

### Writing a test

A test is a public method whose name starts with `test`, in a class that extends `Tests\Support\TestCase`, in a file `tests/*Test.php`. It talks to the application only through the request handler (the exceptions: `RoleChecksTest` reads the code, `ConfirmationsTest` and `PublicPagesTest` the list of routes):

```php
public function test_holder_is_refused_the_admin_page_with_403(): void
{
    $this->actingAs(2, 'user', 'holder');
    $this->assertStatus(403, $this->get(['controller' => 'admin', 'action' => 'index']));
}
```

Each test runs inside a transaction that is rolled back afterwards, so every test starts from the seeded database. `$this->clock` can be set to any time, `$this->mailer->sent` holds the emails sent, and `$this->uploadDir` is a temporary folder.
