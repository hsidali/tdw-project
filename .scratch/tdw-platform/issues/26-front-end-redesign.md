# 26: Front-end redesign and shared styles

**What to build:** The platform gets its final look before most pages exist. A CSS framework is added as a local copy. The shared layout (header, menu by role, footer) is restyled and works on a phone. One small set of reusable styles is defined for forms, buttons, alerts, tables and cards, and every existing page uses it. From now on each ticket builds its pages from these styles instead of adding its own.

**Blocked by:** 03

**Status:** needs-info

**Do before:** 04. Every ticket from 04 on adds views; restyling them later would mean rewriting them.

**Decision needed:** Bootstrap or Tailwind CSS (both allowed). Recommended: Bootstrap 5, as two local files (`bootstrap.min.css`, `bootstrap.bundle.min.js`), because it needs no build step. Tailwind without the CDN needs its standalone CLI to rebuild the CSS from the views' class names after every view change. Downloading the chosen files needs the student's OK first (file names, source, size).

- [ ] The framework's files are committed under `assets/vendor/<name>/` with their licence file. No page loads anything from a CDN or another host
- [ ] The layout is restyled: header with the site name and the role-based menu, the logged-in account's name and role, the logout button, main area, footer. On a narrow screen (375 px) the menu collapses behind a toggle button and nothing overflows horizontally
- [ ] Reusable styles exist for: form fields with their label and a field error, primary and secondary buttons, success and error alerts (the flash message and form errors), data tables (readable on a phone), cards, and a page title. Each is used through a view class or a documented set of classes, not rewritten per page
- [ ] Every existing page uses them: home, open calls, login, profile, administration, and the 403/404/405/500 error pages
- [ ] A short style guide is added to this ticket's comments (or the README): which classes or view classes to use for a form, a table, an alert and a page, so tickets 04 to 25 follow it
- [ ] `assets/css/style.css` keeps only the platform's own additions on top of the framework (colours, small adjustments)
- [ ] Accessibility basics: every field has a label, the menu toggle is a real button with `aria-expanded`, text contrast passes WCAG AA, and keyboard focus is visible
- [ ] The view classes still escape every value (no raw HTML strings added); all existing tests pass, adjusted only where they check markup that changed on purpose
- [ ] Tests check that the layout links the local framework files and that no page response contains a stylesheet or script from an external host

## Not in this ticket

- Chart.js and Leaflet (they arrive with tickets 17 and 20).
- Ajax behaviour (each ticket adds its own, with jQuery if needed).
- Content of pages that don't exist yet.
