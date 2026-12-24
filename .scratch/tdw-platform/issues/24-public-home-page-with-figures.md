# 24: Public home page

**What to build:** The public home page shows the open calls, and a "how it works" page explains the difference between an intention and a project. No national statistic, individual project or holder is ever shown publicly (decided on 2026-12-24: visitors only see the open calls).

**Blocked by:** 17

**Status:** ready-for-agent

- [x] No public page shows a statistic about projects, intentions or partners
- [x] The home page shows the open calls, or links to the open calls page
- [x] The "how it works" page explains intentions, projects, declarations and help requests in plain language
- [x] Anonymous requests to any project, intention, partner or dashboard route are refused or redirected to login
- [x] Tests check that no statistic, project or holder name appears in any public response

## Comments

Implemented on branch `ticket-24-public-home-page`.

- The home page already showed the open calls. Its key figures were kept: they count the open calls, the funding programs and the institutions, never projects, intentions or partners.
- The "how it works" page is `home/how`, linked from the menu, the footer and the home page.
- The home page's FAQ said only the ministry reads the declarations. It now also names the institution's manager and the admins, as the access policy does.
- `tests/PublicPagesTest.php` holds the list of public routes: a new public route must be added there.
