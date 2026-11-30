# 19 — Implementation Status

**Last updated:** 30 November 2026
**Overall:** Phase 1 in progress — core schema landed, auth/RBAC UI pending.

## Phase status

| Phase | Scope | Status |
| --- | --- | --- |
| 0 | Repository audit & architecture | ✅ Audit done; 02/03/04/06 docs created; 01,05,07–18 pending as modules land |
| 1 | Core foundation: org, identity, RBAC, audit | 🟡 Schema, models, seeders, auth, throttling, forced password change, permission middleware, CampusScopeService, CampusPolicy, campus/building/room CRUD done; OTP/2FA, session registry UI, user management UI, portal logins pending |
| 2 | Public website & CMS | ⬜ Not started |
| 3 | Academic & curriculum engine | ⬜ Not started |
| 4 | Admission & SIS | ⬜ Not started |
| 5 | Teacher & parent portals | ⬜ Not started |
| 6 | Attendance, exams, results | ⬜ Not started |
| 7 | Fees, payments, accounting | ⬜ Not started |
| 8 | HR & payroll | ⬜ Not started |
| 9 | Library, transport, hostel, inventory | ⬜ Not started |
| 10 | Communication, documents, notifications | ⬜ Not started |
| 11 | Reports & analytics | ⬜ Not started |
| 12 | Security, UAT, deployment | ⬜ Not started |

## Implemented (verified)

- Laravel 13.44.1 skeleton on PHP 8.3.14, MySQL `institutional_erp` (utf8mb4),
  Git baseline committed.
- Migrations (all verified on MySQL + SQLite test runs):
  - `institutions`, `institution_settings`
  - `users` (ULID, phone/email login fields, 2FA, status, must_change_password)
  - `campuses`, `buildings`, `rooms`, `campus_settings`, `user_campus_assignments`
  - `user_profiles`, `roles`, `permissions`, `role_permissions` (composite PK),
    `user_roles`, `user_sessions`, `login_histories`, `user_verifications`,
    `audit_logs` (append-only, no `updated_at`), `file_uploads`
- Models for every table above; `User` rewritten for central identity with
  `hasRole`/`hasPermission`/`accessibleCampusIds` helpers.
- Seeders: `PermissionSeeder` (20 Phase-1 permissions), `RoleSeeder` (8 system
  roles), `InstitutionSeeder` (default institution, MAIN campus, super admin —
  dev credentials `admin@institutional-erp.local` / `password`,
  `must_change_password=true`).
- `UlidModel` base class; ULID PKs verified by test.
- Tests: `tests/Feature/CoreIdentityTest.php` — 6 tests covering ULID keys,
  unique phone/email, seeded RBAC, role-window expiry, campus-assignment
  uniqueness, audit-log shape.
- Auth (verified): phone-or-email + password login with RateLimiter
  throttling (5 attempts/5min), login history recording, inactive-account
  block, remember-me, logout, forced password change flow
  (`must_change_password` → `/change-password`).
- Middleware: `permission:` alias (any-of permission check via
  `User::hasPermission`, super_admin bypass), `password.changed` guard.
- Routes: `/`, `/login`, `/logout`, `/change-password`, `/dashboard`,
  `/admin/dashboard` (gated by `institution.view`).
- UI: guest + app Blade layouts, login/change-password/dashboard views,
  vendored Bootstrap 5.3.3 (`public/vendor/bootstrap/`), design tokens in
  `public/css/app.css` (navy/teal/gold/neutral palette).
- Lang: `lang:publish` done; `auth.inactive`, `passwords.changed` keys added.
- Tests: `tests/Feature/AuthFlowTest.php` — 11 tests covering guest
  redirect, email+phone login, wrong password + history, throttle lockout,
  suspended account, forced password change, logout, permission 403/200.
  **19/19 tests pass.**

- Campus administration (verified):
  - `App\Services\CampusScopeService` — unrestricted roles
    (super_admin/institution_admin with unscoped assignment) vs scoped
    (active `user_roles.campus_id` ∪ `user_campus_assignments`).
  - `App\Policies\CampusPolicy` — permission + scope on view/update/manage.
  - `App\Support\Audit` — append-only audit writer used by all mutations.
  - Routes `/admin/campuses` (index/show/create/store/edit/update),
    building & room creation under each campus; per-route permission
    middleware; Blade views with modals; audit entries on create/update.
  - `AuthorizesRequests` trait restored on base Controller.
- Tests: `tests/Feature/AdminCampusTest.php` — 8 tests covering permission
  gates, campus scoping (scoped/unscoped/super-admin), institution binding,
  audit creation, unique campus code, building scope enforcement.
  **27/27 tests pass.**

## Known limitations / next tasks (Phase 1 remainder)

- OTP verification, TOTP 2FA, session registry UI (`user_sessions` writes),
  device revocation not yet wired.
- Campus scope enforced for campuses/buildings/rooms; other modules will
  reuse `CampusScopeService` + Policies as they land.
- No user-management UI yet (create/edit users, assign roles/campuses).
- `user_roles.department_id` FK deferred until `departments` exists (Phase 3).
- No dedicated portal logins (`/admin/login`, `/teacher/login`, …) yet —
  single `/login` for all identities; portal separation comes with Phase 5.
- `phpunit.xml` uses SQLite `:memory:`; MySQL-specific constraints should get a
  dedicated CI check before release.

## Verification commands (all green at this commit)

```
composer validate          # valid
php artisan migrate:fresh --seed   # 6 migrations + 3 seeders OK (MySQL)
php artisan test           # 27 passed
php artisan route:list     # auth + /admin/campuses/* + /up + storage
```
