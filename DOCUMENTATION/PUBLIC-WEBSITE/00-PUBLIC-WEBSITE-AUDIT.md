# 00 — Public Website Audit (Phase 0)

**Date:** 30 November 2026
**Auditor:** Devin (agent)
**Scope:** Existing Laravel 13 repository — public site, CMS, ERP integrations, schema, tests.

## 1. Platform baseline

| Item | Value |
| --- | --- |
| Framework | Laravel 13.44.1 (`laravel/framework ^13.17`) |
| PHP | 8.3.14 |
| Database | MySQL 8 (`institutional_erp`, utf8mb4); SQLite used for test runs |
| Frontend | Blade + Bootstrap 5.3.3 (vendored `public/vendor/bootstrap/`) + `public/css/app.css`, `public/css/site.css`. Vanilla JS only — **no Node/npm/Vite/webpack** |
| Packages | Runtime: `laravel/framework`, `laravel/tinker` only. Dev: pint, phpunit 12, pail, pao, faker, mockery, collision |
| Auth | Single `users` table, session guard; phone-or-email login; throttled; `must_change_password`; TOTP 2FA columns exist (not yet UI); `password.changed` middleware; `permission:` middleware alias |
| Money | BIGINT poisha (no money tables yet) |
| IDs | ULID CHAR(26) PKs via `UlidModel` |
| i18n | `lang/en` only (auth, pagination, passwords, validation). `name_bn`/`title_bn`/`body_bn` columns exist but **no locale switching** |
| Timezone / locale | Asia/Dhaka (per AGENTS.md) |

Verified commands: `php artisan about` ✅, `php artisan route:list` (99 routes) ✅,
`php artisan migrate:status` (54 migrations, all Ran) ✅, `php artisan test` —
44 tests / 136 assertions, all pass ✅, `composer validate` ✅.

## 2. Existing public website (what exists today)

Routes (`routes/web.php`, public group — no auth):

| Route | Controller@action | View |
| --- | --- | --- |
| `GET /` | `Public\SiteController@home` | `public.home` |
| `GET /about` | `SiteController@about` | `public.about` |
| `GET /programs` | `Public\ProgramController@index` | `public.programs.index` |
| `GET /programs/{program}` | `ProgramController@show` (ULID binding) | `public.programs.show` |
| `GET /campuses` | `Public\CampusController@index` | `public.campuses.index` |
| `GET /announcements` | `Public\AnnouncementController@index` | `public.announcements.index` |
| `GET /announcements/{announcement}` | `AnnouncementController@show` | `public.announcements.show` |
| `GET /contact` + `POST /contact` | `SiteController@contact/contactStore` (throttle 10/min) | `public.contact` |

`layouts/public.blade.php`: topbar (institution name EN/BN, first-campus phone,
"Staff / Student Login" → single `/login`), Bootstrap navbar (Home, About,
Programs, Campuses, Notices, Contact, Portal Login button), flash/error alerts,
3-column footer (about/quick links/portals — all three portal links point to the
same `/login`), Bootstrap bundle JS. `site.css` 195 lines — design tokens already
use the target navy/teal/gold palette direction.

Homepage sections today: hero (static text), live-count stat cards
(campuses/programs/subjects/levels — real queries, not fake), about teaser,
campus cards, announcements, upcoming `academic_calendar_events`, program cards.

## 3. What exists vs. what the brief requires

### Exists and reusable

- **Academic engine schema (54 tables):** institutions, campuses, buildings,
  rooms, campus_settings, user_campus_assignments, full identity/RBAC/audit,
  academic_years/terms/calendar_events, education_levels, faculties,
  departments, shifts, curricula(+versions), subjects(+categories/groups/
  combinations/prerequisites), programs, classes, sections, groups,
  curriculum_subjects, assessment_schemes/components, grading_scales(+versions/
  rules), promotion/graduation_policies.
- **CMS-lite:** `announcements` (type, title/title_bn, body/body_bn, status,
  published_at, campus + academic_year scope, soft deletes) with admin CRUD +
  public index/show; `contact_messages` inbox with admin view/update.
- **Policies-lite:** `promotion_policies`, `graduation_policies` admin CRUD
  (`PolicyController`); `academic_calendar_events` model (no admin UI yet).
- **Admin CRUD:** academic years, faculties, departments, programs, classes,
  sections, shifts, subjects, curricula(+subject mapping), grading scales
  (+versions/rules), assessment schemes, announcements, contact messages,
  users, campuses/buildings/rooms.
- **Public program detail** already renders real `Program` records (campus,
  level, department, curriculum).
- CampusScopeService, CampusPolicy, UserPolicy, `App\Support\Audit`.
- Seeders: PermissionSeeder, RoleSeeder (8 system roles), InstitutionSeeder
  (default institution + MAIN campus + super admin), AcademicSeeder (6
  education levels, 5 curricula, subject categories).

### Missing entirely (new build required)

- **CMS core:** no `cms_pages`, menus, homepage sections, banners, media
  library, galleries, FAQs, testimonials, leadership messages, redirects,
  revisions, approvals, SEO metadata fields.
- **Public IA:** no About sub-pages, academics directory, admissions center,
  campus detail pages (`/campuses/{slug}` missing — index only), student life,
  research, news/notices/events split (only generic `announcements`),
  resources/downloads, gallery, services directory, search, sitemap.xml,
  dynamic robots.txt.
- **SEO:** no meta description/OG/canonical/JSON-LD anywhere; layouts lack
  `@yield('meta')`; only static `public/robots.txt`.
- **Bilingual UI:** no locale middleware, no `bn` lang files, no language
  switcher; Bangla content columns exist on announcements only.
- **Admission funnel:** no admission sessions, inquiries/leads, application
  tracking, campus-visit requests — **the entire admission module (ERP Phase 4)
  does not exist yet**. No students/guardians/enrollments/payments tables.
- **Student/parent portals:** do not exist; only staff `/login` + dashboard.
- **Media:** `file_uploads` table exists (private, uploader-scoped) but no
  public media library, no image handling, no slugs anywhere.
- **Notifications:** no mail/notification classes or providers configured.

### Gaps / risks in existing public code

1. **ULID URLs:** `/programs/{program}` and `/announcements/{announcement}`
   expose raw ULIDs — SEO-poor, no slug support. Need `slug` columns +
   route-model binding by slug with ULID fallback or redirect.
2. **Campus index only:** no campus detail page despite rich `campuses` +
   `buildings`/`rooms` data.
3. **Announcement show guard** duplicates publish logic — fine, but no
   expiry/archive policy, no SEO fields, no featured image.
4. **No `campus_id` filter on announcements index** — campus-scoped notices
   leak to all visitors.
5. **N+1 risk:** `SiteController@home` runs ~6 separate queries — acceptable
   now, must use eager loading + cache as site grows.
6. **Contact form:** stores only; no honeypot/captcha, no notification to
   staff, no UTM capture.
7. **`lang` attr** present but locale never switches; `name_bn` shown
   alongside EN unconditionally.
8. Public layout hardcodes nav — must become CMS-driven without breaking
   when CMS tables are empty (graceful fallback required).

## 4. ERP phase alignment

Per `19-IMPLEMENTATION-STATUS.md`: Phase 1 ✅, Phase 3 🟡 (academic engine
schema+admin done; curricula UI partially). Phases 2,4–12 not started.

**Critical sequencing finding:** the brief requires admission inquiries,
application tracking, student/parent service links — but the admission/SIS
module (Phase 4) and student/parent portals (Phase 5) don't exist. The public
website must therefore:

- Build the **public inquiry/lead layer now** (`admission_inquiries`,
  `campus_visit_requests`) designed to feed the future admission engine.
- Render student/parent "access center" as a **service directory of portal
  links** that activate as portals ship — never fake active services.
- Reuse `announcements` as the notice backbone OR migrate it into a unified
  `cms_contents` model — decision in `04-CMS-ARCHITECTURE.md`.

## 5. Test & quality baseline

- PHPUnit 12, `tests/Feature/`: CoreIdentity(6), AuthFlow(11),
  AdminCampus, AdminUser, AdminAcademic(10), AcademicSchema, PublicSite(6).
- RefreshDatabase pattern; SQLite-compatible schema verified previously.
- Pint available for style; no JS build, no E2E tooling (no Dusk/Panther).
- `public/robots.txt` static file exists.

## 6. Audit conclusion

The foundation is solid: real academic data, RBAC, bilingual *columns*,
Bootstrap design tokens already aligned with the target palette. The public
site is a **Phase-2 stub** (~9 routes, 8 views). The work ahead is a large
but well-scoped extension: CMS layer + public IA + admission funnel +
SEO/i18n, all on the existing stack with zero new frontend dependencies.

**No destructive changes made. No duplicate systems required.**
