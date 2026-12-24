# Notes to check later

## Who can unarchive a project (tickets 10 and 14)

- [ ] Check that this is what we want.

The introduction of [ticket 10](.scratch/tdw-platform/issues/10-decisions-failure-causes-and-archiving.md) says that holders can archive **and unarchive** their projects. [Ticket 14](.scratch/tdw-platform/issues/14-manager-stand-in-and-needs-follow-up.md) came later and says that a holder can't unarchive: only the institution's manager, the admin and the superadmin can. Decision D11 in [docs/design-decisions.md](docs/design-decisions.md) says the same as ticket 14.

The app follows ticket 14: a holder can archive a project at any stage, but has to ask their manager to unarchive it. The rule is `project.unarchive` in [app/Core/AccessPolicy.php](app/Core/AccessPolicy.php).

- If ticket 14 is right: correct the introduction of ticket 10.
- If ticket 10 is right: change the rule in `AccessPolicy.php`, its tests, ticket 14 and D11.
