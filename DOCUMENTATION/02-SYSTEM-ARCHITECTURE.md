# 02 — System Architecture

**Status:** Living document. Sections marked *Implemented* reflect code that exists;
sections marked *Planned* are contracts for upcoming phases.

## 1. Architectural style

**Modular monolith** on Laravel 13 (PHP 8.3+, MySQL 8/InnoDB, utf8mb4).

- Server-rendered Blade + Bootstrap 5 + vanilla JS. No SPA, no Node build pipeline.
- Domain logic in `app/Services` and `app/Actions`; HTTP concerns in
  Controllers + Form Requests; authorization in Policies + scope services.
- Queued jobs for bulk work (invoices, PDFs, SMS, exports). Database queue driver
  by default; Redis optional.
- REST API `/api/v1` with Sanctable tokens (planned, Phase 10+).
- Single central database; one institution with multiple campuses
  (`SINGLE_MULTI` deployment decision — final).

## 2. Layering

```
HTTP (Blade portals + API)
  → Form Requests (validation, authz hints)
  → Controllers (thin)
  → Actions / Services (business rules, transactions)
  → Eloquent Models + Policies (authorization, scope)
  → MySQL (InnoDB, utf8mb4, ULID keys)
```

Rules: no business logic in Blade; no queries in views; financial writes only
through journal services; result state changes only through exam services.

## 3. Bounded contexts (modules)

| Module | Phase | Status |
| --- | --- | --- |
| Organization & campus | 1 | In progress |
| Identity, auth, RBAC, audit | 1 | In progress |
| Public website & CMS | 2 | Planned |
| Academic & curriculum engine | 3 | Planned |
| Admission & SIS | 4 | Planned |
| Teacher & parent portals | 5 | Planned |
| Attendance, exams, results | 6 | Planned |
| Fees, payments, accounting | 7 | Planned |
| HR & payroll | 8 | Planned |
| Library, transport, hostel, inventory | 9 | Planned |
| Communication, documents, notifications | 10 | Planned |
| Reports & analytics | 11 | Planned |
| Security hardening, UAT, deployment | 12 | Planned |

## 4. Identity architecture (Phase 1 contract)

- `users` — single central identity. ULID PK, `institution_id`, unique nullable
  `phone` and `email`, verification timestamps, status, `must_change_password`,
  2FA secret, `last_login_at`.
- `user_profiles` — 1:1 person profile (names en/bn, gender, DOB, photo,
  preferred locale).
- `roles` / `permissions` / `role_permissions` — global permission catalog
  (`module.resource.action`); roles scoped to institution (nullable = system).
- `user_roles` — user↔role with optional `campus_id`/`department_id` scope window.
- `user_campus_assignments` — explicit campus access grants with access level.
- `user_verifications`, `user_sessions`, `login_histories` — OTP, sessions,
  login audit.
- `audit_logs` — append-only (actor, action, subject, campus, old/new JSON,
  reason, request id, ip). No update/delete paths.
- `file_uploads` — centralized private-file registry (disk, path, mime, size,
  sha256, visibility). All document storage flows through this.

Domain profiles (`student_profiles`, `employee_profiles`, `guardian_profiles`)
arrive with their modules (Phases 4/8); the central `users` identity is reused —
one person can be teacher and parent simultaneously.

## 5. Authorization model

Two independent layers, both enforced server-side:

1. **Permission** — `module.resource.action` via `permission` middleware /
   `Gate::authorize` / Policies.
2. **Data scope** — `ScopeService` resolves authorized campus set from
   `user_campus_assignments` + role scope; Policies receive scoped queries.
   Global/system roles may bypass campus scope explicitly, never implicitly.

Never rely on hidden navigation for security.

## 6. Data conventions

- ULID `CHAR(26)` PKs on all domain tables (`HasUlids`).
- Money: `BIGINT` poisha; `App\Support\Money` service (Phase 7).
- Bilingual: `name_en` + `name_bn` columns; normalized DB values; bn/en digits
  and dates rendered at presentation layer only.
- Statuses: VARCHAR + PHP enum + transition map.
- `created_by`/`updated_by` audit columns; `deleted_at` only on non-financial
  master data.
- No cascading deletes on academic/financial history — `RESTRICT`.

## 7. Frontend architecture

- Blade layouts per portal family: public site, admin, teacher, student,
  parent, operations. Shared design tokens (navy #102B46, teal #147D83,
  gold #E5B65C, neutral #F3F6F9) in `public/css/app.css`.
- Bootstrap 5 + Bootstrap Icons via static assets (vendored, no CDN dependency
  for core UI; fonts self-hosted incl. Noto Sans Bengali for bn locale).
- Vanilla JS modules in `public/js/` for tables, filters, confirmations.
- Localization: `lang/en`, `lang/bn`; `APP_LOCALE` + session/user preference.

## 8. Async & infrastructure

- Queue: database driver default; jobs for invoice runs, PDF generation,
  SMS/email dispatch, exports, imports.
- Scheduler: `routes/console.php` for fee due reminders, session cleanup,
  backup triggers.
- Storage: local disk `local` (private) + `public`; symlink `public/storage`.
- Backups: DB dump + encrypted off-site copy (Phase 12).

## 9. Implemented vs planned (snapshot)

Implemented: Laravel 13 skeleton, MySQL `institutional_erp`, stock auth
scaffold, Git baseline, this documentation set (in progress).

Planned next: core migrations (org + identity + RBAC + audit + files),
models, seeders, permission middleware, portal route skeletons, tests.
