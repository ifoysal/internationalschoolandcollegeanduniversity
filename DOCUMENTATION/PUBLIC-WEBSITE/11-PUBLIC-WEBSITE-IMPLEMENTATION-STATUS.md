# 11 — Public Website Implementation Status

**Last updated:** 30 November 2026

| Phase | Scope | Status |
| --- | --- | --- |
| 0 | Repository audit + reference analysis + IA | ✅ Docs 00–02, 05–10 drafted |
| 1 | Public architecture: routes, design system, page inventory, CMS model, ERD | 🟡 Docs drafted; awaiting approval |
| 2 | Core public design system (layout, nav, footer, components, CSS) | ⬜ |
| 3 | CMS foundation (pages, menus, sections, media, revisions, approvals) | ⬜ |
| 4 | Institutional public pages (home, about, academics, programs, campuses) | ⬜ |
| 5 | Admission conversion (inquiries, leads, visits, tracking) | ⬜ |
| 6 | Student/parent access center (service directory) | ⬜ |
| 7 | News, events, resources, gallery, FAQs | ⬜ |
| 8 | SEO, structured data, sitemap, robots, performance | ⬜ |
| 9 | Security, accessibility, privacy, funnel testing | ⬜ |
| 10 | Production release | ⬜ |

## Implemented (verified)

- Phase 0 audit complete (`00-PUBLIC-WEBSITE-AUDIT.md`).
- Baseline: Laravel 13.44.1, PHP 8.3.14, MySQL, 54 migrations all run,
  99 routes, 44 tests passing, no Node pipeline.
- Existing public stub: home/about/programs/campuses-index/
  announcements/contact — documented in audit §2.

## Proposed vs implemented

Everything in docs 03–10 is **proposed** until code lands. The ERD table
list is the migration plan, not current schema.

## Known dependencies / open decisions

1. **Admission engine (ERP Phase 4) does not exist** — public side builds
   inquiries/leads/visit-requests only; application tracking is interim.
2. **Student/parent portals do not exist** — service directory ships with
   links that activate per-portal.
3. Announcement→notice unification: keep `announcements` + extend (current
   plan) vs migrate to `cms_pages` — confirm at Phase 3.
4. Locale strategy: session-based switcher + `name_bn` columns (no JSON
   blobs) — confirm at Phase 2.
5. Slug additions to `programs`, `campuses`, `announcements` — new columns,
   backfill in migration.
6. Search: MySQL FULLTEXT vs LIKE — decide at Phase 7 (SQLite test compat).
7. reCAPTCHA/SMS provider — config placeholders only; no fake verification.
