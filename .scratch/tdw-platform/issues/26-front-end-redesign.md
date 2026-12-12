# 26: Front-end redesign and shared styles

**What to build:** The platform gets its final look before most pages exist. A CSS framework is added as a local copy. The shared layout (header, menu by role, footer) is restyled and works on a phone. One small set of reusable styles is defined for forms, buttons, alerts, tables and cards, and every existing page uses it. From now on each ticket builds its pages from these styles instead of adding its own.

**Blocked by:** 03

**Status:** ready-for-agent

**Do before:** 04. Every ticket from 04 on adds views; restyling them later would mean rewriting them.

**Framework:** Bootstrap 5.3.9 (chosen by the student on 12 Dec 2026), as two local files: `bootstrap.min.css` and `bootstrap.bundle.min.js` (the bundle includes Popper, needed by the collapsing menu), plus its LICENSE. Downloading them needs the student's OK first (file names, source, size).

- [x] The framework's files are committed under `assets/vendor/<name>/` with their licence file. No page loads anything from a CDN or another host
- [x] The layout is restyled: header with the site name and the role-based menu, the logged-in account's name and role, the logout button, main area, footer. On a narrow screen (375 px) the menu collapses behind a toggle button and nothing overflows horizontally
- [x] Reusable styles exist for: form fields with their label and a field error, primary and secondary buttons, success and error alerts (the flash message and form errors), data tables (readable on a phone), cards, and a page title. Each is used through a view class or a documented set of classes, not rewritten per page
- [x] Every existing page uses them: home, open calls, login, profile, administration, and the 403/404/405/500 error pages
- [x] A short style guide is added to this ticket's comments (or the README): which classes or view classes to use for a form, a table, an alert and a page, so tickets 04 to 25 follow it
- [x] `assets/css/style.css` keeps only the platform's own additions on top of the framework (colours, small adjustments)
- [x] Accessibility basics: every field has a label, the menu toggle is a real button with `aria-expanded`, text contrast passes WCAG AA, and keyboard focus is visible
- [x] The view classes still escape every value (no raw HTML strings added); all existing tests pass, adjusted only where they check markup that changed on purpose
- [x] Tests check that the layout links the local framework files and that no page response contains a stylesheet or script from an external host

## Not in this ticket

- Chart.js and Leaflet (they arrive with tickets 17 and 20).
- Ajax behaviour (each ticket adds its own, with jQuery if needed).
- Content of pages that don't exist yet.

## Comments

Implemented on branch `ticket-26-front-end-redesign`.

- **Style guide:** in the README, section "Front-end style guide": `PageHeaderView`, `NarrowCardView`, `FormFieldView` (+ `AttributeView`), `AlertView`, `TableView` (+ `HeaderCellView`), `NavLinkView`, and `MenuView::ENTRIES` for new menu entries. Tickets 04 to 25 build their pages from these.
- **Menu:** Bootstrap navbar with `navbar-expand-xl`: it collapses behind the button below 1200 px (with an admin logged in, five links plus the account did not fit at 1024 px). The current page gets `aria-current="page"`. A skip link ("Aller au contenu") comes first.
- **Tables:** they keep a minimum width of 40rem and scroll sideways inside their frame on a phone, rather than stacking. If a later table needs a phone layout of its own, add it to `TableView`, not per page.
- **Forms:** errors now show under their field (red border, `aria-invalid`, `aria-describedby`) instead of a list at the top. The profile form has `novalidate`, so the server's French messages are the ones shown.
- **Colours:** brand green `#0b5d3b` (7.6:1 on white); menu links at 86% white to pass contrast on green; secondary text `#4f5b6b`. System fonts (no font download).
- Checked by hand in the browser at 375 px, 1024 px and 1280 px: home, open calls, login (with the error), profile (with field errors), administration, 404.
- Removed: `LinkView` (replaced by `NavLinkView`) and `OpenCallsTableView` (replaced by `TableView`).
