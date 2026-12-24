# 27: Visual redesign

**What to build:** The platform stops looking generic. It takes its style from two sites the student likes, [telyan](https://telyan.vercel.app/) (large tight headlines, black pill buttons, one line of stops, dark theme, smooth movement) and [DTSC](https://www.dtsc.be/en/) (cool white background, a folder of papers, restraint), adapted to what the platform is about: project files that go through states.

**Blocked by:** 25

**Status:** ready-for-human

**Library added:** the Inter Tight font, approved by the student on 24 Dec 2026: `inter-tight-latin.woff2` (45 KB, from fonts.gstatic.com) and its licence `OFL.txt`, as local copies in `assets/vendor/inter-tight/`. No new JavaScript or CSS library.

- [x] The green gradients, capitals, tinted boxes and stat tiles are gone from every page
- [x] Each project state has its own colour, the same in pills, on the line and in the charts (before, "Brouillon" and "En préparation" were both yellow, and "Soumis", "En évaluation" and "Accepté" all green)
- [x] A project's page shows its states as a line, with the day of each declaration; "Mes projets" shows the same line in small
- [x] Light and dark themes; the choice is kept in the browser
- [x] Movement is CSS only, and is off for people who ask their computer for less movement
- [x] Pages checked at 375 px and 1440 px in both themes: no sideways overflow, text contrast at least 4.5:1
- [x] All tests pass

## Comments

- The style guide in the README holds the rules to follow for a new page.
- "Tableau des projets": "État" is now the second column, so that it is visible without scrolling sideways.
- Removed: `HeroArtView` (replaced by `FolderView`) and `CallBannerView` (replaced by a coloured tab).
