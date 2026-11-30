# 01 — Reference Analysis

Benchmarks studied per master prompt §4. These are functional references only —
no branding, copy, statistics, or assets are copied.

## Reference institutions

| Ref | What to take | What NOT to take |
| --- | --- | --- |
| Daffodil International University (daffodilvarsity.edu.bd) | Program/faculty directory depth, campus-life sectioning, Student360-style unified service hub concept, admission journey clarity | DIU branding, claimed integrations (verify before assuming any Student360 feature is reusable — it is a separate system), statistics |
| BRAC University (bracu.ac.bd) | Institutional storytelling (mission/vision/leadership), research & innovation presentation, newsroom structure | BRAC identity, rankings claims |
| Scholastica (scholasticabd.com) | School-level parent confidence: prospectus-first admission flow, curriculum presentation per school, activity showcase | Template layout, stock imagery |
| Mastermind English Medium School (mastermindschool.org) | School identity, admission communication tone, parent-facing clarity | Branding |
| North South University (northsouth.edu) | University program/department directory IA, leadership/governance pages, notices & resources hub | NSU assets/claims |
| AIUB (aiub.edu) | Faculty/department discovery cards, announcement cadence, student activity news | Branding |

## Cross-reference patterns adopted

1. **Mega-directory IA** (DIU/NSU/AIUB): Academics → Levels → Faculties →
   Departments → Programs, each level a real landing page.
2. **Admission conversion funnel** (all): Overview → Requirements → Process →
   Apply → Track, with deadline-driven campaign banners.
3. **Campus as first-class entity** (DIU): per-campus pages with facilities,
   contacts, visit booking.
4. **Student360-inspired service hub** (DIU): single "Student Access" page
   grouping portal links by audience — implemented here as a CMS-driven
   service directory, activating only when the underlying portal exists.
5. **Editorial newsroom** (BRAC/AIUB): News / Notices / Events as separate
   typed streams with category filters.
6. **Storytelling about pages** (BRAC): Leadership messages, governance,
   vision/mission as CMS pages, not hardcoded.

## Explicit non-goals

- No copied statistics, rankings, testimonials, accreditation badges.
- No competitor photography/logos (license risk).
- No heavy JS frameworks — all references' client-side richness is
  re-expressed in server-rendered Blade + minimal vanilla JS.
