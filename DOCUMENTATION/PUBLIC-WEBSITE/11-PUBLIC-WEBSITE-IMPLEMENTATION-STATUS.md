# 11 — Public Website Implementation Status

**Last updated:** 30 November 2026

| Phase | Scope | Status |
| --- | --- | --- |
| 0 | Repository audit + reference analysis + IA | ✅ Docs 00–02, 05–10 drafted |
| 1 | Public architecture: routes, design system, page inventory, CMS model, ERD | ✅ Docs + route map + slug/i18n groundwork landed |
| 2 | Core public design system (layout, nav, footer, components, CSS) | ✅ v1 landed: rebuilt layout, utility bar, ticker, offcanvas, locale switcher, design tokens, campus detail |
| 3 | CMS foundation (pages, menus, sections, media, revisions, approvals) | ✅ All content types have admin CRUD + approval/revision UI |
| 4 | Institutional public pages (home, about, academics, programs, campuses) | ✅ Core pages localized EN/BN; home builder-driven |
| 5 | Admission conversion (inquiries, leads, visits, tracking) | ✅ Public inquiry + visit capture, admin triage, inquiry→application conversion done |
| 6 | Student/parent access center (service directory) | ✅ `/access` page: student/parent, staff, admin cards → real login/self-service routes; sitemap + footer links |
| 7 | News, events, resources, gallery, FAQs | ✅ Public pages + admin UIs all done (news=announcements, events, gallery, FAQs, documents/resources) |
| 8 | SEO, structured data, sitemap, robots, performance | 🟡 Sitemap/robots/JSON-LD/meta done; OG images + perf audit pending |
| 9 | Security, accessibility, privacy, funnel testing | 🟡 Audit pass done: XSS-safe output, throttles, honeypots, URL schemes guarded; formal pen-test pending |
| 10 | Production release | ✅ Checklist doc 12 written; route/config cache verified; robots.txt made dynamic; ops items (APP_URL, TLS, backups) documented |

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
- Phase 3 v1 (verified — 7 new AdminCmsTest tests pass):
  - 15 CMS tables (migrations 160–174): cms_media, cms_pages, cms_menus,
    cms_menu_items, cms_homepage_sections, cms_banners, cms_galleries(+items),
    cms_documents, cms_faqs, cms_testimonials, cms_leadership_messages,
    cms_content_revisions, cms_publication_approvals, cms_redirects.
  - 15 models + `Publishable` scope trait (published + window) + `HasSlug`
    extended to CMS entities.
  - 21 new `website.*` permissions in PermissionSeeder (auto-granted to
    super_admin/institution_admin via 'all').
  - Admin CRUD: `/admin/cms-pages` (bilingual, SEO fields, publish statuses,
    audit-logged), `/admin/homepage-sections` (typed sections, visibility
    windows, data sources), `/admin/menus` (+items, route/url/page link
    types, nested, windows).
  - Public: `/pages/{slug}` CMS page renderer (bilingual, SEO meta,
    child pages), CMS-driven header/utility menus via `PublicMenu`
    service with static fallback, homepage renders `cms_homepage_sections`
    when present (types: rich_text, hero, image_text, programs, levels,
    campuses, announcements, events, stats, cta) else legacy layout.
  - `WebsiteSeeder` seeds default header/footer menus (existing routes only).
- Phase 3 v2 (verified — 11/11 AdminCmsTest pass):
  - Media library: `/admin/media` upload (images + PDF, 10 MB, mime-validated),
    auto image dimensions, alt/caption EN+BN, FileUpload cross-record,
    usage_count guard on delete, audit-logged.
  - Public `/media/{media}` streams public files from disk with
    nosniff + immutable cache headers; private → 404.
  - Page updates now snapshot `cms_content_revisions` (version_no,
    editor, reason).
  - Admin sidebar: Website group now links CMS Pages, Homepage Sections,
    Menus, Media Library (per-permission, EN+BN labels).
- Phase 5 v1 (verified — 7/7 PublicInquiryTest pass):
  - `admission_inquiries` + `campus_visit_requests` tables (migrations 177–178),
    ULID, bilingual-capable, soft deletes, status enums on models.
  - Public `/admissions/inquire` (+POST, throttled 10/min, honeypot) and
    `/admissions/visit` — localized forms, program/campus preselect via slug.
  - CTAs wired: program detail → inquire (prefilled), campus detail → visit,
    primary nav "Admissions" item, utility "Request Information", footer links.
  - Admin `/admin/inquiries` (filter, detail, status workflow, assignment,
    last_contacted_at, audit-logged) + `/admin/visit-requests` (status +
    notes); gated by `website.inquiries.*` / `website.visits.manage`;
    sidebar links added (EN+BN).
- Phase 8 v1 (verified — 5/5 PublicSeoTest pass):
  - `GET /sitemap.xml` — dynamic XML: static routes + active programs,
    campuses, published announcements (limit 200), published CMS pages,
    with lastmod/changefreq/priority.
  - `public/robots.txt` — allows public site, disallows /admin /portal
    /dashboard /login, Sitemap directive from APP_URL.
  - JSON-LD via `@stack('jsonld')`: home emits EducationalOrganization +
    WebSite; program → Course; campus → CollegeOrUniversity; announcement →
    NewsArticle. hreflang en/bn + canonical already in layout.
  - meta_description added to all public index/detail pages.
- Phase 7 v1 (verified — 5/5 PublicContentTest pass):
  - `/faqs` — published+visible FAQs grouped by scope, Bootstrap accordion,
    FAQPage JSON-LD, bilingual.
  - `/gallery` + `/gallery/{slug}` — gallery grid with covers/captions,
    item lightbox links to `/media/{id}`.
  - `/resources` + `/resources/{slug}/download` — documents grouped by
    category, `download_count` tracking, draft → 404.
  - Footer links + sitemap entries added; EN+BN nav labels.
  - Note: `cms_galleries` has no publish-status columns — all non-deleted
    galleries are public (flagged for schema revision if moderation needed).
- Phase 4 v1: inner pages localized — about, programs index/show,
  campuses index/show, announcements index/show, contact all render
  bn variants via `site.pages.*` keys; announcement body/title
  locale-aware; campus names link to detail pages.
- Phase 7 v2 (verified — 5/5 EventTest pass; full suite 129/129):
  - `cms_events` table (migration 179): bilingual titles/descriptions/venues,
    event_type, starts/ends, cover image, publish window, campus scope.
  - Admin `/admin/events` CRUD under `website.events.manage`, audit-logged,
    sidebar link added.
  - Public `/events` + `/events/{slug}` — cards with date/venue/campus,
    Event JSON-LD, draft/expired → 404, sitemap + footer entries.
- Phase 3 v3 (verified — 4/4 AdminCmsContentTest; suite 140/140):
  - `/admin/faqs` CRUD (bilingual Q&A, scope, visibility, status) → public `/faqs`.
  - `/admin/documents` CRUD with file upload (pdf/office/images/zip, 20 MB)
    → public `/resources` + counted downloads; old file deleted on replace.
  - Sidebar links added (EN+BN).
- Phase 3 v4: `/admin/testimonials` + `/admin/leadership` CRUD (bilingual,
  photo picker, publish windows, verified flag, page_slug targeting).
  Public: new `testimonials` homepage-section type renders published
  quotes; `/about` shows leadership messages (page_slug 'about' or global).
- Phase 3 v5 — Phase 3 admin complete:
  - `/admin/banners` — placements, dual images, CTA, schedule windows,
    campus/level scope; live `home_top` strip renders on homepage.
  - `/admin/galleries` — CRUD + photo item management (media library
    picker, captions, ordering); feeds public `/gallery`.
- Phase 9 v1 audit findings (verified):
  - All public POSTs throttled (contact, inquire, visit 10/min); CSRF on
    every form; honeypot fields on inquiry/visit.
  - All CMS body output escaped (`nl2br(e())`); no raw `{!!` user content.
  - `cta_url`/menu `url` fields regex-guarded to `/`, `http(s)://`, `#` —
    `javascript:`/`data:` rejected (fixed in banner + homepage-section
    requests; menu items already guarded).
  - A11y: skip-link → #main-content, focus-visible styles, aria labels,
    alt attributes on all images, lazy loading.
  - Media: strict mime whitelist, 10 MB cap, nosniff + immutable cache,
    private → 404; documents 20 MB whitelist + download audit trail.
- Phase 3 v6 — approvals + revisions UI (verified — 12/12 AdminCmsTest;
  suite 150/150):
  - CMS page editor now has submit-for-review (→ `pending_review`),
    approve/reject actions writing `cms_publication_approvals` rows
    (gated by `website.approvals.manage`), and a revision-history table
    with one-click restore (restores snapshot fields; current state is
    snapshotted first by the normal update flow).
- Public-view improvement pass (verified — 11/11 PublicSiteTest;
  suite 170/170):
  - Programs index: search + education-level + campus filters
    (`?q=`, `?level=`, `?campus=`), filter-bar UI, query-string
    pagination, EN/BN select labels.
  - Homepage: localized all hardcoded strings; new Admissions strip
    (Request Info / Campus Visit / Programs cards); campus cards link
    to detail pages with type badge + program count; program cards get
    level chips + teal accent; hero shows institution tagline and
    Request Info / Book Visit CTAs.
  - CMS `hero` homepage section now supports a background image
    (section image + gradient overlay) and always shows an
    Explore Programs secondary CTA.
  - CMS media now served via `public.media.show` route everywhere
    (was `asset('storage/…')` which bypassed visibility checks) —
    homepage sections, testimonials, leadership photos.
  - Full i18n pass: new `site.detail.*` catalog (EN+BN, ~55 keys)
    covering breadcrumbs, campus/program detail labels, events, FAQs,
    gallery, resources, related pages — all inner pages now
    locale-aware.
  - CSS: hero-image variant, program-card accent, admission icons,
    filter bar.
- Phase 5 v2 — inquiry→application conversion (verified — 9/9
  PublicInquiryTest; suite 174/174):
  - `admission_inquiries.admission_application_id` FK (migration 180,
    nullOnDelete) + `AdmissionInquiry::application()` relation.
  - `POST /admin/inquiries/{inquiry}/convert` gated by
    `admissions.manage`: validates an open `AdmissionCircular`, creates
    an `AdmissionApplication` (ULID reference, submitted) prefilled
    from inquiry name/phone/guardian, marks inquiry `converted`,
    appends audit note; double-conversion blocked (422).
  - Inquiry show page: "Convert to Application" card listing open
    circulars (campus-filtered, program preselected) for users with
    `admissions.manage`; converted inquiries show a link to the
    application. Both actions audit-logged.
- Phase 6 — access center (verified — 12/12 PublicSiteTest;
  suite 175/175):
  - `GET /access` (`public.access`) — three cards (Students & Parents,
    Faculty & Staff, Institution Administrators) describing real
    portal capabilities (/me self-service dashboard: academics,
    attendance, results, result cards, leave; /portal workspace
    switching; admin portal), each linking to `login` +
    `password.request`.
  - EN+BN `site.access.*` catalog; footer portals column + footer
    quick links + sitemap entry.
- Phase 10 — release readiness (verified — 6/6 PublicSeoTest;
  suite 185/185):
  - `robots.txt` is now dynamic (`SiteController@robots`) — Sitemap
    URL follows `APP_URL`; static file with hardcoded localhost removed.
    Disallow list extended with `/me`.
  - `route:cache` + `config:cache` verified clean (initial closure
    route refactored to controller for cache compatibility).
  - `migrate:fresh --seed` clean across all migrations.
  - `storage:link` confirmed present (admin CMS thumbnails need it).
  - Ops checklist written: `DOCUMENTATION/PUBLIC-WEBSITE/
    12-PRODUCTION-RELEASE-CHECKLIST.md`.
- Full suite green: 185/185 tests pass.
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

## Latest updates (post-release-checklist polish)

- **Landing page redesign** — taller hero with optional CMS `home_hero`
  banner background, SVG wave edge, stats band, "browse by level" chips
  wired to `/programs?level=`, admissions CTA strip, eyebrow section
  labels. CMS `hero` homepage-section type matches.
- **Inner-page design pass** — page heroes get gold accent bar + radial
  glow; about level tiles + contact campus tiles link to detail pages;
  programs index shows localized result count.
- **`page_top` banners** — global banners render as promo strips on all
  inner pages via `public.partials.page-top-banners` in the public layout.
- **Announcements filtering** — `?q=` + `?type=` filters with chip UI;
  type names localized via `site.types.*`.
- **Campus cover images** — `campuses.cover_image_id` → `cms_media`
  (migration 182); admin campus form media picker; public campuses index
  card thumbnails + campus detail hero background.
- **SEO extras** — `og:image`/`twitter:image` from institution logo
  (`Institution::logo_url` accessor added); dynamic `robots.txt`;
  JSON-LD on home/program/campus/announcement/event/FAQ pages.
- **Inquiry→application conversion** — `admission_inquiries.
  admission_application_id` (migration 180), convert action gated by
  `admissions.manage`, admin UI on inquiry detail.
- **Access center** — `/access` public page linking to real login routes
  for students/parents, faculty/staff, and administrators.
- **Performance pass** — CMS menus cached 5 min per locale via
  `PublicMenu` (`Cache::remember`, flushed on menu/item writes);
  `layouts.public` view composer now supplies `siteInstitution` +
  `siteCampus` once per render (was up to 3 duplicate queries);
  homepage reuses the campuses collection for stats and fetches
  home_top + home_hero banners in one query. Warm homepage hit: ~18 queries.
- **CMS menu coverage completed** — `footer` and `mobile` menu locations
  now actually render: footer quick-links column uses the CMS footer
  menu when present (static fallback kept); mobile offcanvas uses the
  `mobile` menu, falling back to header nav.
- **Per-page og:image** — detail views emit `og:image`/`twitter:image`
  from their cover image (CMS pages, events, galleries, campuses) via a
  new `og_image` section; layout falls back to the institution logo.
  `og:type` is now section-overridable (`article` on announcements/pages).
- **SEO correctness** — removed invalid `hreflang` alternates (locale is
  session-based; `/locale/{locale}` is a redirect, not a crawlable URL).
- **BreadcrumbList JSON-LD** — shared `public.partials.breadcrumb-jsonld`
  on program/campus/announcement/page/event/gallery detail pages.
