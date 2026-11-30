# 00 — Existing Portal Audit (Phase 0)

Date: 2026-11-30 · Auditor: Devin · Scope: full repository audit per MASTER DEVELOPMENT PROMPT §4.

## 1. Verification command results

| Command | Result |
|---|---|
| `php artisan about` | Laravel 13.44.1, PHP 8.3.14, env=local, debug=ON, tz=Asia/Dhaka, locale=en, DB=mysql, session/cache=database, queue=database |
| `php artisan route:list` | 114 routes — see §3 |
| `php artisan migrate:status` | Migrations 000100–000153 **Ran**; **000154–000159 Pending** (slugs for programs/campuses/announcements + 12 student tables + 12 admission tables + 6 enrollment tables). Models/UI for those tables exist but the tables do not yet exist in the DB — Phase-4 features are partially broken until `php artisan migrate` runs |
| `php artisan test` | **59 tests, 59 passed**, 202 assertions (~12s). SQLite `:memory:` |
| `composer validate` | `./composer.json is valid` |

## 2. What exists today

Three surfaces only:

1. **Public website** (`/`, `/about`, `/programs`, `/campuses`, `/announcements`, `/contact`) — locale middleware, bilingual (`lang/en/site.php`, `lang/bn/site.php`), rich `layouts/public.blade.php` with `App\Support\PublicNavigation`.
2. **Generic authenticated area** — `/dashboard`, `/change-password`, `/logout`. `DashboardController@index` returns one generic view for **every** role. No role branching.
3. **`/admin/*` admin portal** — 44 Blade views, ~22 controllers, all CRUD for institution setup + Phase-3/4 modules, gated by `permission:*` middleware + `CampusScopeService` + 2 Policies.

## 3. Route inventory (routes/web.php, 289 lines — only route file)

- Public group (`locale`): home, about, contact (POST throttled), programs, campuses, announcements, `/locale/{locale}`.
- Guest group: GET/POST `/login` (throttle 60/min).
- Auth group (`auth` + `password.changed`): logout, change-password, `/dashboard`.
- Admin group (`prefix=admin`, `name=admin.`): dashboard + CRUD for campuses(+buildings/rooms), users, academic-years, faculties, departments, programs, classes, sections, shifts, curricula(+subjects), grading-scales(+versions), assessment-schemes, policies, students(+guardians), enrollments, admission-sessions(+circulars), admission-applications(+reviews/status), subjects, announcements(CMS), messages(inbox).
- **No** `/student/*`, `/parent/*`, `/teacher/*`, `/staff/*`, or any other portal prefix. `bootstrap/app.php` registers only `web` + `commands` route files.

## 4. Identity & authorization findings

### Working
- Central `users` table (ULID), phone-or-email login, remember-me, session regenerate.
- Login throttling: RateLimiter 5 attempts/300s per `ip|identifier` + route throttle 60/min.
- `users.status` gate; `login_histories` written for success/failed/inactive.
- `must_change_password` forced-change flow via `EnsurePasswordChanged` middleware.
- RBAC schema complete: `roles` (system `institution_id=null` or institution-scoped), `permissions` (`module.resource.action`), `role_permissions`, `user_roles` pivot carrying **`campus_id`, `department_id`, `starts_on`, `ends_on`** — multi-role and dated grants are supported by schema.
- `UserCampusAssignment` (access_level member/manager/admin) + `CampusScopeService` provide campus data scoping; `UserPolicy`/`CampusPolicy` enforce scope on user/campus resources.
- `user_profiles`, `user_sessions`, `user_verifications`, `audit_logs`, `file_uploads` tables + models exist; `App\Support\Audit::record()` used at ~47 call sites.

### Broken / dead / risky
| # | Finding | Severity |
|---|---|---|
| 1 | **No portal navigation at all** — `layouts/app.blade.php` is a bare top navbar (brand + name + logout). All 44 admin views have no menu; modules reachable only by typing URLs. | High (UX blocker) |
| 2 | **No role→portal routing** — every login lands on the same `/dashboard`; no active-role concept, no role switcher, no per-portal layouts. | High |
| 3 | Migrations 154–159 pending: student/admission/enrollment tables missing in DB while models, controllers, views reference them. | High (runtime errors on those screens) |
| 4 | `user_sessions` table never written — no active-session tracking/revocation. | Medium |
| 5 | `user_verifications` table + `UserVerification::isUsable()` exist; **no OTP send/verify flow**. | Medium |
| 6 | `password_reset_tokens` + broker configured; **no forgot/reset routes/controllers**. | Medium |
| 7 | 2FA columns exist; zero implementation. | Low (deferred OK) |
| 8 | `UserController::syncRoles()` **hard-deletes** `user_roles` rows — destroys grant history, never sets `ends_on`; `assignableRoles()` lets any `users.manage` holder grant `super_admin`. | High (security) |
| 9 | `user_roles.department_id` has **no FK** to departments (created before departments migration), no relation, ignored by `CampusScopeService`. | Medium |
| 10 | `UserController::index` post-filters paginated results by campus overlap — breaks pagination counts. | Medium |
| 11 | `User::hasPermission()`/`hasRole()` run fresh queries per call (N+1); no memoization. | Medium |
| 12 | Only 2 policies (User, Campus). Student/Guardian/Enrollment/Announcement resources have **no object-level scope checks** — route `permission:` only. | High |
| 13 | `CheckPermission` is permission-key only; no resource-level campus verification. Nothing forces controllers to scope queries. | High |
| 14 | `guardians.user_id` nullable; guardian accounts never provisioned; `parent` role seeded with **zero permissions** — parent portal impossible end-to-end today. `students.user_id` likewise never linked. | High |
| 15 | No `employee_profiles`/`Employee` model, no `user_department_assignments` table. `departments.head_employee_id` is a dangling CHAR(26). | Medium |
| 16 | `users.phone`/`email` both nullable+unique; `UserRequest` doesn't require ≥1 identifier. | Low |
| 17 | Status columns are free strings, not PHP enums (violates AGENTS.md convention). | Low |
| 18 | `users.status` values, `login_histories.status` unchecked. | Low |
| 19 | Bilingual coverage partial: `lang/bn/site.php` only; auth/validation/admin strings English-only. | Medium |
| 20 | `DOCUMENTATION/19-IMPLEMENTATION-STATUS.md` claims 65 tests; actual 59. Docs 00/02 partially stale. | Low |

## 5. Existing "portals" verdict

- **Working portal**: `/admin/*` — real CRUD, real permissions, real campus scoping on users/campuses. But unreachable by navigation (finding #1) and lacks sidebar/UX shell.
- **Duplicate/generic dashboards**: `/dashboard` and `/admin/dashboard` render the identical view — merge or repurpose.
- **Missing portals**: all 30+ role portals from the master prompt (student, parent, teacher, faculty, accounts, cashier, HR, library, transport, hostel, reception, inventory, store, procurement, support, staff, auditor, alumni, examination, admission ops, executive portals beyond admin).
- **Missing modules entirely**: finance (invoices/payments/journals), HR/payroll, attendance, examinations/marks/results, library, transport, hostel, inventory/procurement, notifications, tasks/approvals, global search, calendar UI, API routes (`routes/api.php` absent).

## 6. Reusable assets (do NOT rebuild)

- `CheckPermission` middleware + `permission:` route groups — solid base; extend for resource scope.
- `CampusScopeService` — extend to department scope.
- `UserPolicy`/`CampusPolicy` patterns — template for future policies.
- `App\Support\Audit` — reuse for role-switching, context changes, workflow events.
- `User::roles()` pivot already carries campus/department/dates — reuse for role switching.
- Bootstrap 5 vendored assets + `layouts/public` design language; `PublicNavigation` pattern is a good model for a `PortalNavigation` registry.
- All Phase-1–4 admin CRUD — keep; add nav + scope hardening rather than rewrite.

## 7. Phase-0 conclusion

Foundation (identity, RBAC schema, campus scoping, audit, admin CRUD, public site) is real and tested. The portal layer is essentially **unbuilt**: no navigation, no per-role dashboards, no role portals, no parent/student/teacher auth provisioning, pending migrations, and several security gaps in role assignment. Recommended order: fix blockers (migrate, role-sync hardening, admin nav shell) → shared portal architecture (navigation engine, dashboard engine, role switcher, campus context) → design system → portals phase-by-phase → tests.
