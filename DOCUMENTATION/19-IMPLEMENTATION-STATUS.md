# 19 — Implementation Status

**Last updated:** 30 November 2026
**Overall:** Phase 1 in progress — core schema landed, auth/RBAC UI pending.

## Phase status

| Phase | Scope | Status |
| --- | --- | --- |
| 0 | Repository audit & architecture | ✅ Audit done; 02/03/04/06 docs created; 01,05,07–18 pending as modules land |
| 1 | Core foundation: org, identity, RBAC, audit | 🟡 Schema + models + seeders done; auth flows, portals, policies, middleware pending |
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
  uniqueness, audit-log shape. **8/8 tests pass** (incl. skeleton tests).

## Known limitations / next tasks (Phase 1 remainder)

- No login UI or auth controllers yet — only stock `/` welcome page.
- `hasPermission` is a model helper; `permission` middleware, Gates/Policies,
  and `ScopeService` for campus enforcement not yet built.
- `user_roles.department_id` FK deferred until `departments` exists (Phase 3).
- OTP, session registry writes, login history recording not yet wired to auth.
- No portal route files or layouts yet.
- `phpunit.xml` uses SQLite `:memory:`; MySQL-specific constraints should get a
  dedicated CI check before release.

## Verification commands (all green at this commit)

```
composer validate          # valid
php artisan migrate:fresh --seed   # 6 migrations + 3 seeders OK (MySQL)
php artisan test           # 8 passed
php artisan route:list     # /, /up, storage routes
```
