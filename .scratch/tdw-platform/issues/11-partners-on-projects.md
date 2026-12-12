# 11: Partners on projects

**What to build:** While editing a project, a holder looks up partners by name as they type (filtered by country) and adds them to the project as coordinator or partner. If no partner matches, the holder adds a new one, and the platform refuses to create a duplicate of an existing partner.

**Blocked by:** 07

**Status:** ready-for-agent

- [ ] The schema has partners (name, normalised name, country, city, type, optional website, coordinates and logo, logical deletion columns; unique on normalised name plus country) and the project–partner link with a role (coordinator or partner)
- [ ] The autocomplete endpoint returns JSON matches by name within the chosen country, never including logically deleted partners
- [ ] One shared normaliser (lowercase, accents and punctuation removed, filler words like "university", "université", "of", "de" removed) is used both for the duplicate check and for the search
- [ ] Creating a partner whose normalised name already exists in that country is refused, and the form offers the existing partner instead
- [ ] A project has at most one coordinator
- [ ] Adding and removing partners is allowed only while the project is in draft or preparation (part of the editing lock)
- [ ] Seed data includes real foreign universities on several continents, plus at least one Algerian partner
- [ ] Every write is audit-logged
- [ ] Tests cover the normaliser through the endpoint ("Lund University" vs "Université de Lund"), duplicate refusal, a second coordinator being refused, and partner changes after submission being refused
