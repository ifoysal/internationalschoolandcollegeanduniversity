# Institutional ERP — Agent Rules

Multi-campus, bilingual (Bangla/English) institutional education ERP for Bangladesh.
School, college, higher-secondary and university levels; NCTB, Cambridge, Pearson Edexcel,
IB and credit-based curricula. Laravel 13, PHP 8.3+, MySQL 8, Blade, Bootstrap 5,
vanilla JavaScript. BDT stored as integer poisha. Asia/Dhaka timezone.

## Hard constraints

- NO React, Vue, Angular, Next.js, Inertia, Livewire, Filament, Tailwind, Vite,
  Webpack, or any Node/npm build pipeline. Static assets + Bootstrap 5 + vanilla JS only.
- Raw Blade templates. No SPA.
- ULID primary keys for new domain entities.
- Money is always integer poisha (BIGINT). Never float/decimal for money.
- Database stores normalized values; Bangla/English digits and date formats are
  presentation-layer concerns only.
- No cascade deletes on academic or financial history. Posted journals, published
  results and financial records are immutable — correct via reversal/correction workflows.
- Every portal action requires permission (`module.resource.action`) AND data scope
  (campus/department/assignment) enforced in Policies — never rely on hidden UI.
- No mock data, placeholder buttons, dead links, or TODO-marked "done" features.
- Never commit secrets or production credentials.

## Source of truth

- `Institutional ERP — SRS, Schema, ERD, Structure & Master Prompt.md` — requirements.
- `DOCUMENTATION/` — architecture, ERD, data dictionary, role matrix, workflows,
  API contract, security, testing, deployment, admin manual, changelog, status.
  Documentation must match actual implementation; mark proposed vs implemented.

## Workflow

- Work phase-by-phase per the master prompt (Phase 0 audit → foundations → modules).
- For each feature: migration → model/relations → Form Request → Service/Action →
  Policy → Controller → routes → Blade → tests → docs update.
- Write tests for auth, authorization, campus scope, money, grading, payments,
  results publication, and document access. Run `php artisan test` before claiming done.
- Verify commands: `composer validate`, `php artisan about`, `php artisan route:list`,
  `php artisan migrate:status`, `php artisan test`.

## Conventions

- Laravel 13 structure: `bootstrap/app.php` route/middleware registration,
  route files per portal under `routes/`, Form Requests in `app/Http/Requests`,
  Policies in `app/Policies`, domain logic in `app/Services` and `app/Actions`.
- Naming: snake_case tables/columns, ULID `id` CHAR(26), FKs `<entity>_id`.
- Bilingual fields: `name_en`, `name_bn`.
- Status columns backed by PHP enums with explicit transition maps.
- Audit-log every sensitive state change (admissions, marks, results, payments,
  journals, payroll, certificates, permission changes). Never log passwords/OTPs/secrets.
