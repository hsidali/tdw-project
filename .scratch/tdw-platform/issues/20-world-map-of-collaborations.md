# 20: World map of collaborations

**What to build:** An interactive world map (Leaflet with OpenStreetMap) where ministry users see the number of partners or projects per continent, click a continent to zoom into its countries, then click a country to see its partners, the Algerian institutions involved and the shared projects, each linking to its page. For example: Europe, then Sweden, then the Swedish partner universities.

**Blocked by:** 19, 15

**Status:** ready-for-agent

- [ ] The map opens zoomed out with one bubble per continent showing a count, and allows zoom and pan
- [ ] A switch chooses between counting partners and counting projects
- [ ] Clicking a continent zooms to it and shows one marker per country, using the country's centre coordinates (continent zoom positions come from one shared constant)
- [ ] Clicking a country (or a partner marker, when the partner has its own coordinates) opens a popup listing partners, institutions and projects, each linking to the partner page or project page
- [ ] Algerian partners are hidden by default, with a toggle to show them
- [ ] The data comes from JSON endpoints that go through the request handler
- [ ] Tests check the JSON aggregation by continent and by country, and the effect of the Algeria toggle; the drawing itself is checked by hand
