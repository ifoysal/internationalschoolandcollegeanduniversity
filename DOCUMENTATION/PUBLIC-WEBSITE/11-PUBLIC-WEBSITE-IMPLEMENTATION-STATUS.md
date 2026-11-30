# 11 — Public Website Implementation Status

**Last updated:** 30 November 2026

| Phase | Scope | Status |
| --- | --- | --- |
| 0 | Repository audit + reference analysis + IA | ✅ Docs 00–02, 05–10 drafted |
| 1 | Public architecture: routes, design system, page inventory, CMS model, ERD | ✅ Docs + route map + slug/i18n groundwork landed |
| 2 | Core public design system (layout, nav, footer, components, CSS) | ✅ v1 landed: rebuilt layout, utility bar, ticker, offcanvas, locale switcher, design tokens, campus detail |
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
- Phase 2 v1 (verified, 75 tests passing):
  - `slug` columns + backfill + unique index on `programs`, `campuses`,
    `announcements` (migrations 154–156); `HasSlug` trait (slug binding with
    ULID fallback, `performInsert`-based generation — safe under
    `WithoutModelEvents` seeders).
  - `SetLocale` middleware + `/locale/{locale}` switcher; `lang/en|bn/site.php`
    string catalogs; homepage/nav/footer localized.
  - Rebuilt `layouts/public.blade.php`: skip-link, announcement ticker,
    utility bar, CMS-ready nav via `App\Support\PublicNavigation` (static
    fallback, swap point for `cms_menus`), Bootstrap offcanvas mobile menu,
    4-column footer, OG/canonical/hreflang meta.
  - `public/css/site.css` rewritten to spec tokens (#102B46/#147D83/#E5B65C)
    + ticker/utility/offcanvas/card/form/pagination/bn-font styles.
  - `/campuses/{slug}` detail page (levels, programs, facilities, contact).
  - Tests: slug generation, slug+ULID resolution, campus detail, locale
    switch + invalid locale rejection.
- Note: ERP Phase 4 student/admission/enrollment schema landed in parallel
  (migrations 157–159) — public funnel can now reference real tables.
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
