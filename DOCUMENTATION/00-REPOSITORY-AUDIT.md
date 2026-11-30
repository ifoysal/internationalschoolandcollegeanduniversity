# 00 — Repository Audit

## 1. Audit status and scope

**Audit result: FRESH LARAVEL 13 SKELETON — NO BUSINESS MODULES YET.**

On 30 November 2026 the workspace was verified to contain only the supplied
"Institutional ERP — SRS, Schema, ERD, Structure & Master Prompt" document — no
application code existed. A clean Laravel skeleton was then scaffolded into the
workspace root and aligned with the specification's technology restrictions.

This report describes the **current verified state** of the repository after
scaffolding. The SRS/Schema document remains a requirements/design reference;
nothing in it is implemented yet.

### Workspace inspected

`E:\Nothibazar\CODESCRIPTS\EDUCATIONAL_PLATFORM`

## 2. Current repository contents

Present at root:

- `Institutional ERP — SRS, Schema, ERD, Structure & Master Prompt.md` — source spec.
- `DOCUMENTATION/` — project documentation (this audit and future docs).
- `AGENTS.md` — project agent rules (rewritten for this ERP; the stock
  Laravel Boost bootstrap instructions were removed).
- Standard Laravel 13 skeleton: `app/`, `bootstrap/`, `config/`, `database/`,
  `public/`, `resources/views/`, `routes/`, `storage/`, `tests/`, `artisan`,
  `composer.json`, `composer.lock`, `.env`, `.env.example`.

Removed during alignment (present in the stock skeleton, forbidden by spec):

- `package.json`, `vite.config.js`, `.npmrc` — no Node/npm build pipeline.
- `resources/css/app.css`, `resources/js/app.js` — Tailwind/Vite assets.
- `CLAUDE.md` — duplicate skeleton instructions.

`resources/views/` currently contains only a minimal `welcome.blade.php` placeholder
pending the Phase 2 public website. `routes/web.php` serves only `/` and `/up`.

## 3. Verified versions and environment

| Component | Version / State |
| --- | --- |
| Laravel framework | **v13.44.1** (`laravel/framework ^13.17`) |
| Skeleton package | `laravel/laravel` v13.11.0 |
| PHP | **8.3.14** (ZTS, `C:\wamp64\bin\php\php8.3.14`) |
| Composer | **2.10.3** |
| Database | **MySQL 9.1.0** via WAMP at `127.0.0.1:3306`, database `institutional_erp` (utf8mb4) created and migrated |
| PHP extensions | pdo_mysql, mysqli, sqlite3, mbstring, intl, gd, zip, bcmath present |
| Queue/Cache/Session | database driver (defaults) |
| Mail | log driver (default) |
| Storage | `php artisan storage:link` executed; `public/storage` linked |

Environment configuration applied:

- `APP_NAME="Institutional ERP"`, `APP_TIMEZONE=Asia/Dhaka`, `APP_LOCALE=en`.
- `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`,
  `DB_DATABASE=institutional_erp`, `DB_USERNAME=root`, empty password (local WAMP default).
- `config/app.php` timezone now reads `env('APP_TIMEZONE', 'UTC')`.
- `.env` is gitignored and was not committed; `.env.example` carries the same
  non-secret defaults for reproducibility.

## 4. Audit command results (post-scaffold)

| Check | Result |
| --- | --- |
| `composer validate` | **Valid** (lock file refreshed via `composer update --lock`) |
| `composer audit` (during install) | No security vulnerability advisories found |
| `php artisan about` | **Pass** — Laravel 13.44.1, PHP 8.3.14, env=local, DB=sqlite at time of check* |
| `php artisan migrate` | **Pass** — 3 default migrations ran on MySQL `institutional_erp` |
| `php artisan route:list` | **Pass** — 4 routes (`/`, `storage/{path}` GET/PUT, `/up`) |
| `php artisan test` | **Pass** — 2 tests, 2 assertions (default skeleton tests) |

\* `artisan about` was run before the DB switch; `migrate`/`route:list`/`test`
were run after and confirm the MySQL configuration. `phpunit.xml` intentionally
uses in-memory SQLite for fast isolated tests.

## 5. Existing functionality

Only framework defaults exist:

- Default `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs` migrations.
- Default `User` model, `welcome` view, `/` and `/up` routes.
- No institution/campus model, no auth guards beyond default `web`, no roles,
  permissions, portals, academic structure, admissions, SIS, attendance,
  examinations, finance, HR, operations modules, CMS, API, or documents.

All ERP functionality is **unimplemented**. Nothing required preservation or
migration from a prior application.

## 6. Security observations

- `APP_DEBUG=true` and `APP_ENV=local` in `.env` — acceptable for local dev,
  **must be changed for any deployed environment**.
- `APP_KEY` generated; `.env` gitignored.
- DB credentials are local WAMP defaults (root, no password) — local only.
- No application-level auth/RBAC/audit controls exist yet; they are Phase 1 work.
- No secrets were committed; the spec file and docs contain no credentials.

## 7. Dependency findings

- Runtime deps: `laravel/framework ^13.17`, `laravel/tinker ^3.0`, `php ^8.3`.
- Dev deps: phpunit 12.5, pest plugin allowed (unused), laravel/pint, pail, pao,
  collision, faker, mockery — all standard skeleton tooling.
- No frontend dependencies remain (Node pipeline removed per spec).
- Additional packages (mPDF, Laravel Excel, Endroid QR, Sanctum, etc.) are
  **not yet installed** — each must be verified for Laravel 13/PHP 8.3 before use.

## 8. Migration and data risks

- MySQL database `institutional_erp` contains only the 3 stock Laravel tables.
- No production/staging data exists. The proposed ERD in the spec document has
  not been implemented; schema work begins in Phase 1/3 per migration order.
- phpunit.xml uses SQLite `:memory:` for tests — decision documented; financial
  constraint tests may need MyORM-specific verification on MySQL before release.

## 9. Known gaps vs. specification

| Area | State |
| --- | --- |
| Institution/campus/academic structure | Not implemented |
| Identity, RBAC, data scope, portals | Not implemented |
| Public website/CMS | Not implemented |
| Academic/curriculum engine | Not implemented |
| Admission/SIS | Not implemented |
| Attendance/exams/results | Not implemented |
| Finance/accounting/payments | Not implemented |
| HR/payroll, library, transport, hostel, inventory | Not implemented |
| Communication, documents, reports, API v1 | Not implemented |
| Bilingual UI (bn/en) | Not implemented — `en` locale only, no lang files yet |
| DOCUMENTATION set (01–19) | Only `00-REPOSITORY-AUDIT.md` exists |

## 10. Recommended next steps (Phase 1)

1. Initialize Git and commit the spec, audit, and skeleton baseline.
2. Produce `02-SYSTEM-ARCHITECTURE.md`, `03-DATABASE-ERD.md`,
   `04-DATABASE-DICTIONARY.md`, `06-ROLE-PERMISSION-MATRIX.md` as implementation
   contracts before migrations.
3. Implement core migrations in spec order: institutions → campuses → users →
   profiles → roles/permissions → assignments → audit_logs → settings →
   file_uploads, using ULID keys and the documented conventions.
4. Build identity/auth (phone+email login, OTP, throttling, sessions, 2FA),
   RBAC with `module.resource.action` permissions and campus/department scope.
5. Add feature/security tests continuously; keep `php artisan test` green.
