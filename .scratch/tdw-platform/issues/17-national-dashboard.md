# 17: National dashboard

**What to build:** A dashboard of national activity, or one institution's activity: the number of intentions, drafts in preparation or never submitted, submitted projects, and accepted, refused and pending projects; the conversion rate and acceptance rate; breakdowns by program, institution, region and year; and partners by region and by country. It is drawn with Chart.js from JSON endpoints.

**Blocked by:** 16

**Status:** ready-for-agent

- [ ] Each figure counts its own event in its own event year: intentions by creation date, submissions by submission date, decisions by decision date
- [ ] "Pending" means submitted or in evaluation
- [ ] Conversion rate = intentions whose linked project reached submission ÷ all intentions in the period. Acceptance rate = accepted ÷ (accepted + refused)
- [ ] The dashboard has the same scope switch as the national table (national or one institution) and a year selector
- [ ] Charts: statistic cards, a bar chart per breakdown, a pie chart of states, a trend line over years, and a pipeline funnel (intention → draft → preparation → submitted → decided)
- [ ] Archived projects are counted; logically deleted reference data is not
- [ ] Tests call the JSON endpoints with seeded data at known dates and check each count and rate, including event years and a manager's scope
